<?php

namespace App\Http\Controllers;

use App\Models\AdmissionPayment;
use App\Models\ClassAvailable;
use App\Models\EnrollmentSetting;
use App\Models\ParentData;
use App\Models\SchoolAdmissionFee;
use App\Models\Student;
use App\Models\Subclass;
use App\Models\studentEnrollDetails;
use App\Models\User;
use App\Services\TeacherContextService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StudentApplicants extends Controller
{
    public function __construct(private TeacherContextService $teacherContext)
    {
    }

    public function ViewStudentApplicants()
    {
        $teacher = $this->teacherContext->requireTeacher();
        $schoolId = $teacher->school_id;

        return view('TeacherPanel.studentenrollment.applicants', [
            'pendingapplicants' => $this->applicantsByStatus($schoolId, 'pending'),
            'approvedapplicants' => $this->applicantsByStatus($schoolId, 'approved'),
            'passedapplicants' => $this->applicantsByStatus($schoolId, 'passed'),
            'admittedapplicants' => $this->applicantsByStatus($schoolId, 'admitted'),
            'rejectedapplicants' => $this->applicantsByStatus($schoolId, ['rejected', 'failed']),
            'classes' => ClassAvailable::active()->where('school_id', $schoolId)->orderBy('name')->get(),
            'subclasses' => Subclass::where('school_id', $schoolId)->orderBy('subclass_name')->get(),
        ]);
    }

    public function ViewAnalytics()
    {
        $teacher = $this->teacherContext->requireTeacher();
        $schoolId = $teacher->school_id;

        $stats = [
            'pending' => $this->countApplicants($schoolId, 'pending'),
            'approved' => $this->countApplicants($schoolId, 'approved'),
            'passed' => $this->countApplicants($schoolId, 'passed'),
            'admitted' => $this->countApplicants($schoolId, 'admitted'),
            'rejected' => $this->countApplicants($schoolId, ['rejected', 'failed']),
        ];

        return view('TeacherPanel.studentenrollment.analytics', compact('stats'));
    }

    public function showSettings()
    {
        $teacher = $this->teacherContext->requireTeacher();
        $setting = EnrollmentSetting::forSchool($teacher->school_id);
        $fee = (float) (SchoolAdmissionFee::where('school_id', $teacher->school_id)->value('amount') ?? 0);
        $classes = ClassAvailable::active()->where('school_id', $teacher->school_id)->withCount('students')->orderBy('name')->get();

        return view('TeacherPanel.studentenrollment.enrollmentSettings', compact('setting', 'fee', 'classes'));
    }

    public function saveSettings(Request $request)
    {
        $teacher = $this->teacherContext->requireTeacher();
        $request->merge([
            'capacity' => collect($request->input('capacity', []))->map(fn ($v) => $v === '' || $v === null ? null : $v)->all(),
        ]);
        $data = $request->validate([
            'academic_year' => ['required', 'string', 'max:20'],
            'interview_fee' => ['required', 'numeric', 'min:0'],
            'applications_open' => ['nullable'],
            'capacity' => ['nullable', 'array'],
            'capacity.*' => ['nullable', 'integer', 'min:1'],
        ]);

        EnrollmentSetting::forSchool($teacher->school_id)->update([
            'applications_open' => $request->boolean('applications_open'),
            'academic_year' => $data['academic_year'],
        ]);

        SchoolAdmissionFee::updateOrCreate(
            ['school_id' => $teacher->school_id],
            ['amount' => $data['interview_fee']]
        );

        foreach ($data['capacity'] ?? [] as $classId => $capacity) {
            ClassAvailable::where('id', $classId)->where('school_id', $teacher->school_id)
                ->update(['capacity' => $capacity ?: null]);
        }

        return back()->with('success', 'Enrollment settings saved.');
    }

    public function RejectApplicant(int $id)
    {
        $applicant = $this->findForSchool($id);
        abort_if(!$applicant || $applicant->status !== 'pending', 403);
        $applicant->update(['status' => 'rejected']);

        return back()->with('success', 'Applicant rejected.');
    }

    public function ApproveApplicant(int $id)
    {
        $applicant = $this->findForSchool($id);
        abort_if(!$applicant || $applicant->status !== 'pending', 403);
        $applicant->update(['status' => 'approved']);

        return back()->with('success', 'Applicant approved for interview.');
    }

    public function PassApplicant(int $id)
    {
        $applicant = $this->findForSchool($id);
        abort_if(!$applicant || $applicant->status !== 'approved', 403);

        if (!$this->feePaid($applicant)) {
            return back()->with('error', 'Record the interview fee before marking Passed.');
        }

        $applicant->update(['status' => 'passed']);

        return back()->with('success', 'Applicant marked as passed.');
    }

    public function FailApplicant(int $id)
    {
        $applicant = $this->findForSchool($id);
        abort_if(!$applicant || $applicant->status !== 'approved', 403);
        $applicant->update(['status' => 'failed']);

        return back()->with('success', 'Applicant marked as failed.');
    }

    public function AdmitApplicant(Request $request, int $id)
    {
        $teacher = $this->teacherContext->requireTeacher();
        $applicant = $this->findForSchool($id);
        abort_if(!$applicant || $applicant->status !== 'passed', 403);

        $data = $request->validate([
            'class_id' => ['required', 'exists:class_availables,id'],
            'subclass_id' => [
                'nullable',
                'integer',
                Rule::exists('subclasses', 'id')->where(fn ($query) => $query->where('school_id', $teacher->school_id)),
            ],
        ]);

        $class = ClassAvailable::active()->where('id', $data['class_id'])->where('school_id', $teacher->school_id)->first();
        abort_if(!$class, 403);

        /*
            if ($class->capacity && Student::where('class_id', $class->id)->count() >= $class->capacity) {
                return back()->with('error', $class->name.' is full.');
            }
        */

        $enrollment = $applicant->studentEnrollment;
        $parent = $enrollment?->parentEnrollment;
        $email = $enrollment?->email ?? null;
        $parentEmail = $parent?->email ?? null;

        if (!$parentEmail) {
            return back()->with('error', 'Parent email is required to create the login.');
        }

        $parentAccount = User::whereRaw('email = ?', [$parentEmail])->first();
        
        $password = $parent->phone ? Str::random(10) : null;
        

        DB::transaction(function () use ($applicant, $enrollment, $parent, $email, $parentEmail, $password, $parentAccount, $class, $teacher, $data) {

            (!$parentAccount) ? $new_parentAccount = User::create([
                'fname' => $parent->fname,
                'lname' => $parent->lname,
                'email' => $parentEmail,
                'roles' => 'parent',
                'password' => $password ? bcrypt($password) : null,
            ]) : $user_id = $parentAccount?->id;

            /*
                Student::whereHas('parent_data', fn ($query) => $query->whereRaw('email = ?', [$parentEmail]))
                    ->update(['user_id' => $parentAccount->id]);
            */

            //check which exists btn $new_parentAccount and $parent_id 
            if (isset($new_parentAccount)) {
                $user_id = $new_parentAccount->id;
            }else {
                $user_id = $parentAccount->id;
            }

            $student = Student::create([
                'user_id' => $user_id,
                'fname' => $enrollment->fname,
                'mname' => $enrollment->mname,
                'lname' => $enrollment->lname,
                'email' => $email ?? '',
                'date_of_birth' => $enrollment->date_of_birth,
                'gender' => $enrollment->gender,
                'class_id' => $class->id,
                'subclass_id' => $data['subclass_id'] ?? null,
                'school_id' => $teacher->school_id,
                'phone' => $enrollment->phone,
                'street' => $enrollment->street,
                'ward' => $enrollment->ward,
                'city' => $enrollment->city,
            ]);

            if ($parent && !$parentAccount) {
                ParentData::create([
                    'student_id' => $student->id,
                    'fname' => $parent->fname,
                    'mname' => $parent->mname,
                    'lname' => $parent->lname,
                    'email' => $parentEmail,
                    'phone' => $parent->phone,
                    'rtnship' => in_array($parent->relationship, ['mother', 'father', 'guardian', 'other'], true) ? $parent->relationship : 'guardian',
                    'street' => $parent->street,
                    'ward' => $parent->ward,
                    'district' => $parent->district,
                    'city' => $parent->city ?: 'N/A',
                ]);
            }

            $applicant->update([
                'status' => 'admitted',
                'student_id' => $student->id,
                'class_id' => $class->id,
                'grade_applied_for' => $class->name,
            ]);
        });

        $loginMessage = $password
            ? 'Parent account created. Login: '.$parentEmail.' / '.$password
            : 'Parent login: '.$parentEmail.'. Use the existing password.';

        return back()->with('success', 'Admitted to '.$class->name.'. '.$loginMessage);
    }

    public function GetApplicantsCounts()
    {
        $teacher = $this->teacherContext->requireTeacher();
        $schoolId = $teacher->school_id;

        return response()->json([
            'pending' => $this->countApplicants($schoolId, 'pending'),
            'approved' => $this->countApplicants($schoolId, 'approved'),
            'rejected' => $this->countApplicants($schoolId, ['rejected', 'failed']),
        ]);
    }

    private function findForSchool(int $id): ?studentEnrollDetails
    {
        $teacher = $this->teacherContext->requireTeacher();

        return studentEnrollDetails::with(['studentEnrollment.parentEnrollment', 'classAvailable'])
            ->where('id', $id)
            ->whereHas('studentEnrollment', fn ($q) => $q->where('school_id', $teacher->school_id))
            ->first();
    }

    private function applicantsByStatus(?int $schoolId, string|array $status)
    {
        if (!$schoolId) {
            return collect();
        }

        return studentEnrollDetails::with(['studentEnrollment.parentEnrollment', 'classAvailable'])
            ->whereHas('studentEnrollment', fn ($q) => $q->where('school_id', $schoolId))
            ->whereIn('status', (array) $status)
            ->latest()
            ->get();
    }

    private function countApplicants(?int $schoolId, string|array $status): int
    {
        if (!$schoolId) {
            return 0;
        }

        return studentEnrollDetails::whereHas('studentEnrollment', fn ($q) => $q->where('school_id', $schoolId))
            ->whereIn('status', (array) $status)
            ->count();
    }

    private function feePaid(studentEnrollDetails $applicant): bool
    {
        $schoolId = $applicant->studentEnrollment?->school_id;
        $expected = (float) (SchoolAdmissionFee::where('school_id', $schoolId)->value('amount') ?? 0);

        if ($expected <= 0) {
            return true;
        }

        $paid = (float) AdmissionPayment::where('school_id', $schoolId)
            ->where('student_enroll_detail_id', $applicant->id)
            ->sum('amount');

        return $paid + 0.009 >= $expected;
    }
}
