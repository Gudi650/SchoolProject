<?php

namespace App\Services;

use App\Models\FeePayment;
use App\Models\FeeStructure;
use App\Models\Student;
use Illuminate\Support\Collection;

class StudentFeeService
{
    public function structures(int $schoolId): Collection
    {
        return FeeStructure::with('classes')->where('school_id', $schoolId)->get();
    }

    public function billed(Student $student, ?Collection $structures = null): float
    {
        $structures ??= $this->structures((int) $student->school_id);

        return round((float) $structures->sum(fn (FeeStructure $s) => $s->appliesTo($student->class_id) ? $s->lineTotal() : 0), 2);
    }

    public function paidByStudent(int $schoolId): Collection
    {
        return FeePayment::where('school_id', $schoolId)
            ->selectRaw('student_id, SUM(amount) as total')
            ->groupBy('student_id')
            ->pluck('total', 'student_id');
    }

    public function snapshot(Student $student, ?Collection $structures = null, ?float $paid = null): array
    {
        $billed = $this->billed($student, $structures);
        $paid ??= (float) FeePayment::where('school_id', $student->school_id)->where('student_id', $student->id)->sum('amount');
        $balance = round($billed - $paid, 2);
        $status = ($billed <= 0 && $paid <= 0)
            ? 'none'
            : ($balance <= 0.009 ? 'paid' : ($paid > 0.009 ? 'partial' : 'arrears'));

        return compact('billed', 'paid', 'balance', 'status');
    }
}
