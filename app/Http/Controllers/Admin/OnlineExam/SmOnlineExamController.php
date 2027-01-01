<?php

namespace App\Http\Controllers\Admin\OnlineExam;

use DataTables;
use App\SmClass;
use App\SmStaff;
use App\SmParent;
use App\SmSection;
use App\SmStudent;
use App\SmSubject;
use Carbon\Carbon;
use App\SmOnlineExam;
use App\SmNotification;
use App\SmQuestionBank;
use App\SmQuestionGroup;
use App\SmAssignSubject;
use App\SmOnlineExamMark;
use App\SmGeneralSettings;
use Illuminate\Http\Request;
use App\Models\StudentRecord;
use App\SmOnlineExamQuestion;
use App\SmStudentTakeOnlineExam;
use App\Traits\NotificationSend;
use Illuminate\Support\Facades\DB;
use App\SmOnlineExamQuestionAssign;
use App\Http\Controllers\Controller;
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Support\Facades\Auth;
use App\SmOnlineExamQuestionMuOption;
use Illuminate\Support\Facades\Schema;
use App\OnlineExamStudentAnswerMarking;
use Illuminate\Support\Facades\Validator;
use Modules\OnlineExam\Entities\InfixOnlineExam;
use App\Http\Requests\Admin\OnlineExam\SmOnlineExamRequest;
use App\Services\OnlineExamQuestionImporter;
use App\Services\OnlineExamNotifier;
use App\Services\OnlineExamAttemptService;
use App\Services\OnlineExamTimeExtensionService;
use App\SmOnlineExamViolation;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Modules\OnlineExam\Entities\InfixStudentTakeOnlineExam;
use App\Http\Controllers\Admin\StudentInfo\SmStudentReportController;

class SmOnlineExamController extends Controller
{
    use NotificationSend;
    private $timeZone;
    public function __construct()
    {
        $this->middleware('PM');
        $this->timeZone = generalSetting()->timeZone->time_zone ?? 'Asia/Dhaka';
    }

    public function index()
    {
        $time_zone_setup = SmGeneralSettings::join('sm_time_zones', 'sm_time_zones.id', '=', 'sm_general_settings.time_zone_id')
            ->where('school_id', Auth::user()->school_id)->first();
        date_default_timezone_set($time_zone_setup->time_zone);
        try {
            if (teacherAccess()) {
                $teacher_info = SmStaff::where('user_id', Auth::user()->id)->first();
                $classes = $teacher_info->classes;
            } else {
                $classes = SmClass::get();
            }
            $sections = collect();
            $subjects = collect();
            $present_date_time = date("Y-m-d H:i:s");
            $present_time = date("H:i:s");
            return view('backEnd.examination.online_exam', compact('classes', 'sections', 'subjects', 'present_date_time', 'present_time'));
        } catch (\Exception $e) {
            Toastr::error('Operation Failed', 'Failed');
            return redirect()->back();
        }
    }

    public function viewOnlineExam($id)
    {
        try {
            $online_exam = SmOnlineExam::find($id);
            $assigned_questions = SmOnlineExamQuestionAssign::with('questionBank.questionMu')
                ->where('online_exam_id', $online_exam->id)
                ->where('academic_id', getAcademicId())
                ->where('school_id', Auth::user()->school_id)
                ->orderByDesc('id')
                ->get();
            return view('backEnd.examination.view_online_question', compact('online_exam', 'assigned_questions'));
        } catch (\Exception $e) {
            Toastr::error('Operation Failed', 'Failed');
            return redirect()->back();
        }
    }

    function universityOnlineExamStore($request)
    {
        DB::beginTransaction();
        try {
            $createdExams = [];
            foreach ($request->un_section_ids as $section) {
                $online_exam = new SmOnlineExam();
                $online_exam->title = $request->title;
                $online_exam->un_session_id = $request->un_session_id;
                $online_exam->un_faculty_id = $request->un_faculty_id;
                $online_exam->un_department_id = $request->un_department_id;
                $online_exam->un_semester_label_id = $request->un_semester_label_id;
                $online_exam->un_section_id = $section;
                $online_exam->un_subject_id = $request->un_subject_id;
                $online_exam->date = date('Y-m-d', strtotime($request->date));
                $online_exam->start_time = date('H:i:s', strtotime($request->start_time));
                $online_exam->end_time = date('H:i:s', strtotime($request->end_time));
                $online_exam->end_date_time = date('Y-m-d H:i:s', strtotime($request->date . ' ' . $request->end_time));
                $online_exam->percentage = $request->percentage;
                $online_exam->instruction = $request->instruction;
                $online_exam->status = 0;
                if ($request->auto_mark) {
                    $online_exam->auto_mark = $request->auto_mark;
                }
                $online_exam->applySecuritySettings($request);
                $online_exam->school_id = Auth::user()->school_id;
                $online_exam->un_academic_id = getAcademicId();
                $online_exam->save();
                $createdExams[] = $online_exam;
            }
            DB::commit();

            $notifier = app(OnlineExamNotifier::class);
            foreach ($createdExams as $online_exam) {
                $notifier->notifyUniversitySections('Online_Exam_Publish', [
                    'un_semester_label_id' => $online_exam->un_semester_label_id,
                    'un_section_id' => $online_exam->un_section_id,
                    'subject' => optional($online_exam->subject)->subject_name,
                ], $online_exam->un_semester_label_id, [$online_exam->un_section_id]);
            }

            Toastr::success('Operation successful', 'Success');
            return redirect()->route('online-exam');
        } catch (\Exception $e) {
            DB::rollBack();
            Toastr::error('Operation Failed', 'Failed');
            return redirect()->back();
        }
    }

    public function store(SmOnlineExamRequest $request)
    {
        if (moduleStatusCheck('University')) {
            return $this->universityOnlineExamStore($request);
        } else {

            DB::beginTransaction();
            try {
                $sections = array_values(array_unique(array_filter((array) $request->section)));
                $online_exam = new SmOnlineExam();
                $online_exam->title = $request->title;
                $online_exam->class_id = $request->class;
                $online_exam->section_id = $sections[0];
                $online_exam->subject_id = $request->subject;
                $online_exam->date = date('Y-m-d', strtotime($request->date));
                $online_exam->start_time = date('H:i:s', strtotime($request->start_time));
                $online_exam->end_time = date('H:i:s', strtotime($request->end_time));
                $online_exam->end_date_time = date('Y-m-d H:i:s', strtotime(($request->end_date ?: $request->date) . ' ' . $request->end_time));
                $online_exam->percentage = $request->percentage;
                $online_exam->instruction = $request->instruction;
                $online_exam->status = 0;
                if ($request->auto_mark) {
                    $online_exam->auto_mark = $request->auto_mark;
                }
                $online_exam->applySecuritySettings($request);
                $online_exam->school_id = Auth::user()->school_id;
                $online_exam->academic_id = getAcademicId();
                $online_exam->save();
                $online_exam->syncSections($sections);
                DB::commit();
            } catch (\Exception $e) {
                DB::rollBack();
                Toastr::error('Operation Failed', 'Failed');
                return redirect()->back();
            }

            app(OnlineExamNotifier::class)->notifyClassSections('Online_Exam_Publish', [
                'class_id' => $online_exam->class_id,
                'section_id' => $sections[0],
                'subject' => optional($online_exam->subject)->subject_name,
            ], (int) $online_exam->class_id, $sections);

            Toastr::success('Operation successful', 'Success');
            return redirect()->route('online-exam');
        }
    }

