<?php

use App\Http\Controllers\AccountantController;
use App\Http\Controllers\BankingController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\FeePaymentController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\LedgerController;
use App\Http\Controllers\FinanceCategoryController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\VendorController;
use App\Http\Controllers\SchoolAssetController;
use App\Http\Controllers\AccountantSettings;
use App\Http\Controllers\Announcements\AnnouncementController;
use App\Http\Controllers\Announcements\StudentController;
use App\Http\Controllers\AssignClasses;
use App\Http\Controllers\AssignmentController;
use App\Http\Controllers\AssignedSubjectController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Budget;
use App\Http\Controllers\BudgetDepartmentController;
use App\Http\Controllers\FeeOptionsController;
use App\Http\Controllers\feestructure;
use App\Http\Controllers\GeneratedTimetableController;
use App\Http\Controllers\GenerateExamController;
use App\Http\Controllers\ExamAnalysisController;
use App\Http\Controllers\ExamController;
use App\Http\Controllers\LoanApplicationController;
use App\Http\Controllers\ParentregistrationController;
use App\Http\Controllers\PayrollConfigurationsController;
use App\Http\Controllers\PostExamResults;
use App\Http\Controllers\Student;
use App\Http\Controllers\StudentContextController;
use App\Http\Controllers\StudentHealthController;
use App\Http\Controllers\StudentApplicants;
use App\Http\Controllers\StudentAttendanceReport;
use App\Http\Controllers\studentEnrollment;
use App\Http\Controllers\TeacherController;
use App\Http\Controllers\Teacherprofile;
use App\Http\Controllers\TeacherregistrationController;
use App\Http\Controllers\TeacherRoleController;
use App\Http\Controllers\HostelAllocationController;
use App\Http\Controllers\HostelBuildingController;
use App\Http\Controllers\HostelDashboardController;
use App\Http\Controllers\HostelRoomController;
use App\Http\Controllers\HostelVisitorController;
use App\Http\Controllers\LibraryCatalogController;
use App\Models\PayrollConfigurations;
use Illuminate\Support\Facades\Route;


