<?php

namespace App\Http\Controllers\Announcements;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Services\AccountantContextService;
use App\Services\AnnouncementService;
use App\Services\TeacherContextService;
use Illuminate\Http\Request;

class AnnouncementController extends Controller
{
    public function __construct(
        private TeacherContextService $teacherContext,
        private AnnouncementService $announcements,
        private AccountantContextService $accountantContext,
    ) {
    }

    public function viewAnnouncements()
    {
        $teacher = $this->teacherContext->loggedInTeacher();

        if (!$teacher) {
            return view('TeacherPanel.announcements', [
                'announcements' => null,
                'teacherId' => null,
                'compose' => ['isHeadTeacher' => false, 'classTeacherClass' => null, 'assignedSubjects' => collect(), 'canPost' => false],
            ]);
        }

        return view('TeacherPanel.announcements', [
            'announcements' => $this->announcements->forTeacher($teacher),
            'teacherId' => $teacher->id,
            'compose' => $this->announcements->composeContext($teacher),
            'announcementService' => $this->announcements,
        ]);
    }

    public function viewStaffAnnouncements()
    {
        $schoolId = $this->accountantContext->resolveSchoolIdForUser(auth()->user());
        abort_if(!$schoolId, 403);

        return view('staff.announcements', [
            'announcements' => $this->announcements->forStaff($schoolId),
            'announcementService' => $this->announcements,
        ]);
    }

    public function addAnnouncement(Request $request)
    {
        $teacher = $this->teacherContext->requireTeacher();

        $data = $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'required|string',
            'audience_type' => 'required|in:all,all_students,all_teachers,by_class,by_subject',
            'assignment_id' => 'nullable|integer',
            'important_note' => 'nullable|string',
            'attachment' => 'nullable|file|mimes:jpg,jpeg,png,pdf,doc,docx|max:5120',
        ]);

        $this->announcements->create($teacher, $data, $request->file('attachment'));

        return redirect()->back()->with('success', 'Announcement created successfully.');
    }

    public function updateAnnouncement(Request $request)
    {
        $teacher = $this->teacherContext->requireTeacher();

        $data = $request->validate([
            'announcement_id' => 'required|exists:announcements,id',
            'title' => 'required|string|max:255',
            'body' => 'required|string',
            'edit_audience_type' => 'required|in:all,all_students,all_teachers,by_class,by_subject',
            'assignment_id' => 'nullable|integer',
            'important_note' => 'nullable|string',
            'attachment' => 'nullable|file|mimes:jpg,jpeg,png,pdf,doc,docx|max:5120',
        ]);

        $announcement = Announcement::findOrFail($data['announcement_id']);

        if (!$this->announcements->canEdit($teacher, $announcement)) {
            return redirect()->back()->with('error', 'You are not authorized to update this announcement.');
        }

        $this->announcements->update($teacher, $announcement, $data, $request->file('attachment'));

        return redirect()->back()->with('success', 'Announcement updated successfully.');
    }

    public function deleteAnnouncement(Announcement $announcement)
    {
        $teacher = $this->teacherContext->requireTeacher();

        if (!$this->announcements->canEdit($teacher, $announcement)) {
            return redirect()->back()->with('error', 'You are not authorized to delete this announcement.');
        }

        $this->announcements->delete($announcement);

        return redirect()->back()->with('success', 'Announcement deleted successfully.');
    }
}