    public function edit($id)
    {
        $time_zone_setup = SmGeneralSettings::with('timeZone')->where('school_id', Auth::user()->school_id)
            ->first();
        date_default_timezone_set(@$time_zone_setup->timeZone->time_zone);
        try {
            $online_exam = SmOnlineExam::with('examSections')->find($id);
            if ($redirect = $this->redirectIfCityManagedExam($online_exam)) {
                return $redirect;
            }
            if (teacherAccess()) {
                $teacher_info = SmStaff::where('user_id', Auth::user()->id)->first();
                $classes = $teacher_info->classes;
            } else {
                $classes = SmClass::get();
            }
            $sections = SmAssignSubject::with('section')->where('class_id', $online_exam->class_id)->where('subject_id', $online_exam->subject_id)->get()->unique('section_id')->values();
            $examSectionIds = $online_exam->sectionIds();
            $subjects = SmAssignSubject::where('class_id', $online_exam->class_id)->whereIn('section_id', $examSectionIds ?: [0])->select('subject_id')->distinct('subject_id')->get();
            $present_date_time = date("Y-m-d H:i:s");
            $present_time = date("H:i:s");

            $editData=null;
            if (moduleStatusCheck('University')) {
                $editData = $online_exam;
            }
            return view('backEnd.examination.online_exam', compact('classes', 'sections', 'subjects', 'online_exam', 'present_date_time', 'present_time','editData', 'examSectionIds'));
        } catch (\Exception $e) {;
            Toastr::error('Operation Failed', 'Failed');
            return redirect()->back();
        }
    }
    function universityUpdate($request,$id){
        try {
            $online_exam = SmOnlineExam::find($id);
            if ($redirect = $this->redirectIfCityManagedExam($online_exam)) {
                return $redirect;
            }
            $online_exam->title = $request->title;
            $online_exam->un_session_id = $request->un_session_id;
            $online_exam->un_faculty_id = $request->un_faculty_id;
            $online_exam->un_department_id = $request->un_department_id;
            $online_exam->un_semester_label_id = $request->un_semester_label_id;
            $online_exam->un_section_id = $request->un_section_id;
            $online_exam->un_subject_id = $request->un_subject_id;
            
            $online_exam->date = date('Y-m-d', strtotime($request->date));
            $online_exam->start_time = date('H:i:s', strtotime($request->start_time));
            $online_exam->end_time = date('H:i:s', strtotime($request->end_time));
            $online_exam->end_date_time = date('Y-m-d H:i:s', strtotime($request->end_date . ' ' . $request->end_time));
            $online_exam->percentage = $request->percentage;
            $online_exam->instruction = $request->instruction;
            if ($request->auto_mark) {
                $online_exam->auto_mark = $request->auto_mark;
            }
            $online_exam->applySecuritySettings($request);

            $online_exam->save();
            Toastr::success('Operation successful', 'Success');
            return redirect('online-exam');
        } catch (\Exception $e) {
            Toastr::error('Operation Failed', 'Failed');
            return redirect()->back();
        }
    }
    public function update(SmOnlineExamRequest $request, $id)
    {
        if (moduleStatusCheck('University')) {
            return $this->universityUpdate($request,$id);
        } else {
        try {
            $online_exam = SmOnlineExam::find($id);
            if ($redirect = $this->redirectIfCityManagedExam($online_exam)) {
                return $redirect;
            }
            $online_exam->title = $request->title;
            $online_exam->class_id = $request->class;
            $online_exam->subject_id = $request->subject;
            $online_exam->date = date('Y-m-d', strtotime($request->date));
            $online_exam->start_time = date('H:i:s', strtotime($request->start_time));
            $online_exam->end_time = date('H:i:s', strtotime($request->end_time));
            $online_exam->end_date_time = date('Y-m-d H:i:s', strtotime($request->end_date . ' ' . $request->end_time));
            $online_exam->percentage = $request->percentage;
            $online_exam->instruction = $request->instruction;
            if ($request->auto_mark) {
                $online_exam->auto_mark = $request->auto_mark;
            }
            $online_exam->applySecuritySettings($request);

            $online_exam->save();
            $online_exam->syncSections((array) $request->section);
            Toastr::success('Operation successful', 'Success');
            return redirect('online-exam');
        } catch (\Exception $e) {
            Toastr::error('Operation Failed', 'Failed');
            return redirect()->back();
        }
        }
        
       
    }

    public function section()
    {
        try {
            $id = $_GET['id'];
            return response()->json(['response' => 'This is get method']);
        } catch (\Exception $e) {
            Toastr::error('Operation Failed', 'Failed');
            return redirect()->back();
        }
    }

    public function delete(Request $request)
    {
        try {
            $exam = SmOnlineExam::findOrFail($request->online_exam_id);
            if ($redirect = $this->redirectIfCityManagedExam($exam)) {
                return $redirect;
            }
            $blockers = $this->onlineExamDeleteBlockers((int) $exam->id);
            if ($blockers !== []) {
                $msg = 'This data already used in  : ' . implode(', ', $blockers) . ' Please remove those data first';
                Toastr::error($msg, 'Failed');
                return redirect()->back();
            }

            DB::transaction(function () use ($exam) {
                if (SmOnlineExam::examSectionsTableExists()) {
                    DB::table('sm_online_exam_sections')->where('online_exam_id', $exam->id)->delete();
                }
                $exam->delete();
            });

            Toastr::success('Operation successful', 'Success');
            return redirect()->route('online-exam');
        } catch (\Illuminate\Database\QueryException $e) {
            Toastr::error('Operation Failed', 'Failed');
            return redirect()->back();
        } catch (\Exception $e) {
            Toastr::error('Operation Failed', 'Failed');
            return redirect()->back();
        }
    }

    private function onlineExamDeleteBlockers(int $examId): array
    {
        $checks = [
            'sm_online_exam_question_assigns' => 'Online exam question assigns',
            'sm_online_exam_questions' => 'Online exam questions',
            'sm_student_take_online_exams' => 'Student take online exams',
            'online_exam_student_answer_markings' => 'Online exam student answer markings',
            'sm_online_exam_violations' => 'Online exam violations',
            'sm_online_exam_time_extensions' => 'Online exam time extensions',
            'city_online_exam_targets' => 'City online exam targets',
        ];

        $blockers = [];
        foreach ($checks as $table => $label) {
            if (!Schema::hasTable($table) || !Schema::hasColumn($table, 'online_exam_id')) {
                continue;
            }
            if (DB::table($table)->where('online_exam_id', $examId)->exists()) {
                $blockers[] = $label;
            }
        }

        return $blockers;
    }

    public function manageOnlineExamQuestion($id)
    {
        try {
            $online_exam = SmOnlineExam::with('examSections')->find($id);
            if ($redirect = $this->redirectIfCityManagedExam($online_exam)) {
                return $redirect;
            }
            $sectionIds = $online_exam->sectionIds();
            $assignedIds = SmOnlineExamQuestionAssign::where('online_exam_id', $id)->pluck('question_bank_id');
            $question_banks = SmQuestionBank::with('questionGroup')->where('class_id', $online_exam->class_id)
                ->where(function ($query) use ($sectionIds, $assignedIds) {
                    $query->whereIn('section_id', $sectionIds ?: [0]);
                    if ($assignedIds->isNotEmpty()) {
                        $query->orWhereIn('id', $assignedIds);
                    }
                })
                ->orderByDesc('id')
                ->get();
            $already_assigned = SmOnlineExamQuestionAssign::where('online_exam_id', $id)
                ->pluck('question_bank_id')
                ->toArray();
            $groups = SmQuestionGroup::orderBy('title')->get();
            return view('backEnd.examination.manage_online_exam', compact('online_exam', 'question_banks', 'already_assigned', 'groups'));
        } catch (\Exception $e) {
            Toastr::error('Operation Failed', 'Failed');
            return redirect()->back();
        }
    }