//create middleware to the routes that require authentication
Route::middleware('auth')->group(function () {

    //routes for homepage student panel
    Route::get('/', [Student::class, 'index'])->name('student.homepage');

    Route::get('/student-panel/exams-results', [Student::class, 'showExamResults'])->name('student.exams');

    Route::get('/student-panel/timetable', [Student::class, 'showTimetable'])->name('student.timetable');

    Route::get('/student-panel/library', [Student::class, 'showLibrary'])->name('student.library');
    Route::get('/student-panel/read', [Student::class, 'showRead'])->name('student.read');

    Route::get('/student-panel/feespayment', [Student::class, 'showFees'])->name('student.feespayment');

    Route::post('/student-panel/context', [StudentContextController::class, 'switch'])->name('student.context.switch');



    /////////////////////////////////////////////////////////////////////////////////////////////////////////////
    ///////////////get the announcemnts view through a controller

    Route::get('/student-panel/announcements',[StudentController::class, 'viewAnnouncements'])->name('student.announcements');

    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////

    Route::get('/student-panel/assignments', [AssignmentController::class, 'showStudentAssignments'])->name('student.assignments');

    Route::get('/student-panel/attendance/checkin', fn () => redirect()->route('student.attendance.report'))->name('student.attendance.checkin');
    Route::get('/student-panel/attendance/attendancereport', [Student::class, 'showAttendanceReport'])->name('student.attendance.report');

    Route::get('/student-panel/health', [StudentHealthController::class, 'index'])->name('student.health');
    Route::post('/student-panel/health/profile', [StudentHealthController::class, 'updateProfile'])->name('student.health.profile');
    Route::post('/student-panel/health/appointments', [StudentHealthController::class, 'storeAppointment'])->name('student.health.appointments.store');
    Route::delete('/student-panel/health/appointments/{appointment}', [StudentHealthController::class, 'destroyAppointment'])->name('student.health.appointments.destroy');
    Route::post('/student-panel/health/documents', [StudentHealthController::class, 'storeDocument'])->name('student.health.documents.store');
    Route::delete('/student-panel/health/documents/{document}', [StudentHealthController::class, 'destroyDocument'])->name('student.health.documents.destroy');


    ///////////////////////////////////////////////////////////
    //for dashboard
    Route::get('/teacher-dashboard', [TeacherController::class, 'dashboard'])->name('teacher.dashboard');

    ///////////////////////////////////////////////////////////
    //for announcements

    ////view the announcements page suing the controller
    Route::get('/teacher-announcements', 
    [AnnouncementController::class, 'viewAnnouncements'])
    ->name('teacher.announcements');

    //submit the announcement using controller
    Route::post('/teacher-addannouncement',
    [AnnouncementController::class, 'addAnnouncement']  
    )->name('teacher.addannouncement');

    //update the announcement using controller
    Route::post('/teacher-updateannouncement',
    [AnnouncementController::class, 'updateAnnouncement']  
    )->name('teacher.updateannouncement');

    Route::delete('/teacher-announcements/{announcement}',
    [AnnouncementController::class, 'deleteAnnouncement']
    )->name('teacher.announcements.destroy');

    Route::get('/staff-announcements',
    [AnnouncementController::class, 'viewStaffAnnouncements']
    )->name('staff.announcements');




/////////////////////////////////////////////////////////////////
///routes for student enrollment

//route to show student enrollment settings
Route::get('/teacher-studentenrollment', [StudentApplicants::class, 'showSettings'])->name('teacher.studentenrollment.settings');
Route::post('/teacher-studentenrollment', [StudentApplicants::class, 'saveSettings'])->name('teacher.studentenrollment.settings.save');


//////////////////////////////////////////////////////////////////////////////////
///view the applicants page using contoller
Route::get('/teacher-studentapplicants', 
[StudentApplicants::class,'ViewStudentApplicants'])
->name('teacher.studentenrollment.applicants');

//reject applicant route using controller pass the id of the applicant as well
Route::post('/teacher-rejectapplicant/{id}',
[StudentApplicants::class,'RejectApplicant'])
->name('teacher.studentenrollment.rejectapplicant');

//approve applicant route using controller pass the id of the applicant as well
Route::post('/teacher-approveapplicant/{id}',
[StudentApplicants::class,'ApproveApplicant'])
->name('teacher.studentenrollment.approveapplicant');

Route::post('/teacher-passapplicant/{id}',
[StudentApplicants::class,'PassApplicant'])
->name('teacher.studentenrollment.passapplicant');

Route::post('/teacher-failapplicant/{id}',
[StudentApplicants::class,'FailApplicant'])
->name('teacher.studentenrollment.failapplicant');

Route::post('/teacher-admitapplicant/{id}',
[StudentApplicants::class,'AdmitApplicant'])
->name('teacher.studentenrollment.admitapplicant');

// AJAX route to get applicants counts (pending, approved, rejected)
Route::get('/teacher-studentenrollment-counts',
[StudentApplicants::class,'GetApplicantsCounts'])
->name('teacher.studentenrollment.counts');


// Serve PDFs directly with proper headers (bypasses storage.local route issues)
// Added headers to prevent browser extensions like IDM from intercepting
Route::get('/serve-pdf/{path}', function($path) {
    $fullPath = storage_path('app/public/' . base64_decode($path));
    
    if (!file_exists($fullPath) || !is_file($fullPath)) {
        abort(404, 'PDF file not found');
    }
    
    return response()->file($fullPath, [
        'Content-Type' => 'application/pdf',
        'Content-Disposition' => 'inline; filename="document.pdf"',
        'X-Content-Type-Options' => 'nosniff',
        'Cache-Control' => 'public, max-age=3600',
    ]);
})->where('path', '.*')->name('serve.pdf');


//route for analytics 
Route::get('/teacher-studentenrollment-analytics', [StudentApplicants::class, 'ViewAnalytics'])
    ->name('teacher.studentenrollment.analytics');





//////////////////////////////////////////////////


    //profile route using controller
    Route::get('/teacher-profile', [Teacherprofile::class, 'showProfile'])->name('teacher.profile');

    //update profile route
    Route::post('/teacher-profile', [Teacherprofile::class, 'updateProfile'])->name('teacher.updateprofile');


////////////////////////////////////////////

    Route::get('/teacher-exams', [ExamController::class, 'index'])->name('teacher.exams');
    Route::post('/teacher-exams', [ExamController::class, 'store'])->name('teacher.exams.store');
    Route::post('/teacher-exams/{exam}/open', [ExamController::class, 'open'])->name('teacher.exams.open');
    Route::post('/teacher-exams/{exam}/publish', [ExamController::class, 'publish'])->name('teacher.exams.publish');
    Route::post('/teacher-exams/{exam}/unpublish', [ExamController::class, 'unpublish'])->name('teacher.exams.unpublish');

    Route::get('/teacher-postresults', [PostExamResults::class , 'showPostExamPage'])->name('teacher.postresults');
    Route::post('/teacher-postresults', [PostExamResults::class , 'postExamResults'])->name('teacher.postresults.submit');
    Route::post('/teacher-editexamresults', [PostExamResults::class , 'updateExamResult'])->name('teacher.editexamresults.submit');


//////////////////////////////////////////////////////////////////




    Route::get('/teacher-generateresults', [GenerateExamController::class, 'generateExamPage'])->name('teacher.generateresults');
    Route::post('teacher-savegeneratedresults', [GenerateExamController::class, 'saveGeneratedResults'])->name('teacher.savegeneratedresults');
    


////////////////////////////////////////////////////////
//////generate timetable routes



    Route::get('/teacher-generatedtimetable', [GeneratedTimetableController::class, 'viewGeneratedTimetable'])
    ->name('teacher.generatedtimetable.view');

    //route to handle input 
    Route::post('/teacher-timetableconditions', [GeneratedTimetableController::class, 'generateTimetable'])
    ->name('teacher.timetableconditions.submit');



////////////////////////////////////////////////////////////////////////

    Route::get('/teacher-examanalysis', [ExamAnalysisController::class, 'index'])->name('teacher.examanalysis');

    //for view schedule
    Route::get('/teacher-schedule', [TeacherController::class, 'showSchedule'])->name('teacher.schedule');

    //for exam timetable generation
    Route::get('/teacher-examtimetable', function () {
        return view('TeacherPanel.generateexamtimetable');
    })->name('teacher.generateexamtimetable');


    ////////////////////////////////////////////////////////////////////////////////
    //route to add in the teacher dashboard 
    //routes for loan section in the teacher dashboard
    ////////////////////////////////////////////////////////////////////////////////

    /*
    Route::get('/teacher-loans-dashboard', function () {
        
        return view('TeacherPanel.loan.dashboard');
    })->name('teacher.loans'); */

    Route::get('/teacher-loans-dashboard', [LoanApplicationController::class, 'show'])->name('teacher.loans');

    Route::get('/teacher-loans-progress', [LoanApplicationController::class, 'track'])->name('teacher.loans.track');

    //route to view teacher loan proposals/progress page
    Route::get('/teacher-loans-proposals', [LoanApplicationController::class, 'proposals'])
    ->name('teacher.loans.proposals');

    //route to store the loan application using controller
    Route::post('/teacher-loans-apply', [LoanApplicationController::class, 'store'])
    ->name('teacher.loans.apply.store');
    
    ///////////////////////////////////////////////////////////
    //////register student attendances routes


    //for registering students attendance view route using controller
    Route::get('/teacher-registerstudentattendance', [AttendanceController::class, 'registerStudentAttendance'])->name('teacher.registerstudentattendance.view');
    Route::post('/teacher-registerstudentattendance', [AttendanceController::class, 'saveAttendance'])->name('teacher.registerstudentattendance.save');


    /////////////////////////////////////////////////////////// end of register student attendance routes

    //////////////////////////////////////////////////////////////////// 
    ////show student attendance report route
    
    //view the student Attendance report using controller
    Route::get('/teacher-studentattendancereport', [StudentAttendanceReport::class, 'ViewStudentAttendance'])
    ->name('studentattendancereport');
    Route::get('/teacher-studentattendancereport/export', [StudentAttendanceReport::class, 'export'])
    ->name('studentattendancereport.export');




    //////////////////////////////////////////////////////////// 
    ///////////teacher role assignment routes

    //route to show available teacher roles using controller
    Route::get('/teacher-assignroles', [TeacherRoleController::class, 'showAssignRoles'])->name('teacher.assignroles');

    //handle submitted assigned roles form
    Route::post('/teacher-assignroles', [TeacherRoleController::class, 'assignTeacherRoles'])->name('teacher.assignroles.submit');
    Route::delete('/teacher-assignroles/{id}', [TeacherRoleController::class, 'removeTeacherRole'])->name('teacher.assignroles.remove');

    ////////////////////////////////////////////////////////////// end of teacher role assignment routes


///////////////////////////////////////////////////////////////    
//////assign subject to teachers routes


    //view assign subject route 
    Route::get('/teacher-assignsubjects', [AssignedSubjectController::class, 'showAssignedSubjects'])->name('teacher.assignsubjects');

    //assign subject to teachers route to handle form submission
    Route::post('/teacher-assignsubjects', [AssignedSubjectController::class, 'assignSubjectToTeacher'])->name('teacher.assignsubjects.submit');
    Route::delete('/teacher-assignsubjects/{id}', [AssignedSubjectController::class, 'removeAssignedSubject'])->name('teacher.assignsubjects.remove');


/////////////////////////////////////////////////////////////

    //show assign classes
    Route::get('/teacher-assignclasses', [AssignClasses::class, 'showAssignClasses'])->name('teacher.assignclasses');

    //assign classes route to handle form submission
    Route::post('/teacher-assignclasses', [AssignClasses::class, 'assignClasses'])->name('teacher.assignclasses.submit');
    Route::post('/teacher-assignclasses/{classId}/unassign', [AssignClasses::class, 'unassignClass'])->name('teacher.assignclasses.unassign');
    Route::get('/teacher-manage-classes', [AssignClasses::class, 'manageClasses'])->name('teacher.manageclasses');
    Route::post('/teacher-manage-classes', [AssignClasses::class, 'storeClass'])->name('teacher.manageclasses.store');
    Route::patch('/teacher-manage-classes/{classId}/archive', [AssignClasses::class, 'archiveClass'])->name('teacher.manageclasses.archive');
    Route::patch('/teacher-manage-classes/{classId}/restore', [AssignClasses::class, 'restoreClass'])->name('teacher.manageclasses.restore');
    Route::post('/teacher-manage-subclasses', [AssignClasses::class, 'storeSubclass'])->name('teacher.managesubclasses.store');
    Route::delete('/teacher-manage-subclasses/{subclassId}', [AssignClasses::class, 'removeSubclass'])->name('teacher.managesubclasses.remove');



////////////////////////////////////////////////////////////////////////////
////////teachers assignments pages

    Route::get('/teacher-assignments', [AssignmentController::class, 'showTeacherAssignments'])->name('teacher.assignments');
    Route::post('/teacher-assignments', [AssignmentController::class, 'storeTeacherAssignment'])->name('teacher.assignments.submit');
    Route::put('/teacher-assignments/{assignment}', [AssignmentController::class, 'updateTeacherAssignment'])->name('teacher.assignments.update');
    Route::post('/teacher-assignments/{assignment}/publish', [AssignmentController::class, 'publishTeacherAssignment'])->name('teacher.assignments.publish');
    Route::post('/teacher-assignments/{assignment}/close', [AssignmentController::class, 'closeTeacherAssignment'])->name('teacher.assignments.close');
    Route::delete('/teacher-assignments/{assignment}', [AssignmentController::class, 'destroyTeacherAssignment'])->name('teacher.assignments.destroy');



/////////////////////////////////////////////////////////////end of teacher panel routes

    //routes to handle student and parent registrations submissions
    Route::post('/studentregistration', [ParentregistrationController::class, 'StudentRegistration'])->name('studentregistration');

    Route::post('/parentregistration', [ParentregistrationController::class, 'ParentRegistration'])->name('parentregistration');

    //logout route
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

});



