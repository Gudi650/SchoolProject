<?php

namespace App\Services;

use App\Models\Ebook;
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

        try {
            $books = Http::timeout(20)->withHeaders(['User-Agent' => self::UA])
                ->get('https://openstax.org/apps/cms/api/books/?format=json')
                ->json('books') ?? [];
        } catch (\Throwable) {
            return 0;
        }

        $saved = 0;
        foreach ($books as $book) {
            $slug = $book['slug'] ?? '';
            if (($book['book_state'] ?? '') !== 'live' || !isset($wanted[$slug])) {
                continue;
            }

            [$subject, $level] = $wanted[$slug];
            $pdf = $book['pdf_url'] ?? null;
            $web = $book['webview_rex_link'] ?: ($book['webview_link'] ?? null);
            if (!$pdf && !$web) {
                continue;
            }

            Ebook::updateOrCreate(
                ['source' => 'openstax', 'source_id' => $slug],
                [
                    'title' => mb_substr($book['title'] ?? $slug, 0, 255),
                    'author' => 'OpenStax',
                    'subject' => $subject,
                    'level' => $level,
                    'cover_url' => $book['cover_url'] ?? null,
                    'read_url' => $web ?: $pdf,
                    'embed_url' => $pdf ?: $web,
                ]
            );
            $saved++;
        }

        return $saved;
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
                if (($doc['ebook_access'] ?? '') !== 'public') {
                    continue;
                }
                $langs = $doc['language'] ?? [];
                if ($langs && !array_intersect($langs, ['eng', 'en'])) {
                    continue;
                }
                $title = (string) ($doc['title'] ?? '');
                if ($query['must'] && !$this->titleHas($title, $query['must'])) {
                    continue;
                }
                if ($this->titleHas($title, ['occult', 'witchcraft', 'plays'])) {
                    continue;
                }
                $ia = $doc['ia'][0] ?? null;
                $key = $doc['key'] ?? null;
                if (!$ia || !$key) {
                    continue;
                }

                Ebook::updateOrCreate(
                    ['source' => 'openlibrary', 'source_id' => $key],
                    [
                        'title' => mb_substr($doc['title'] ?? 'Untitled', 0, 255),
                        'author' => mb_substr(implode(', ', $doc['author_name'] ?? []), 0, 255) ?: null,
                        'subject' => $query['subject'],
                        'level' => $query['level'],
                        'cover_url' => isset($doc['cover_i'])
                            ? 'https://covers.openlibrary.org/b/id/'.$doc['cover_i'].'-M.jpg'
                            : null,
                        'read_url' => 'https://openlibrary.org'.$key,
                        'embed_url' => 'https://archive.org/embed/'.$ia,
                    ]
                );
                $saved++;
            }
        }

        return $saved;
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
