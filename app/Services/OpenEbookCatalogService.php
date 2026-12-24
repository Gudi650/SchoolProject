<?php

namespace App\Services;

use App\Models\Ebook;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class OpenEbookCatalogService
{
    private const UA = 'SchoolSaaS/1.0 (ebook catalog; local education app)';

    public function importIfEmpty(): void
    {
        if (Ebook::query()->exists()) {
            return;
        }

        $this->import();
    }

    public function import(): int
    {
        $count = $this->importOpenStax();
        $count += $this->importOpenLibrary();

        return $count;
    }

    public function levelFromClass(?string $className): string
    {
        $name = strtolower((string) $className);

        if (preg_match('/form\s*(v|vi|5|6)|grade\s*(11|12|13)/', $name)) {
            return 'advanced';
        }
        if (preg_match('/form\s*(i{1,3}|iv|1|2|3|4)|grade\s*([7-9]|10)/', $name)) {
            return 'secondary';
        }
        if (preg_match('/grade\s*[1-6]|std|standard|primary/', $name)) {
            return 'primary';
        }

        return 'all';
    }

    public function searchAndStore(string $query, string $subject = '', string $level = 'all'): array
    {
        $query = trim($query);
        if ($query === '') {
            return [];
        }

        $cacheKey = 'ebook-search:'.md5(mb_strtolower($query).'|'.$subject.'|'.$level);

        return Cache::remember($cacheKey, now()->addHour(), function () use ($query, $subject, $level) {
            return array_values(array_unique(array_merge(
                $this->searchOpenStax($query, $subject, $level),
                $this->searchOpenLibrary($query, $subject, $level)
            )));
        });
    }

    private function importOpenStax(): int
    {
        $wanted = [
            'books/prealgebra-2e' => ['Mathematics', 'primary'],
            'books/algebra-1' => ['Mathematics', 'secondary'],
            'books/elementary-algebra-2e' => ['Mathematics', 'secondary'],
            'books/concepts-biology' => ['Biology', 'secondary'],
            'books/biology-2e' => ['Biology', 'advanced'],
            'books/chemistry-2e' => ['Chemistry', 'advanced'],
            'books/physics' => ['Physics', 'secondary'],
            'books/college-physics-2e' => ['Physics', 'advanced'],
            'books/astronomy-2e' => ['Physics', 'secondary'],
            'books/introduction-computer-science' => ['Computer Science', 'secondary'],
            'books/introduction-python-programming' => ['Computer Science', 'advanced'],
            'books/us-history' => ['History', 'secondary'],
        ];

        $books = $this->openStaxCatalog();
        if ($books === []) {
            return 0;
        }

        $saved = 0;
        foreach ($books as $book) {
            $slug = $book['slug'] ?? '';
            if (($book['book_state'] ?? '') !== 'live' || !isset($wanted[$slug])) {
                continue;
            }

            [$subject, $level] = $wanted[$slug];
            if ($this->storeOpenStaxBook($book, $subject, $level)) {
                $saved++;
            }
        }

        return $saved;
    }

    private function searchOpenStax(string $query, string $subject, string $level): array
    {
        $ids = [];
        $needle = mb_strtolower($query);
        foreach ($this->openStaxCatalog() as $book) {
            if (($book['book_state'] ?? '') !== 'live') {
                continue;
            }
            $haystack = mb_strtolower(($book['title'] ?? '').' '.implode(' ', $book['subjects'] ?? []).' '.implode(' ', $book['subject_categories'] ?? []));
            if (!str_contains($haystack, $needle)) {
                continue;
            }
            $id = $this->storeOpenStaxBook(
                $book,
                $subject !== '' ? $subject : $this->guessSubject($book['title'] ?? '', $book['subject_categories'][0] ?? ($book['subjects'][0] ?? 'General')),
                $level !== '' && $level !== 'all' ? $level : 'all'
            );
            if ($id) {
                $ids[] = $id;
            }
        }

        return $ids;
    }

    private function searchOpenLibrary(string $query, string $subject, string $level): array
    {
        try {
            $docs = Http::timeout(15)->withHeaders(['User-Agent' => self::UA])
                ->get('https://openlibrary.org/search.json', [
                    'q' => $query.' ebook_access:public',
                    'limit' => 16,
                    'fields' => 'key,title,author_name,cover_i,ia,ebook_access,language',
                ])->json('docs') ?? [];
        } catch (\Throwable) {
            return [];
        }

        $ids = [];
        foreach ($docs as $doc) {
            $id = $this->storeOpenLibraryDoc(
                $doc,
                $subject !== '' ? $subject : $this->guessSubject($doc['title'] ?? ''),
                $level !== '' && $level !== 'all' ? $level : 'all',
                []
            );
            if ($id) {
                $ids[] = $id;
            }
        }

        return $ids;
    }

    private function openStaxCatalog(): array
    {
        return Cache::remember('openstax-catalog', now()->addDay(), function () {
            try {
                return Http::timeout(20)->withHeaders(['User-Agent' => self::UA])
                    ->get('https://openstax.org/apps/cms/api/books/?format=json')
                    ->json('books') ?? [];
            } catch (\Throwable) {
                return [];
            }
        });
    }

    private function storeOpenStaxBook(array $book, string $subject, string $level): ?int
    {
        $slug = $book['slug'] ?? '';
        $pdf = $book['pdf_url'] ?? null;
        $web = $book['webview_rex_link'] ?: ($book['webview_link'] ?? null);
        if ($slug === '' || (!$pdf && !$web)) {
            return null;
        }

        return Ebook::updateOrCreate(
            ['source' => 'openstax', 'source_id' => $slug],
            [
                'title' => mb_substr($book['title'] ?? $slug, 0, 255),
                'author' => 'OpenStax',
                'subject' => $subject ?: 'General',
                'level' => $level ?: 'all',
                'cover_url' => $book['cover_url'] ?? null,
                'read_url' => $web ?: $pdf,
                'embed_url' => $pdf ?: $web,
            ]
        )->id;
    }

    private function importOpenLibrary(): int
    {
        $queries = [
            ['q' => 'title:biology language:eng', 'subject' => 'Biology', 'level' => 'secondary', 'must' => ['biology']],
            ['q' => 'title:chemistry language:eng', 'subject' => 'Chemistry', 'level' => 'secondary', 'must' => ['chemistry']],
            ['q' => 'title:physics language:eng', 'subject' => 'Physics', 'level' => 'secondary', 'must' => ['physics']],
            ['q' => 'title:(algebra OR mathematics) language:eng', 'subject' => 'Mathematics', 'level' => 'secondary', 'must' => ['algebra', 'mathematics', 'math']],
            ['q' => 'title:(literature OR stories) language:eng', 'subject' => 'English', 'level' => 'secondary', 'must' => ['literature', 'stories', 'story']],
            ['q' => 'subject:children language:eng', 'subject' => 'English', 'level' => 'primary', 'must' => []],
            ['q' => 'title:(africa OR african) language:eng', 'subject' => 'History', 'level' => 'secondary', 'must' => ['africa']],
            ['q' => 'title:geography language:eng', 'subject' => 'Geography', 'level' => 'secondary', 'must' => ['geography']],
            ['q' => 'title:(swahili OR kiswahili)', 'subject' => 'Kiswahili', 'level' => 'secondary', 'must' => ['swahili', 'kiswahili', 'ki-swahili']],
        ];

        $saved = 0;
        foreach ($queries as $i => $query) {
            if ($i > 0) {
                usleep(400000);
            }

            try {
                $docs = Http::timeout(15)->withHeaders(['User-Agent' => self::UA])
                    ->get('https://openlibrary.org/search.json', [
                        'q' => $query['q'].' ebook_access:public',
                        'limit' => 12,
                        'fields' => 'key,title,author_name,cover_i,ia,ebook_access,language',
                    ])->json('docs') ?? [];
            } catch (\Throwable) {
                continue;
            }

            foreach ($docs as $doc) {
                if ($this->storeOpenLibraryDoc($doc, $query['subject'], $query['level'], $query['must'])) {
                    $saved++;
                }
            }
        }

        return $saved;
    }

    private function storeOpenLibraryDoc(array $doc, string $subject, string $level, array $must): ?int
    {
        if (($doc['ebook_access'] ?? '') !== 'public') {
            return null;
        }
        $langs = $doc['language'] ?? [];
        if ($langs && !array_intersect($langs, ['eng', 'en', 'swa', 'sw'])) {
            return null;
        }
        $title = (string) ($doc['title'] ?? '');
        if ($must && !$this->titleHas($title, $must)) {
            return null;
        }
        if ($this->titleHas($title, ['occult', 'witchcraft', 'plays'])) {
            return null;
        }
        $ia = $doc['ia'][0] ?? null;
        $key = $doc['key'] ?? null;
        if (!$ia || !$key) {
            return null;
        }

        return Ebook::updateOrCreate(
            ['source' => 'openlibrary', 'source_id' => $key],
            [
                'title' => mb_substr($title !== '' ? $title : 'Untitled', 0, 255),
                'author' => mb_substr(implode(', ', $doc['author_name'] ?? []), 0, 255) ?: null,
                'subject' => $subject ?: 'General',
                'level' => $level ?: 'all',
                'cover_url' => isset($doc['cover_i'])
                    ? 'https://covers.openlibrary.org/b/id/'.$doc['cover_i'].'-M.jpg'
                    : null,
                'read_url' => 'https://openlibrary.org'.$key,
                'embed_url' => 'https://archive.org/embed/'.$ia,
            ]
        )->id;
    }

    private function guessSubject(string $title, string $fallback = 'General'): string
    {
        $map = [
            'Biology' => ['biology'],
            'Chemistry' => ['chemistry'],
            'Physics' => ['physics', 'astronomy'],
            'Mathematics' => ['algebra', 'mathematics', 'math'],
            'Kiswahili' => ['swahili', 'kiswahili'],
            'Geography' => ['geography'],
            'History' => ['history', 'africa'],
            'Computer Science' => ['computer', 'python', 'programming'],
            'English' => ['literature', 'stories', 'story'],
        ];
        foreach ($map as $subject => $needles) {
            if ($this->titleHas($title, $needles) || $this->titleHas($fallback, $needles)) {
                return $subject;
            }
        }

        return $fallback !== '' ? $fallback : 'General';
    }

    private function titleHas(string $title, array $needles): bool
    {
        $haystack = mb_strtolower($title);
        foreach ($needles as $needle) {
            if (str_contains($haystack, $needle)) {
                return true;
            }
        }

        return false;
    }
}