//middleware for routes that do not require authentication
Route::middleware('guest')->controller(AuthController::class)->group(function(){

    //routes showing the login and signup forms
    Route::get('/login', 'showLogin')->name('showlogin');
    Route::get('/signup', 'showSignUp')->name('showsignup');

});


Route::get('/parentregistration',[ParentregistrationController::class , 'showParentRegistration'])->name('showparentregistration');

Route::get('/studentregistration',[ParentregistrationController::class , 'showStudentRegistration'])->name('showstudentregistration');


//routes handling login and signup form submissions
Route::post('/login', [AuthController::class , 'login'])->name('login');
Route::post('/signup', [AuthController::class , 'signup'])->name('signup');


//route to show teacher registration form
Route::get('teacher-registration',[TeacherregistrationController::class, 'showTeacherRegistration'])->name('showteacherregistration');

//route to handle teacher registration form submission
Route::post('teacher-registration',[TeacherregistrationController::class, 'register'])->name('teacherregistration');





Route::middleware(['auth', 'accountant'])->group(function () {

//////////////////////////////////////////////////////////////////////
//route for accounting

//route for dashboard
Route::get('/accounting-dashboard', [AccountantController::class, 'dashboard'])->name('accounting.dashboard');
Route::get('/accounting-search', [AccountantController::class, 'search'])->name('accounting.search');

//route for fee management
Route::get('/fee-management', [AccountantController::class, 'feeManagement'])->name('accounting.feeManagement');
Route::get('/fee-analytics', [AccountantController::class, 'feeAnalytics'])->name('accounting.feeAnalytics');

Route::get('/fee-collection', [FeePaymentController::class, 'index'])->name('accounting.feeCollection');
Route::post('/fee-collection', [FeePaymentController::class, 'store'])->name('accounting.feeCollection.store');
Route::get('/fee-balances', [FeePaymentController::class, 'balances'])->name('accounting.feeBalances');
Route::get('/fee-balances/{student}', [FeePaymentController::class, 'show'])->name('accounting.feeBalances.show');
Route::get('/fee-payments/{id}/receipt', [FeePaymentController::class, 'receipt'])->name('accounting.feeReceipt');

////////////////////////////////////////////////////////////////////////////////////
////////////////////////////////////////////////////////////////////////////////////

//route for fee-structure

Route::get('/fee-structure' , 
[feestructure::class, 'viewFeeStructure'])
->name('accounting.feeStructure');

Route::get('/fee-structure/export', [feestructure::class, 'exportFeeStructure'])
->name('accounting.feeStructure.export');

//route to save fee structure
Route::post('/fee-structure-save' , 
[feestructure::class, 'savefeestructure'])
->name('accounting.feeStructure.save');

Route::post('/fee-structure/{feeStructure}', [feestructure::class, 'updateFeeStructure'])
->name('accounting.feeStructure.update');

//route for fee settings page

Route::get('/fee-settings' ,
[FeeOptionsController::class, 'viewFeeSettings'])
->name('accounting.feeSettings');

//route to save the settings 
Route::post('/fee-settings' ,
[FeeOptionsController::class, 'saveFeeSettings'])
->name('accounting.feeSettings.save');



///////////////////////////////////////////////////////////////////////////////////////////
///////////////////////////////////////////////////////////////////////////////////////////

//route for income management
Route::get('/income-management', [AccountantController::class, 'incomeHub'])->name('accounting.incomeManagement');
Route::post('/income-management/other', [AccountantController::class, 'storeOtherIncome'])->name('accounting.income.other');
Route::post('/income-management/other/{txn}/void', [AccountantController::class, 'voidOtherIncome'])->name('accounting.income.other.void');

//route for enrollment income management
Route::get('/enrollment-income', [AccountantController::class, 'enrollmentIncome'])->name('accounting.enrollmentIncome');
Route::post('/enrollment-income/amount', [AccountantController::class, 'saveAdmissionFee'])->name('accounting.admissionFee.save');
Route::post('/enrollment-income/pay', [AccountantController::class, 'storeAdmissionPayment'])->name('accounting.admissionPay.store');
Route::post('/enrollment-income/{payment}/void', [AccountantController::class, 'voidAdmissionPayment'])->name('accounting.admissionPay.void');
Route::get('/enrollment-income/csv-template', [AccountantController::class, 'admissionCsvTemplate'])->name('accounting.admissionPay.template');
Route::post('/enrollment-income/import', [AccountantController::class, 'importAdmissionPayments'])->name('accounting.admissionPay.import');


////////////////////////////////////////////////////////////////////////////
//////////////////////////////////////////////////////////////////////////

Route::get('/expenses-management', [ExpenseController::class, 'index'])->name('accounting.expensesManagement');
Route::post('/expenses-management', [ExpenseController::class, 'store'])->name('accounting.expensesManagement.store');
Route::put('/expenses-management/{expense}', [ExpenseController::class, 'update'])->name('accounting.expensesManagement.update');
Route::delete('/expenses-management/{expense}', [ExpenseController::class, 'destroy'])->name('accounting.expensesManagement.destroy');

//////////////////////////////////////////////////////////////////////////////////////////////
//////////////////////////////////////////////////////////////////////////////////////////////

//route for payroll management
Route::get('/payroll-management', [AccountantController::class, 'payrollHub'])->name('accounting.payrollManagement');
Route::get('/payroll-management/{id}/payslip', [AccountantController::class, 'payrollPayslip'])->name('accounting.payrollPayslip');
Route::post('/payroll-management/remit', [AccountantController::class, 'remitStatutory'])->name('accounting.payrollRemit');

//route to process payroll runs for current period
Route::post('/payroll-management/process',
[PayrollConfigurationsController::class, 'processPayrollRuns'])
->name('accounting.payrollRuns.process');

//route to show payroll configuration page using controller
Route::get('/payroll-configuration', 
[PayrollConfigurationsController::class, 'showPayrollConfiguration'])
->name('accounting.payrollSettings');

//route to store payroll configuration data to the database using controller
Route::post('/payroll-configuration',
[PayrollConfigurationsController::class, 'storePayrollConfiguration'])
->name('accounting.payrollSettings.save');

//route to update payroll configuration
Route::put('/payroll-configuration/{id}',
[PayrollConfigurationsController::class, 'updatePayrollConfiguration'])
->name('accounting.payrollSettings.update');

//route to delete payroll configuration
Route::delete('/payroll-configuration/{id}',
[PayrollConfigurationsController::class, 'deletePayrollConfiguration'])
->name('accounting.payrollSettings.delete');

//route to store temporary payroll allowance/deduction changes
Route::post('/payroll-configuration/temporary-change',
[PayrollConfigurationsController::class, 'storeTemporaryPayrollChange'])
->name('accounting.payrollChanges.storeTemporary');

//////////////////////////////////////////////////////////////////////////////////////////////////
////////////////////////////////////////////////////////////////////////////////////////////////////

//route for loans manaagement
Route::get('/loans-management', [AccountantController::class, 'loansHub'])->name('accounting.loansManagement');

//route for proposal management - show all loan applications
Route::get('/loan-proposals', [LoanApplicationController::class, 'accountantProposals'])->name('accounting.proposalManagement');

//route for moving pending proposals to under review
Route::post('/loan-proposals/{loan}/under-review', [LoanApplicationController::class, 'moveToUnderReview'])->name('accounting.proposal.moveUnderReview');

//route for approving and rejecting under review proposals
Route::post('/loan-proposals/{loan}/approve', [LoanApplicationController::class, 'moveToApproved'])->name('accounting.proposal.approve');
Route::post('/loan-proposals/{loan}/reject', [LoanApplicationController::class, 'moveToRejected'])->name('accounting.proposal.reject');

// Static loan list is retired; old bookmarks land on the live loans hub.
Route::get('/loan-list', function () {
    return redirect()->route('accounting.loansManagement');
})->name('accounting.loanList');

//route for loan disbursements - show approved and disbursed loans
Route::get('/loan-disbursements', [LoanApplicationController::class, 'accountantDisbursements'])->name('accounting.loanDisbursements');
Route::post('/loan-disbursements/{loan}/disburse', [LoanApplicationController::class, 'moveToDisbursed'])->name('accounting.loanDisburse');
Route::get('/loan-repayments', [LoanApplicationController::class, 'accountantRepayments'])->name('accounting.loanRepayments');
Route::get('/loan-repayments/{loan}', [LoanApplicationController::class, 'accountantRepaymentShow'])->name('accounting.loanRepayments.show');
Route::post('/loan-repayments/{loan}', [LoanApplicationController::class, 'accountantRepaymentStore'])->name('accounting.loanRepayments.store');



//////////////////////////////////////////////////////////////////////////////////////////////
//////////////////////////////////////////////////////////////////////////////////////////////

Route::get('/banking-cash-management', [BankingController::class, 'index'])->name('accounting.bankingCashManagement');
Route::post('/banking-cash-management/accounts', [BankingController::class, 'storeAccount'])->name('accounting.banking.accounts.store');
Route::post('/banking-cash-management/transactions', [BankingController::class, 'storeTransaction'])->name('accounting.banking.transactions.store');
Route::post('/banking-cash-management/transfers', [BankingController::class, 'transfer'])->name('accounting.banking.transfer');
Route::post('/banking-cash-management/statement', [BankingController::class, 'importStatement'])->name('accounting.banking.statement.import');


//////////////////////////////////////////////////////////////////////////////////////////
//vendor management routes


Route::get('/vendors-management', [VendorController::class, 'index'])->name('accounting.vendorsManagement');
Route::post('/vendors-management', [VendorController::class, 'store'])->name('accounting.vendorsManagement.store');
Route::put('/vendors-management/{vendor}', [VendorController::class, 'update'])->name('accounting.vendorsManagement.update');
Route::delete('/vendors-management/{vendor}', [VendorController::class, 'destroy'])->name('accounting.vendorsManagement.destroy');
Route::get('/assets', [SchoolAssetController::class, 'index'])->name('accounting.assets');
Route::post('/assets', [SchoolAssetController::class, 'store'])->name('accounting.assets.store');
Route::post('/assets/depreciate', [SchoolAssetController::class, 'depreciate'])->name('accounting.assets.depreciate');
Route::put('/assets/{id}', [SchoolAssetController::class, 'update'])->name('accounting.assets.update');
Route::post('/assets/{id}/dispose', [SchoolAssetController::class, 'dispose'])->name('accounting.assets.dispose');
Route::delete('/assets/{id}', [SchoolAssetController::class, 'destroy'])->name('accounting.assets.destroy');
Route::get('/create-vendor', [VendorController::class, 'create'])->name('accounting.createVendor');
Route::get('/finance-categories', [FinanceCategoryController::class, 'index'])->name('accounting.financeCategories');
Route::post('/finance-categories', [FinanceCategoryController::class, 'store'])->name('accounting.financeCategories.store');
Route::put('/finance-categories/{category}', [FinanceCategoryController::class, 'update'])->name('accounting.financeCategories.update');
Route::delete('/finance-categories/{category}', [FinanceCategoryController::class, 'destroy'])->name('accounting.financeCategories.destroy');


//////////////////////////////////////////////////////////////////////////////////////////////
//////////////////////////////////////////////////////////////////////////////////////////////


//route for budgeting management
Route::get('/budgeting-management', [AccountantController::class, 'budgetHub'])->name('accounting.budgetingManagement');

///////////////////////////////////////////////////////////////

Route::controller(Budget::class)->group(function () {

    //display route
    Route::get('/create-budget', 'showBudgetManagement')->name('accounting.createBudget');

    //store budget data route
    Route::post('/store-budget', 'storeBudget')->name('accounting.storeBudget');
    Route::put('/update-budget/{id}', 'updateBudget')->name('accounting.updateBudget');
    Route::delete('/delete-budget/{id}', 'destroyBudget')->name('accounting.deleteBudget');

});



//routes for budget department management using controller grouping as well
Route::controller(BudgetDepartmentController::class)->group(function () {

    //display route
    Route::get('/department-management', 'viewbudgetdepartments')->name('accounting.departmentManagement');

    //create route
    Route::post('/create-department', 'createbudgetdepartment')->name('accounting.departmentManagement.create');

    //update route
    Route::post('/update-department/{id}', 'updatebudgetdepartment')->name('accounting.departmentManagement.update');

    //delete route
    Route::delete('/delete-department/{id}', 'deletebudgetdepartment')->name('accounting.departmentManagement.delete');

});

/////////////////////////////////////////////////////////////////////////////////////////////////
/////////////////////////////////////////////////////////////////////////////////
Route::get('/reports-management', [ReportController::class, 'index'])->name('accounting.reportsManagement');
Route::get('/reports/balance-sheet', [ReportController::class, 'balanceSheet'])->name('accounting.reports.balanceSheet');
Route::get('/reports/trial-balance', [ReportController::class, 'trialBalance'])->name('accounting.reports.trialBalance');
Route::get('/reports/cash-flow', [ReportController::class, 'cashFlow'])->name('accounting.reports.cashFlow');
Route::get('/reports/profit-loss', [ReportController::class, 'profitLoss'])->name('accounting.reports.profitLoss');
Route::get('/reports/pdf', [ReportController::class, 'pdf'])->name('accounting.reports.pdf');
Route::post('/reports/close-period', [ReportController::class, 'closePeriod'])->name('accounting.reports.closePeriod');
Route::get('/ledger/chart', [LedgerController::class, 'chart'])->name('accounting.ledger.chart');
Route::get('/ledger/journals', [LedgerController::class, 'journals'])->name('accounting.ledger.journals');
Route::get('/ledger/accounts/{code}', [LedgerController::class, 'account'])->name('accounting.ledger.account');

////////////////////////////////////////////////////////////////////////////////////////////////
/////////////////////////////////////////////////////////////////////////////////////////////////

Route::controller(InvoiceController::class)->group(function () {
    Route::get('/invoice-management', 'index')->name('accounting.invoiceManagement');
    Route::get('/create-invoice', 'create')->name('accounting.createInvoice');
    Route::post('/store-invoice', 'store')->name('accounting.storeInvoice');
    Route::get('/invoices/{id}/edit', 'edit')->name('accounting.editInvoice');
    Route::put('/invoices/{id}', 'update')->name('accounting.updateInvoice');
    Route::delete('/invoices/{id}', 'destroy')->name('accounting.deleteInvoice');
    Route::post('/invoices/{id}/send', 'send')->name('accounting.sendInvoice');
    Route::post('/invoices/{id}/pay', 'pay')->name('accounting.payInvoice');
    Route::post('/invoices/{id}/cancel', 'cancel')->name('accounting.cancelInvoice');
    Route::post('/invoices/{id}/refund', 'refund')->name('accounting.refundInvoice');
    Route::post('/invoices/{id}/remind', 'remind')->name('accounting.remindInvoice');
    Route::get('/invoices/{id}/print', 'print')->name('accounting.printInvoice');
    Route::get('/invoices/{id}/pdf', 'pdf')->name('accounting.pdfInvoice');
});



///////////////////////////////////////////////////////////////////////////////////////////////////
//route for settings 


//route to view the accountant settings page using controller
Route::get('/accounting-settings', 
[AccountantSettings::class, 'showSettings'])
->name('accounting.settings');

//route to handle psssf and nssf contributions settings form submission
Route::post('/accounting-settings',
[AccountantSettings::class, 'saveContributions'])
->name('accounting.contributionsSettings');

//route to handle health insurance settings form submission
Route::post('/accounting-settings/health-insurance',
[AccountantSettings::class, 'saveHealthInsuranceSettings'])
->name('accounting.healthInsuranceSettings');

//route to handle loan settings form submission
Route::post('/accounting-settings/loan-settings',
[AccountantSettings::class, 'saveLoanSettings'])
->name('accounting.loanSettings.save');
Route::post('/accounting-settings/profile', [AccountantSettings::class, 'updateProfile'])->name('accounting.settings.profile');
Route::post('/accounting-settings/password', [AccountantSettings::class, 'updatePassword'])->name('accounting.settings.password');

}); // end accountant auth routes