    public function downloadOnlineExamQuestionTemplate(): BinaryFileResponse
    {
        $path = base_path('online_exam_question_import_template.xlsx');
        abort_unless(is_file($path), 404);
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        return response()->download($path, 'online_exam_question_import_template.xlsx');
    }

    public function importOnlineExamQuestions(Request $request, $id, OnlineExamQuestionImporter $importer)
    {
        $request->validate([
            'group' => [
                'required',
                'integer',
                function ($attribute, $value, $fail) {
                    if (!SmQuestionGroup::where('id', $value)->exists()) {
                        $fail('Select an existing exam group.');
                    }
                },
            ],
            'question_file' => [
                'required',
                'file',
                'max:4096',
                function ($attribute, $value, $fail) {
                    $extension = strtolower($value->getClientOriginalExtension());
                    if (!in_array($extension, ['csv', 'xls', 'xlsx'], true)) {
                        $fail('Upload a CSV or Excel file.');
                    }
                },
            ],
        ]);

        try {
            $exam = SmOnlineExam::where('school_id', Auth::user()->school_id)->find($id);
            if (!$exam) {
                Toastr::error('Exam not found', 'Failed');
                return redirect()->route('online-exam');
            }
            if ($redirect = $this->redirectIfCityManagedExam($exam)) {
                return $redirect;
            }
            if ((int) $exam->status === 1) {
                Toastr::error('Questions cannot be imported after the exam is published.', 'Failed');
                return redirect()->back();
            }

            $result = $importer->import($exam, $request->file('question_file'), (int) $request->group);
            if ($result['errors'] !== []) {
                return redirect()->back()->with('import_errors', $result['errors']);
            }

            Toastr::success($result['imported'] . ' question(s) imported and assigned.', 'Success');
            return redirect()->back();
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Online exam question import failed', ['exam_id' => $id, 'error' => $e->getMessage()]);
            Toastr::error('Operation Failed', 'Failed');
            return redirect()->back();
        }
    }

    public function manageOnlineExamQuestionStore(Request $request)
    {
        try {
            $exam = SmOnlineExam::where('school_id', Auth::user()->school_id)->find($request->online_exam_id);
            if ($redirect = $this->redirectIfCityManagedExam($exam)) {
                return $redirect;
            }
            if ($request->question_type != 'M') {
                $online_question = new SmOnlineExamQuestion();
                $online_question->online_exam_id = $request->online_exam_id;
                $online_question->type = $request->question_type;
                $online_question->mark = $request->mark;
                $online_question->title = $request->question_title;
                $online_question->school_id = Auth::user()->school_id;
                $online_question->academic_id = getAcademicId();
                if ($request->question_type == "F") {
                    $online_question->suitable_words = $request->suitable_words;
                } elseif ($request->question_type == "T") {
                    $online_question->trueFalse = $request->trueOrFalse;
                }
                $result = $online_question->save();
                if ($result) {
                    Toastr::success('Operation successful', 'Success');
                    return redirect()->back();
                } else {
                    Toastr::error('Operation Failed', 'Failed');
                    return redirect()->back();
                }
            } else {
                DB::beginTransaction();
                try {
                    $online_question = new SmOnlineExamQuestion();
                    $online_question->online_exam_id = $request->online_exam_id;
                    $online_question->type = $request->question_type;
                    $online_question->mark = $request->mark;
                    $online_question->title = $request->question_title;
                    $online_question->school_id = Auth::user()->school_id;
                    $online_question->academic_id = getAcademicId();
                    $online_question->save();
                    $online_question->toArray();
                    $i = 0;
                    if (isset($request->option)) {
                        foreach ($request->option as $option) {
                            $i++;
                            $option_check = 'option_check_' . $i;
                            $online_question_option = new SmOnlineExamQuestionMuOption();
                            $online_question_option->online_exam_question_id = $online_question->id;
                            $online_question_option->title = $option;
                            $online_question_option->school_id = Auth::user()->school_id;
                            $online_question_option->academic_id = getAcademicId();
                            if (isset($request->$option_check)) {
                                $online_question_option->status = 1;
                            } else {
                                $online_question_option->status = 0;
                            }
                            $online_question_option->save();
                        }
                    }
                    DB::commit();
                    Toastr::success('Operation successful', 'Success');
                    return redirect()->back();
                } catch (\Exception $e) {
                    DB::rollBack();
                }
                Toastr::error('Operation Failed', 'Failed');
                return redirect()->back();
            }
        } catch (\Exception $e) {
            Toastr::error('Operation Failed', 'Failed');
            return redirect()->back();
        }
    }

    public function onlineExamPublish(Request $request, $id)
    {
        try {
            $time_zone_setup = SmGeneralSettings::join('sm_time_zones', 'sm_time_zones.id', '=', 'sm_general_settings.time_zone_id')
                ->where('school_id', Auth::user()->school_id)->first();
            if ($time_zone_setup && !empty($time_zone_setup->time_zone)) {
                date_default_timezone_set($time_zone_setup->time_zone);
            }
            $present_date_time = date("Y-m-d H:i:s");
            $publish = SmOnlineExam::find($id);

            if (!$publish) {
                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json(['success' => false, 'message' => 'Exam not found'], 404);
                }
                Toastr::error('Exam not found', 'Failed');
                return redirect()->back();
            }
            if ($publish->isExternallyManaged()) {
                $message = $publish->isZoneExam() ? __('exam.zone_exam_managed_by_zone') : __('exam.city_exam_managed_by_city');
                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json(['success' => false, 'message' => $message], 403);
                }
                Toastr::error($message, 'Failed');
                return redirect()->route('online-exam');
            }

