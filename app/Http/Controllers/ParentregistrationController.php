<?php

namespace App\Http\Controllers;

use App\Models\ClassAvailable;
use App\Models\ParentData;
use App\Models\Student;
use App\Models\Subclass;
use App\Services\StudentContextService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class ParentregistrationController extends Controller
{
    //showing the parent registration page
    public function showParentRegistration()
    {
        return view('parentregistration');
    }

    //showing the student registration page
    public function showStudentRegistration()
    {

        //get the classes where the school id is equal to the session school id
        $classes = ClassAvailable::active()->where('school_id', session('school_id'))->get();

        
        //pass the data to the view as well
        $subclasses = Subclass::where('school_id', session('school_id'))->orderBy('subclass_name')->get();

        return view('studentregistration', compact('classes', 'subclasses'));

    }

    //handling parent registration form submission
    public function ParentRegistration(Request $request, StudentContextService $studentContext)
    {

        //validating the parent data
        $validatedData = $request -> validate([
            'fname' => 'required|string|max:255',
            'mname' => 'nullable|string|max:255',
            'lname' => 'required|string|max:255',
            'email' => 'nullable|email',
            'phone' => 'required|string',
            'rtnship' => 'required|string|in:mother,father,guardian,other',
            'street' => 'nullable|string|max:255',
            'ward' => 'nullable|string|max:255',
            'district' => 'nullable|string|max:255',
            'city' => 'nullable|string|max:255',
        ]);

        $student = $studentContext->loggedInStudent();

        //check if student exists
        if($student){

            ParentData::updateOrCreate(
                ['student_id' => $student->id],
                $validatedData
            );

        }
        


        // Handle parent registration form submission
        return redirect()->route('student.homepage')->with('success', 'Parent registered successfully.');
    }



    //handlng student registration form submission
    public function StudentRegistration(Request $request)
    {

        //validating the data given 
        $validatedData =$request ->validate([
            'fname' => 'required|string|max:255',
            'mname' => 'required|string|max:255',
            'lname' => 'required|string|max:255',
            'email' => 'nullable|email|unique:students,email',
            'date_of_birth' => 'required|date',
            'gender' => 'required|string|in:male,female',
            'class_id' => [
                'required',
                'integer',
                Rule::exists('class_availables', 'id')->where(fn ($query) => $query
                    ->where('school_id', session('school_id'))
                    ->where('is_active', true)),
            ],
            'subclass_id' => [
                'nullable',
                'integer',
                Rule::exists('subclasses', 'id')->where(fn ($query) => $query
                    ->where('school_id', session('school_id'))),
            ],
            'street' => 'nullable|string|max:255',
            'ward' => 'nullable|string|max:255',
            'city' => 'nullable|string|max:255',
        ]); 

        $user = Auth::user();

        //Merge the user_id into the validated data before saving
        $validatedData['user_id'] = $user->id;

        //merge school_id to the validated data from a session
        $validatedData['school_id'] = session('school_id');

        $student = Student::create($validatedData);
        $request->session()->put('active_student_id', $student->id);

        // Handle student registration form submission
        return redirect()->route('showparentregistration')->with('success', 'Student registered successfully.');
    }
}