///////////////////////////////////////////////////////////////////////

//ROUTES FOR THE LIBRARY PANEL AS WELL
Route::get('/library-dashboard',function(){
    return view('LibraryPanel.dashboard');
})->name('library.dashboard');

//dashb

Route::get('/library-inventory',function(){
    return view('LibraryPanel.inventory');
})->name('library.inventory');

Route::get('/library-loans',function(){
    return view('LibraryPanel.loans');
})->name('library.loans');

Route::get('/library-catalog', [LibraryCatalogController::class, 'index'])->name('library.catalog');
Route::post('/library-catalog', [LibraryCatalogController::class, 'store'])->name('library.catalog.store');
Route::post('/library-categories', [LibraryCatalogController::class, 'storeCategory'])->name('library.categories.store');
Route::put('/library-catalog/{book}', [LibraryCatalogController::class, 'update'])->name('library.catalog.update');
Route::delete('/library-catalog/{book}', [LibraryCatalogController::class, 'destroy'])->name('library.catalog.destroy');

Route::get('/library-reservations',function(){
    return view('LibraryPanel.reservations');
})->name('library.reservations');

Route::get('/library-reports',function(){
    return view('LibraryPanel.reports');
})->name('library.reports');

Route::get('/library-settings',function(){
    return view('LibraryPanel.settings.library');
})->name('library.settings');

