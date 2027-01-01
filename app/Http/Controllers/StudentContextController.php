<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class StudentContextController extends Controller
{
    public function switch(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'student_id' => ['required', 'integer'],
        ]);

        $student = $request->user()->students()->findOrFail($validated['student_id']);
        $request->session()->put('active_student_id', $student->id);

        return redirect()->route('student.homepage');
    }
}