            $class_id = $publish->class_id;
            $section_ids = $publish->sectionIds();
            if ($present_date_time > $publish->end_date_time) {
                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json(['success' => false, 'message' => 'Please update exam time'], 422);
                }
                Toastr::error('Please update exam time', 'Failed');
                return redirect()->back();
            }

            // One shared code per exam session — keep existing code if already set.
            if (empty($publish->exam_code)) {
                $publish->exam_code = SmOnlineExam::generateUniqueExamCode($publish->school_id);
            }
            $publish->status = 1;
            $publish->save();

            app(OnlineExamNotifier::class)->notifyPublishedExam($publish);

            $summary = $publish->fresh()->examSummary();

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Exam published successfully',
                    'exam' => $summary,
                ]);
            }

            Toastr::success('Operation successful', 'Success');
            return redirect()->route('online-exam')->with('published_exam_code', $summary);
        } catch (\Exception $e) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'Operation Failed'], 500);
            }
            Toastr::error('Operation Failed', 'Failed');
            return redirect()->back();
        }
    }

    public function onlineExamCode($id)
    {
        try {
            $exam = SmOnlineExam::find($id);
            if (!$exam) {
                return response()->json(['success' => false, 'message' => 'Exam not found'], 404);
            }

            if ((int) $exam->status !== 1) {
                return response()->json(['success' => false, 'message' => 'Exam is not published yet'], 422);
            }

            if (empty($exam->exam_code)) {
                $exam->assignExamCode();
            }

            return response()->json([
                'success' => true,
                'exam' => $exam->fresh()->examSummary(),
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Operation Failed'], 500);
        }
    }

    public function onlineExamPublishCancel($id)
    {
        try {
            $publish = SmOnlineExam::find($id);
            if ($redirect = $this->redirectIfCityManagedExam($publish)) {
                return $redirect;
            }
            $publish->status = 3;
            $publish->save();
            Toastr::error('Exam Expired', 'Failed');
            return redirect()->back();
        } catch (\Exception $e) {
            Toastr::error('Operation Failed', 'Failed');
            return redirect()->back();
        }
    }

    public function onlineQuestionEdit($id, $type, $examId)
    {
        try {
            $exam = SmOnlineExam::where('school_id', Auth::user()->school_id)->find($examId);
            if ($redirect = $this->redirectIfCityManagedExam($exam)) {
                return $redirect;
            }
            $online_exam_question = SmOnlineExamQuestion::find($id);
            return view('backEnd.examination.online_exam_question_edit', compact('id', 'type', 'examId', 'online_exam_question'));
        } catch (\Exception $e) {
            Toastr::error('Operation Failed', 'Failed');
            return redirect()->back();
        }
    }

    public function onlineExamQuestionEdit(Request $request)
    {
        try {
            $exam = SmOnlineExam::where('school_id', Auth::user()->school_id)->find($request->online_exam_id);
            if ($redirect = $this->redirectIfCityManagedExam($exam)) {
                return $redirect;
            }
            if ($request->question_type != 'M') {
                if (checkAdmin()) {
                    $online_question = SmOnlineExam::find($request->id);
                } else {
                    $online_question = SmOnlineExam::where('id', $request->id)->where('school_id', Auth::user()->school_id)->first();
                }
                $online_question->online_exam_id = $request->online_exam_id;
                $online_question->type = $request->question_type;
                $online_question->mark = $request->mark;
                $online_question->title = $request->question_title;
                if ($request->question_type == "F") {
                    $online_question->suitable_words = $request->suitable_words;
                } elseif ($request->question_type == "T") {
                    $online_question->trueFalse = $request->trueOrFalse;
                }
                $result = $online_question->save();
                if ($result) {
                    Toastr::success('Operation successful', 'Success');
                    return redirect()->back();
                } else {
                    Toastr::error('Operation Failed', 'Failed');
                    return redirect()->back();
                }
            } else {
                DB::beginTransaction();
                try {
                    if (checkAdmin()) {
                        $online_question = SmOnlineExamQuestion::find($request->id);
                    } else {
                        $online_question = SmOnlineExamQuestion::where('id', $request->id)->where('school_id', Auth::user()->school_id)->first();
                    }
                    $online_question->online_exam_id = $request->online_exam_id;
                    $online_question->type = $request->question_type;
                    $online_question->mark = $request->mark;
                    $online_question->title = $request->question_title;
                    $online_question->save();
                    $online_question->toArray();
                    SmOnlineExamQuestionMuOption::where('online_exam_question_id', $online_question->id)->delete();
                    $i = 0;
                    if (isset($request->option)) {
                        foreach ($request->option as $option) {
                            $i++;
                            $option_check = 'option_check_' . $i;
                            $online_question_option = new SmOnlineExamQuestionMuOption();
                            $online_question_option->online_exam_question_id = $online_question->id;
                            $online_question_option->title = $option;
                            $online_question_option->school_id = Auth::user()->school_id;
                            $online_question_option->academic_id = getAcademicId();
                            if (isset($request->$option_check)) {
                                $online_question_option->status = 1;
                            } else {
                                $online_question_option->status = 0;
                            }
                            $online_question_option->save();
                        }
                    }

                    DB::commit();
                    Toastr::success('Operation successful', 'Success');
                    return redirect()->back();
                } catch (\Exception $e) {
                    DB::rollBack();
                }
                Toastr::error('Operation Failed', 'Failed');
                return redirect()->back();
            }
        } catch (\Exception $e) {
            Toastr::error('Operation Failed', 'Failed');
            return redirect()->back();
        }
    }

    public function onlineExamQuestionDelete(Request $request)
    {
        try {
            if (checkAdmin()) {
                $online_exam_question = SmOnlineExamQuestion::find($request->id);
            } else {
                $online_exam_question = SmOnlineExamQuestion::where('id', $request->id)->where('school_id', Auth::user()->school_id)->first();
            }
            $exam = $online_exam_question
                ? SmOnlineExam::where('school_id', Auth::user()->school_id)->find($online_exam_question->online_exam_id)
                : null;
            if ($redirect = $this->redirectIfCityManagedExam($exam)) {
                return $redirect;
            }
            if ($online_exam_question->type == "M") {
                SmOnlineExamQuestionMuOption::where('online_exam_question_id', $online_exam_question->id)->delete();
                $online_exam_question->delete();
            } else {
                $online_exam_question->delete();
            }

            Toastr::success('Operation successful', 'Success');
            return redirect()->back();
        } catch (\Exception $e) {
            Toastr::error('Operation Failed', 'Failed');
            return redirect()->back();
        }
    }

    public function onlineExamMarksRegister($id)
    {
        try {
            $online_exam_question = SmOnlineExam::where('id', $id)->where('school_id', Auth::user()->school_id)->firstOrFail();
            $studentRecords = $this->examStudentRecords($online_exam_question);
            $student_ids = $studentRecords->pluck('student_id')->toArray();
            app(OnlineExamAttemptService::class)->submitExpiredAttempts($online_exam_question);
            $present_students = SmStudentTakeOnlineExam::whereIn('student_id', $student_ids ?: [0])
                ->where('online_exam_id', $online_exam_question->id)
                ->where('school_id', Auth::user()->school_id)
                ->pluck('student_id')
                ->unique()
                ->values()
                ->all();
            $locked_students = SmStudentTakeOnlineExam::whereIn('student_id', $student_ids ?: [0])
                ->where('online_exam_id', $online_exam_question->id)
                ->where('school_id', Auth::user()->school_id)
                ->where('security_status', 'locked')
                ->pluck('student_id')
                ->all();
            return view('backEnd.examination.online_exam_marks_register', compact('online_exam_question', 'present_students', 'studentRecords', 'locked_students'));
        } catch (\Exception $e) {
            Toastr::error('Operation Failed', 'Failed');
            return redirect()->back();
        }
    }

    public function onlineExamMarksStore(Request $request)
    {
        try {
            if (checkAdmin()) {
                SmOnlineExamMark::where('exam_id', $request->exam_id)->delete();
            } else {
                SmOnlineExamMark::where('exam_id', $request->exam_id)->where('school_id', Auth::user()->school_id)->delete();
            }
            $counter = 0;
            foreach ($request->students as $student) {
                $counter++;
                $marks = 'marks_' . $counter;
                $abs = 'abs_' . $counter;
                $online_mark = new SmOnlineExamMark();
                $online_mark->exam_id = $request->exam_id;
                $online_mark->subject_id = $request->subject_id;
                $online_mark->student_id = $student;
                $online_mark->school_id = Auth::user()->school_id;
                $online_mark->academic_id = getAcademicId();
                if (isset($request->$abs)) {
                    $online_mark->abs = $request->$abs;
                } else {
                    $online_mark->marks = $request->$marks;
                    $online_mark->abs = 0;
                }
                $online_mark->save();
            }

            Toastr::success('Operation successful', 'Success');
            return redirect('online-exam');
        } catch (\Exception $e) {
            Toastr::error('Operation Failed', 'Failed');
            return redirect()->back();
        }
    }

    public function onlineExamResult($id)
    {
        try {
            $online_exam_question = SmOnlineExam::where('id', $id)->where('school_id', Auth::user()->school_id)->firstOrFail();
            $online_exam_question->load(['assignQuestions.questionBank', 'class', 'subject']);
            $studentRecords = $this->examStudentRecords($online_exam_question);
            $student_ids = $studentRecords->pluck('student_id')->all();
            app(OnlineExamAttemptService::class)->submitExpiredAttempts($online_exam_question);
            $exam_attempts = SmStudentTakeOnlineExam::where('online_exam_id', $online_exam_question->id)
                ->where('school_id', Auth::user()->school_id)
                ->whereIn('student_id', $student_ids ?: [0])
                ->orderByDesc('id')
                ->get()
                ->unique('student_id')
                ->keyBy('student_id');
            $present_students = $exam_attempts->keys()->map(fn ($studentId) => (int) $studentId)->all();
            $total_marks = $online_exam_question->assignQuestions
                ->unique('question_bank_id')
                ->sum(function ($assignQuestion) {
                    return optional($assignQuestion->questionBank)->marks ?? 0;
                });
            $exam_violations = SmOnlineExamViolation::forSchool((int) Auth::user()->school_id, getAcademicId())
                ->where('online_exam_id', $online_exam_question->id)
                ->orderBy('created_at')
                ->get()
                ->groupBy('student_id');
            return view('backEnd.examination.online_exam_result_view', compact('online_exam_question', 'studentRecords', 'present_students', 'exam_attempts', 'total_marks', 'exam_violations'));
        } catch (\Exception $e) {
            Toastr::error('Operation Failed', 'Failed');
            return redirect()->back();
        }
    }

    public function onlineExamQuestionAssign(Request $request)
    {
        try {
            $exam = SmOnlineExam::where('school_id', Auth::user()->school_id)->find($request->online_exam_id);
            if ($exam && $exam->isExternallyManaged()) {
                return response()->json(['success' => false, 'message' => $exam->isZoneExam() ? __('exam.zone_exam_managed_by_zone') : __('exam.city_exam_managed_by_city')], 403);
            }
            if ($request->checkbox) {
                $alreadyAssigned = SmOnlineExamQuestionAssign::where('online_exam_id', $request->online_exam_id)
                    ->where('question_bank_id', $request->questions)
                    ->where('school_id', Auth::user()->school_id)
                    ->exists();
                if (!$alreadyAssigned) {
                    $assign = new SmOnlineExamQuestionAssign();
                    $assign->online_exam_id = $request->online_exam_id;
                    $assign->question_bank_id = $request->questions;
                    $assign->school_id = Auth::user()->school_id;
                    $assign->academic_id = getAcademicId();
                    $assign->save();
                }
            } else {
                SmOnlineExamQuestionAssign::where('question_bank_id', $request->questions)->delete();
                if (checkAdmin()) {
                    SmOnlineExamQuestionAssign::where('question_bank_id', $request->questions)->delete();
                } else {
                    SmOnlineExamQuestionAssign::where('question_bank_id', $request->questions)->where('school_id', Auth::user()->school_id)->delete();
                }
            }
            return response()->json('success');
        } catch (\Exception $e) {
            Toastr::error('Operation Failed', 'Failed');
            return redirect()->back();
        }
    }

    public function viewOnlineQuestionModal($id)
    {
        try {
            $question_bank = SmQuestionBank::find($id);
            return view('backEnd.examination.online_eaxm_question_view_modal', compact('question_bank'));
        } catch (\Exception $e) {
            Toastr::error('Operation Failed', 'Failed');
            return redirect()->back();
        }
    }

    public function onlineExamMarking($exam_id, $s_id)
    {
        $online_exam_info = SmOnlineExam::where('id', $exam_id)->where('school_id', Auth::user()->school_id)->firstOrFail();
        try {
            $online_take_exam_mark = SmStudentTakeOnlineExam::where('online_exam_id', $exam_id)
                ->where('student_id', $s_id)
                ->where('school_id', Auth::user()->school_id)
                ->when(moduleStatusCheck('University'), function ($query) {
                    return $query->where('un_academic_id', getAcademicId());
                })
                ->when(!moduleStatusCheck('University'), function ($query) {
                    return $query->where('academic_id', getAcademicId());
                })
                ->first();
            app(OnlineExamAttemptService::class)->submitIfExpired($online_exam_info, $online_take_exam_mark);
            if ($online_take_exam_mark) {
                $online_take_exam_mark->refresh();
            }
            $assign_questions = SmOnlineExamQuestionAssign::with('questionBank')
                ->where('online_exam_id', $exam_id)
                ->where('school_id', Auth::user()->school_id)
                ->orderByDesc('id')
                ->get()
                ->unique('question_bank_id')
                ->values();
            $total_mark = $assign_questions->sum(function ($q) {
                return optional($q->questionBank)->marks ?? 0;
            });
            $violations = SmOnlineExamViolation::forSchool((int) Auth::user()->school_id, getAcademicId())
                ->where('online_exam_id', $exam_id)
                ->where('student_id', $s_id)
                ->orderBy('created_at')
                ->get();
            if ($online_exam_info->auto_mark == 1) {
                $take_online_exam = SmStudentTakeOnlineExam::where('online_exam_id', $exam_id)->where('student_id', $s_id)
                ->where('school_id', Auth::user()->school_id)
                ->when(moduleStatusCheck('University'), function ($query) {
                    return $query->where('un_academic_id', getAcademicId());
                })
                ->when(!moduleStatusCheck('University'), function ($query) {
                    return $query->where('academic_id', getAcademicId());
                })
                
                ->first();
                return view('backEnd.examination.online_answer_auto_marking', compact('take_online_exam', 'online_exam_info', 's_id', 'online_take_exam_mark', 'assign_questions', 'total_mark', 'violations'));
            } else {
                $take_online_exam = SmStudentTakeOnlineExam::where('online_exam_id', $exam_id)->where('student_id', $s_id)
                ->where('school_id', Auth::user()->school_id)
                ->when(moduleStatusCheck('University'), function ($query) {
                    return $query->where('un_academic_id', getAcademicId());
                })
                ->when(!moduleStatusCheck('University'), function ($query) {
                    return $query->where('academic_id', getAcademicId());
                })
                ->first();
                return view('backEnd.examination.online_answer_marking', compact('take_online_exam', 'online_exam_info', 's_id', 'online_take_exam_mark', 'assign_questions', 'total_mark', 'violations'));
            }
        } catch (\Exception $e) {
            Toastr::error('Operation Failed', 'Failed');
            return redirect()->back();
        }
    }

    public function onlineExamMarkingStore(Request $request)
    {
        try {
            $exam_questions = SmOnlineExamQuestionAssign::where('online_exam_id', $request->online_exam_id)->get();
            foreach ($exam_questions as $question) {
                $question_id = $question->question_bank_id;
                $trueFalse = 'trueOrFalse_' . $question_id;
                $trueFalse = $request->$trueFalse;
                $suitable_words = 'suitable_words_' . $question_id;
                $suitable_words = $request->$suitable_words;
                $mcq_answer = 'options_' . $question_id;
                $mcq_answer = $request->$mcq_answer;
                $exam_info = SmOnlineExam::find($request->online_exam_id);
                $question_info = SmQuestionBank::find($question_id);
                $question_answer = OnlineExamStudentAnswerMarking::where('online_exam_id', $request->online_exam_id)
                    ->where('student_id', $request->student_id)->where('question_id', $question_id)->first();
                if ($question_answer == null) {
                    $question_answer = new OnlineExamStudentAnswerMarking();
                }
                $question_answer->online_exam_id = $exam_info->id;
                $question_answer->student_id = $request->student_id;
                $question_answer->question_id = $question_id;
                if ($question_info->type == 'M') {
                    $question_answer->user_answer = $mcq_answer;
                
                    $correct_answers = $question_info->questionMu->filter(function($option) {
                        return $option->status == 1;
                    })->pluck('id')->map('intval')->toArray();
                
                    $user_answers = is_array($mcq_answer) ? array_map('intval', $mcq_answer) : [intval($mcq_answer)];
                
                    $isCorrect = !empty(array_intersect($user_answers, $correct_answers));
                    if ($isCorrect) {
                        $question_answer->answer_status = 1;
                        $question_answer->obtain_marks = $question_info->marks;
                    } else {
                        $question_answer->answer_status = 0;
                        $question_answer->obtain_marks = 0;
                    }
                }
                
                if ($question_info->type == 'MI') {
                    if ($question_info->answer_type == 'radio') {
                        $question_answer->user_answer = $mcq_answer;
                        $currect_answer = $question_info->questionMu->where('status', 1)->first();
                        if ($mcq_answer != null && $mcq_answer == $currect_answer->id) {
                            $question_answer->answer_status = 1;
                            $question_answer->obtain_marks = $question_info->marks;
                        } else {
                            $question_answer->answer_status = 0;
                            $question_answer->obtain_marks = 0;
                        }
                    } else {
                        $image_answers = OnlineExamStudentAnswerMarking::where('online_exam_id', $request->online_exam_id)
                            ->where('student_id', $request->student_id)->where('question_id', $question_id)->get();
                        $student_answers = [];
                        foreach ($image_answers as $key => $value) {
                            $student_answers[] = (int)$value->user_answer;
                        }
                        $question_answers = [];
                        foreach ($question_info->questionMu as $key => $value) {
                            if ($value->status == 1) {
                                $question_answers[] = $value->id;
                            }
                        }
                        sort($student_answers);
                        sort($question_answers);
                        if ($student_answers === $question_answers) {
                            $question_answer->answer_status = 1;
                            $question_answer->obtain_marks = $question_info->marks;
                        } else {
                            $question_answer->answer_status = 0;
                            $question_answer->obtain_marks = 0;
                        }
                    }
                }
                if ($question_info->type == 'T') {
                    $question_answer->user_answer = $trueFalse;
                    $currect_answer = $question_info->trueFalse;
                    if ($trueFalse != null && $trueFalse == $currect_answer) {
                        $question_answer->answer_status = 1;
                        $question_answer->obtain_marks = $question_info->marks;
                    } else {
                        $question_answer->answer_status = 0;
                        $question_answer->obtain_marks = 0;
                    }
                }
                if ($question_info->type == 'F') {
                    $question_answer->user_answer = $suitable_words;
                    $currect_answer = $question_info->suitable_words;
                    if ($suitable_words != null && in_array($question_id, $request->marks)) {
                        $question_answer->answer_status = 1;
                        $question_answer->obtain_marks = $question_info->marks;
                    } else {
                        $question_answer->answer_status = 0;
                        $question_answer->obtain_marks = 0;
                    }
                }
                $question_answer->school_id = Auth::user()->school_id;
                $question_answer->marked_by = Auth::user()->id;
                $question_answer->save();
            }
            $total_obtain_marks = OnlineExamStudentAnswerMarking::where('online_exam_id', $request->online_exam_id)
                ->where('student_id', $request->student_id)->sum('obtain_marks');
            $online_take_exam_mark = SmStudentTakeOnlineExam::where('online_exam_id', $request->online_exam_id)->where('student_id', $request->student_id)->where('academic_id', getAcademicId())->first();
            $online_take_exam_mark->total_marks = $total_obtain_marks;
            $online_take_exam_mark->status = 2;
            $online_take_exam_mark->save();
            $wrong = OnlineExamStudentAnswerMarking::where('user_answer', '=', '')->delete();

            $studentInfo = SmStudent::find($request->student_id);
            $data['class'] = $studentInfo->studentRecord->class->class_name;
            $data['section'] = $studentInfo->studentRecord->section->section_name;
            $data['subject'] = $exam_info->subject->subject_name;
            $data['online_exam'] = $exam_info->title;
            app(OnlineExamNotifier::class)->notifyClassSections(
                'Online_Exam_Result',
                $data,
                (int) $studentInfo->studentRecord->class_id,
                [(int) $studentInfo->studentRecord->section_id]
            );

            Toastr::success('Operation successful', 'Success');
            return redirect('online-exam-marks-register/' . $request->online_exam_id);
        } catch (\Exception $e) {
            Toastr::error('Operation Failed', 'Failed');
            return redirect()->back();
        }
    }

    public function onlineExamReport(Request $request)
    {
        try {
            if (moduleStatusCheck('OnlineExam') == TRUE) {
                $exams = InfixOnlineExam::where('active_status', 1)
                    ->where('academic_id', getAcademicId())
                    ->where('school_id', Auth::user()->school_id)
                    ->get();
            } else {
                $exams = SmOnlineExam::latestFirst()->get();
            }
            $classes = SmClass::get();
            return view('backEnd.reports.online_exam_report', compact('exams', 'classes'));
        } catch (\Exception $e) {
            Toastr::error('Operation Failed', 'Failed');
            return redirect()->back();
        }
    }
    function universityOnlineExamReportSearch($request){
        $this->validate($request, [
            'exam' => 'required',
            'un_semester_label_id' => 'required',
            'un_section_id' => 'required'
        ]);
        try {
            date_default_timezone_set($this->timeZone);
            $present_date_time = date("Y-m-d H:i:s");
            $student_ids = SmStudentReportController::SemesterLabelSectionStudent($request);
            $students = SmStudent::whereIn('id', $student_ids)->where('school_id', Auth::user()->school_id)->get();
            if ($students->count() == 0) {
                Toastr::error('No Result Found', 'Failed');
                return redirect('online-exam-report');
            }
            
            if (moduleStatusCheck('OnlineExam') == TRUE) {
                $online_exam_question = InfixOnlineExam::find($request->exam);
                $online_exam = InfixOnlineExam::where('class_id', $request->class)->where('section_id', $request->section)->where('id', $request->exam)->where('end_date_time', '<', $present_date_time)->where('status', 1)->first();
                $present_students = [];
                foreach ($students as $student) {
                    $take_exam = InfixStudentTakeOnlineExam::where('student_id', $student->id)->where('online_exam_id', $online_exam_question->id)->first();
                    if ($take_exam != "") {
                        $present_students[] = $student->id;
                    }
                }
                $total_marks = 0;
                foreach ($online_exam_question->assignQuestions as $assignQuestion) {
                    $total_marks = $total_marks + $assignQuestion->questionBank->marks;
                }
                $exams = InfixOnlineExam::where('active_status', 1)->where('academic_id', getAcademicId())->where('school_id', Auth::user()->school_id)->get();
            } else {
                $online_exam_question = SmOnlineExam::find($request->exam);
                $online_exam = SmOnlineExam::where('un_semester_label_id', $request->un_semester_label_id)->where('un_section_id', $request->un_section_id)->where('id', $request->exam)
                ->where('end_date_time', '<', $present_date_time)->where('status', 1)->first();
                $present_students = [];
                foreach ($students as $student) {
                    $take_exam = SmStudentTakeOnlineExam::where('student_id', $student->id)->where('online_exam_id', $online_exam_question->id)->first();
                    if ($take_exam != "") {
                        $present_students[] = $student->id;
                    }
                }
                $total_marks = 0;
                foreach ($online_exam_question->assignQuestions as $assignQuestion) {
                    $total_marks = $total_marks + $assignQuestion->questionBank->marks;
                }
                $exams = SmOnlineExam::where('active_status', 1)->where('un_academic_id', getAcademicId())->where('school_id', Auth::user()->school_id)->get();
            }
            $exam_id = $request->exam;
            return view('backEnd.reports.online_exam_report', compact('online_exam_question', 'students', 'present_students', 'total_marks', 'exams','exam_id'));
        } catch (\Exception $e) {
            Toastr::error('Operation Failed', 'Failed');
            return redirect()->back();
        }
    }

    public function addOnlineExamTime(Request $request, $id)
    {
        $request->validate([
            'minutes' => 'required|integer|min:1|max:120',
        ]);

        try {
            $exam = SmOnlineExam::where('id', $id)->where('school_id', Auth::user()->school_id)->first();
            if ($exam && $exam->isExternallyManaged()) {
                Toastr::error($exam->isZoneExam() ? __('exam.zone_exam_managed_by_zone') : __('exam.city_exam_managed_by_city'), 'Failed');
                return redirect()->route('online-exam');
            }
            if (!$exam || !$this->staffCanManageOnlineExam($exam)) {
                Toastr::error(__('exam.exam_not_available'), 'Failed');
                return redirect()->back();
            }

            $result = app(OnlineExamTimeExtensionService::class)->addSchoolTime($exam, (int) $request->minutes);
            if (!empty($result['error'])) {
                Toastr::error($result['error'], 'Failed');
                return redirect()->back();
            }

            Toastr::success(__('exam.online_exam_time_added', ['minutes' => $result['minutes'], 'end' => $result['ends_at']]), 'Success');
            return redirect()->back();
        } catch (\Exception $e) {
            Toastr::error('Operation Failed', 'Failed');
            return redirect()->back();
        }
    }

    private function redirectIfCityManagedExam(?SmOnlineExam $exam)
    {
        if ($exam && $exam->isExternallyManaged()) {
            Toastr::error($exam->isZoneExam() ? __('exam.zone_exam_managed_by_zone') : __('exam.city_exam_managed_by_city'), 'Failed');

            return redirect()->route('online-exam');
        }

        return null;
    }

    private function staffCanManageOnlineExam(SmOnlineExam $exam): bool
    {
        if (!teacherAccess()) {
            return true;
        }

        $teacher = SmStaff::where('user_id', Auth::id())->first();
        if (!$teacher) {
            return false;
        }

        return SmAssignSubject::where('teacher_id', $teacher->id)
            ->where('subject_id', $exam->subject_id)
            ->where('school_id', Auth::user()->school_id)
            ->exists();
    }

    public function onlineExamReportSearch(Request $request)
    {
        if (moduleStatusCheck('University')) {
            return $this->universityOnlineExamReportSearch($request);
        } else {
            $this->validate($request, [
                'exam' => 'required',
                'class' => 'required',
                'section' => 'required'
            ]);
            try {
                date_default_timezone_set("Asia/Dhaka");
                $present_date_time = date("Y-m-d H:i:s");
                $student_ids = SmStudentReportController::classSectionStudent($request);
                $students = SmStudent::whereIn('id', $student_ids)->where('academic_id', getAcademicId())->where('school_id', Auth::user()->school_id)->get();
                if ($students->count() == 0 && $online_exam == "") {
                    Toastr::error('No Result Found', 'Failed');
                    return redirect('online-exam-report');
                }
                if (moduleStatusCheck('OnlineExam') == TRUE) {
                    $online_exam_question = InfixOnlineExam::find($request->exam);
                    $online_exam = InfixOnlineExam::where('class_id', $request->class)->where('section_id', $request->section)->where('id', $request->exam)->where('end_date_time', '<', $present_date_time)->where('status', 1)->first();
                    $present_students = [];
                    foreach ($students as $student) {
                        $take_exam = InfixStudentTakeOnlineExam::where('student_id', $student->id)->where('online_exam_id', $online_exam_question->id)->first();
                        if ($take_exam != "") {
                            $present_students[] = $student->id;
                        }
                    }
                    $total_marks = 0;
                    foreach ($online_exam_question->assignQuestions as $assignQuestion) {
                        $total_marks = $total_marks + $assignQuestion->questionBank->marks;
                    }
                    $exams = InfixOnlineExam::where('active_status', 1)->where('academic_id', getAcademicId())->where('school_id', Auth::user()->school_id)->get();
                } else {
                    $online_exam_question = SmOnlineExam::with(['assignQuestions.questionBank'])->find($request->exam);
                    $online_exam = SmOnlineExam::where('class_id', $request->class)->forSections([(int) $request->section])->where('id', $request->exam)->where('end_date_time', '<', $present_date_time)->where('status', 1)->first();
                    $present_students = SmStudentTakeOnlineExam::where('online_exam_id', $online_exam_question->id)
                        ->whereIn('student_id', $students->pluck('id')->all() ?: [0])
                        ->pluck('student_id')
                        ->all();
                    $total_marks = $online_exam_question->assignQuestions->sum(function ($assignQuestion) {
                        return optional($assignQuestion->questionBank)->marks ?? 0;
                    });
                    $exams = SmOnlineExam::where('active_status', 1)->where('academic_id', getAcademicId())->where('school_id', Auth::user()->school_id)->latestFirst()->get();
                }
                if (teacherAccess()) {
                    $teacher_info = SmStaff::where('user_id', Auth::user()->id)->first();
                    $classes = $teacher_info->classes;
                } else {
                    $classes = SmClass::get();
                }
                $class_id = $request->class;
                $section_id = $request->section;
                $exam_id = $request->exam;
                $clas = SmClass::find($request->class);
                $sec = SmSection::find($request->section);
                return view('backEnd.reports.online_exam_report', compact('online_exam_question', 'students', 'present_students', 'total_marks', 'exams', 'classes', 'class_id', 'exam_id', 'section_id', 'clas', 'sec'));
            } catch (\Exception $e) {
                Toastr::error('Operation Failed', 'Failed');
                return redirect()->back();
            }
        }
        

   
    }

    public function onlineExamDatatable()
    {
        try {
            if (teacherAccess()) {
                $teacher_info = SmStaff::where('user_id', Auth::user()->id)->first();
                $online_exams = SmOnlineExam::query();
                $online_exams->where('status', '!=', 2)
                    ->join('sm_assign_subjects', 'sm_assign_subjects.subject_id', '=', 'sm_online_exams.subject_id')
                    ->where('sm_assign_subjects.teacher_id', $teacher_info->id)
                    ->where('sm_online_exams.academic_id', getAcademicId())
                    ->where('sm_online_exams.school_id', Auth::user()->school_id)
                    ->select('sm_online_exams.*')
                    ->distinct('id')
                    ->with(['class', 'section', 'subject', 'examSections'])
                    ->withCount('questionAssignments')
                    ->latestFirst();
            } else {
                $online_exams = SmOnlineExam::query();
                $online_exams->with('class', 'section', 'subject', 'examSections')
                    ->withCount('questionAssignments')
                    ->where('status', '!=', 2)
                    ->latestFirst();
            }
            $actionPermissions = [
                'manage_question' => userPermission('manage_online_exam_question'),
                'marks_register' => userPermission('online_exam_marks_register'),
                'edit' => userPermission('online-exam-edit'),
                'delete' => userPermission(241),
                'view_question' => userPermission('online-exam-question-view'),
                'result' => userPermission('online_exam_result'),
                'add_time' => userPermission('online-exam-add-time'),
            ];

            return Datatables::of($online_exams)
                ->addIndexColumn()
                ->addColumn('id', function ($row) {
                    return $row->id;
                })
                ->editColumn('title', function ($row) {
                    $title = e($row->title);
                    if ($row->isZoneExam()) {
                        $title .= '<br><small>' . e(__('exam.exam_scope_zone')) . '</small>';
                    } elseif ($row->isCityExam()) {
                        $title .= '<br><small>' . e(__('exam.exam_scope_city')) . '</small>';
                    }

                    return $title;
                })
                ->addColumn('class_section', function ($row) {
                    if (moduleStatusCheck('University')) {
                        $btn = ($row->unSemesterLabel != '' && $row->section != '') ? $row->unSemesterLabel->name . '(' . $row->section->section_name . ')' : '';
                    } else {
                        $btn = ($row->class != '') ? $row->class->class_name . '(' . $row->sectionNames() . ')' : '';
                    }
                    
                    
                    return $btn;
                })
                ->addColumn('subject_name', function ($row) {
                    $btn = ($row->subject != '') ? $row->subject->subject_name : '';
                    return $btn;
                })
                ->addColumn('exam_time', function ($row) {
                    $btn = (($row->date != '') ? dateConvert($row->date) : '') . '<br>' . __('exam.time') . ':' . date('h:i A', strtotime($row->start_time)) . '-' . (($row->end_date_time != 'NULL') ? date('h:i A', strtotime($row->end_date_time)) : 'Unlimited');
                    return $btn;
                })
                ->addColumn('duration', function ($row) {
                    $totalDuration = $row->end_time != 'NULL' ? Carbon::parse($row->end_time)->diffinminutes(Carbon::parse($row->start_time)) : 0;
                    $btn = ($row->end_time != 'NULL') ? gmdate($totalDuration) : 'Unlimited' . 'Min';
                    return $btn;
                })
                ->addColumn('status_button', function ($row) {
                    if ($row->status == 0) {
                        $btn = '<button class="primary-btn small bg-warning text-white border-0">' . __('common.pending') . '</button>';
                    } else {
                        $btn = '<button class="primary-btn small bg-success text-white border-0">' . __('exam.published') . '</button>';
                    }
                    return $btn;
                })
                ->addColumn('action', function ($row) use ($actionPermissions) {
                    $view = view('backEnd.examination.online_exam_action', compact('row', 'actionPermissions'));
                    return (string)$view;
                })
                ->rawColumns(['title', 'status_button', 'exam_time', 'action', 'date'])
                ->make(true);
        } catch (\Exception $e) {
            Toastr::error('Operation Failed', 'Failed');
            return redirect()->back();
        }
    }

    public function unlockOnlineExamAttempt(Request $request)
    {
        return $this->reviewLockedOnlineExamAttempt($request, 'unlock');
    }

    public function submitLockedOnlineExamAttempt(Request $request)
    {
        return $this->reviewLockedOnlineExamAttempt($request, 'submit');
    }

    private function reviewLockedOnlineExamAttempt(Request $request, string $action)
    {
        $request->validate([
            'online_exam_id' => 'required|integer',
            'student_id' => 'required|integer',
        ]);

        try {
            $exam = SmOnlineExam::where('id', $request->online_exam_id)
                ->where('school_id', Auth::user()->school_id)
                ->first();
            $attempt = SmStudentTakeOnlineExam::where('online_exam_id', $request->online_exam_id)
                ->where('student_id', $request->student_id)
                ->where('school_id', Auth::user()->school_id)
                ->orderByDesc('id')
                ->first();

            if (!$exam || !$attempt || $attempt->security_status !== 'locked' || $exam->securityViolationAction() !== SmOnlineExam::SECURITY_ACTION_LOCK) {
                Toastr::error(__('exam.exam_attempt_not_locked'), 'Failed');
                return redirect()->back();
            }

            $service = app(OnlineExamAttemptService::class);
            if ($action === 'unlock') {
                if (!$service->unlockAttempt($exam, $attempt)) {
                    Toastr::error(__('exam.exam_attempt_unlock_failed'), 'Failed');
                    return redirect()->back();
                }
                Toastr::success(__('exam.exam_attempt_unlocked'), 'Success');
            } else {
                $service->submitFromSavedAnswers($exam, $attempt);
                Toastr::success(__('exam.exam_attempt_submitted'), 'Success');
            }

            return redirect()->route('online_exam_marking', [$exam->id, $attempt->student_id]);
        } catch (\Exception $e) {
            Toastr::error('Operation Failed', 'Failed');
            return redirect()->back();
        }
    }

    private function examStudentRecords(SmOnlineExam $exam)
    {
        $records = StudentRecord::query()
            ->with(['studentDetail', 'class', 'section'])
            ->where('school_id', Auth::user()->school_id)
            ->where('active_status', 1)
            ->where('is_promote', 0)
            ->whereHas('studentDetail', function ($query) {
                $query->where('school_id', Auth::user()->school_id)
                    ->where('active_status', 1);
            });

        if (moduleStatusCheck('University')) {
            $records->where('un_semester_label_id', $exam->un_semester_label_id)
                ->where('un_section_id', $exam->un_section_id)
                ->where('un_academic_id', $exam->un_academic_id ?: getAcademicId());
        } else {
            $records->where('academic_id', $exam->academic_id ?: getAcademicId())
                ->where('class_id', $exam->class_id)
                ->whereIn('section_id', $exam->sectionIds() ?: [0]);
        }

        return $records->get()
            ->unique('student_id')
            ->sort(function ($left, $right) {
                $class = strnatcasecmp(
                    (string) optional($left->class)->class_name,
                    (string) optional($right->class)->class_name
                );
                if ($class !== 0) {
                    return $class;
                }

                $section = strnatcasecmp(
                    (string) optional($left->section)->section_name,
                    (string) optional($right->section)->section_name
                );
                if ($section !== 0) {
                    return $section;
                }

                return strnatcasecmp(
                    (string) optional($left->studentDetail)->full_name,
                    (string) optional($right->studentDetail)->full_name
                );
            })
            ->values();
    }
}