Route::middleware(['auth', 'hostel'])->group(function () {
    Route::get('/hostel-dashboard', [HostelDashboardController::class, 'index'])->name('hostel.dashboard');
    Route::get('/hostel-buildings', [HostelBuildingController::class, 'index'])->name('hostel.buildings');
    Route::post('/hostel-buildings', [HostelBuildingController::class, 'store'])->name('hostel.buildings.store');
    Route::get('/hostel-rooms', [HostelRoomController::class, 'index'])->name('hostel.rooms');
    Route::post('/hostel-rooms', [HostelRoomController::class, 'store'])->name('hostel.rooms.store');
    Route::get('/hostel-rooms/{room}', [HostelRoomController::class, 'show'])->name('hostel.rooms.show');
    Route::get('/hostel-allocations', [HostelAllocationController::class, 'index'])->name('hostel.allocations');
    Route::post('/hostel-allocations', [HostelAllocationController::class, 'store'])->name('hostel.allocations.store');
    Route::get('/hostel-checkin', fn () => view('HostelPanel.checkin'))->name('hostel.checkin');
    Route::get('/hostel-visitors', [HostelVisitorController::class, 'index'])->name('hostel.visitors');
    Route::post('/hostel-visitors', [HostelVisitorController::class, 'store'])->name('hostel.visitors.store');
    Route::post('/hostel-visitors/{visitor}/checkout', [HostelVisitorController::class, 'checkout'])->name('hostel.visitors.checkout');
    Route::get('/hostel-incidents', fn () => view('HostelPanel.incidents'))->name('hostel.incidents');
    Route::get('/hostel-fees', fn () => view('HostelPanel.fees'))->name('hostel.fees');
    Route::get('/hostel-settings', fn () => view('HostelPanel.settings'))->name('hostel.settings');
});






//////////////////////////////////////////////////////////////////////
//route for studentEnrollment

//route for student enrollment 
Route::get('/student-enrollment', 
[studentEnrollment::class, 'viewStudentEnrollment'])
->name('studentenrollment.form');

//route for thanks page after submission
Route::get('/student-enrollment/thanks', function(){
    return view('studentenrollmentThank');
})->name('studentenrollment.thanks');



