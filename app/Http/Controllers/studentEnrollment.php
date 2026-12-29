<?php

namespace App\Http\Controllers;

use App\Models\EnrollmentSetting;
use App\Models\School;

class studentEnrollment extends Controller
{
    public function viewStudentEnrollment()
    {
        $schools = School::all()->filter(function ($school) {
            return EnrollmentSetting::forSchool($school->id)->applications_open;
        })->values();

        if ($schools->isEmpty()) {
            return view('studentEnrollmentClosed');
        }

        return view('studentEnrollment', ['schools' => $schools]);
    }
}
