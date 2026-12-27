<?php

namespace App\Livewire;

use App\Models\Attendance;
use Livewire\Component;
use Livewire\WithPagination;

class StudentAttendanceTable extends Component
{
    use WithPagination;

    public $classId;
    public $schoolId;
    public $searchTerm = '';
    public $statusFilter = 'all';

    protected $listeners = ['searchResultsUpdated' => 'updateSearchTerm'];

    public function updateSearchTerm($term)
    {
        $this->searchTerm = $term;
        $this->resetPage();
    }

    public function setStatus($status)
    {
        $this->statusFilter = $status;
        $this->resetPage();
    }

    public function render()
    {
        $query = Attendance::where('school_id', $this->schoolId)
            ->where('class-available_id', $this->classId)
            ->with('student')
            ->latest('date');

        if ($this->searchTerm) {
            $query->whereHas('student', function ($q) {
                $q->where('fname', 'like', "%{$this->searchTerm}%")
                    ->orWhere('lname', 'like', "%{$this->searchTerm}%")
                    ->orWhere('mname', 'like', "%{$this->searchTerm}%");
            });
        }

        if ($this->statusFilter === 'present') {
            $query->where('status', 1);
        } elseif ($this->statusFilter === 'absent') {
            $query->where('status', 0);
        }

        return view('livewire.student-attendance-table', [
            'rows' => $query->paginate(10),
        ]);
    }
}
