<?php

namespace App\Http\Controllers\Student;

use App\SmStudent;
use App\YearCheck;
use App\SmOnlineExam;
use App\ApiBaseMethod;
use App\SmNotification;
use App\SmQuestionBank;
use App\SmAssignSubject;
use App\SmGeneralSettings;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use App\Models\StudentRecord;
use App\SmQuestionBankMuOption;
use App\SmStudentTakeOnlineExam;
use Illuminate\Support\Facades\DB;
use App\SmOnlineExamQuestionAssign;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Controller;
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Support\Facades\Auth;
use App\SmStudentTakeOnlnExQuesOption;
use App\OnlineExamStudentAnswerMarking;
use App\SmStudentTakeOnlineExamQuestion;
use App\Services\OnlineExamAttemptService;
use Modules\University\Entities\UnAssignSubject;

class SmOnlineExamController extends Controller
{

    public function __construct()
    {
        $this->middleware('PM');
        // User::checkAuth();
    }

    public function studentOnlineExam()
    {
        try {
            $time_zone_setup = SmGeneralSettings::join('sm_time_zones', 'sm_time_zones.id', '=', 'sm_general_settings.time_zone_id')
                ->where('school_id', Auth::user()->school_id)->first();
            date_default_timezone_set($time_zone_setup->time_zone);
            $student = Auth::user()->student;
            $records = studentRecords(null, $student->id)->get();
            return view('backEnd.studentPanel.online_exam', compact('student', 'records'));
        } catch (\Exception $e) {
            Log::info($e->getMessage());
            Toastr::error('Operation Failed', 'Failed');
            return redirect()->back();
        }
    }
    public function student_online_exam(Request $request)
    {
        try {
            $online_exam_info=SmOnlineExam::find($request->online_exam_id);
            // dd($online_exam_info);
            if (moduleStatusCheck('University')) {
                $teacher_info=UnAssignSubject::where('un_semester_label_id',$online_exam_info->un_semester_label_id)
                ->where('un_subject_id',$online_exam_info->un_subject_id)
                ->first();
            } else {
                $teacher_info=SmAssignSubject::where('class_id',$online_exam_info->class_id)
                ->whereIn('section_id',$online_exam_info->sectionIds() ?: [0])
                ->where('subject_id',$online_exam_info->subject_id)
                ->first();
            }
            $obtain_marks=DB::table('online_exam_student_answer_markings')
                ->where('online_exam_id',$request->online_exam_id)
                ->where('student_id', Auth::user()->student->id)
                ->sum('obtain_marks');
            $question_types_array=[];
            if ($online_exam_info->auto_mark==1) {
                $question_types=DB::table('sm_online_exam_question_assigns')->where('online_exam_id',$request->online_exam_id)
                ->leftjoin('sm_question_banks','sm_question_banks.id','=','sm_online_exam_question_assigns.question_bank_id')
                ->get();
                foreach ($question_types as $key => $question) {
                    $question_types_array[]=$question->type;
                }

                if (!in_array('F',$question_types_array)) {
                   $online_take_exam_mark = SmStudentTakeOnlineExam::where('online_exam_id', $request->online_exam_id)
                        ->where('student_id', Auth::user()->student->id)->first();
         
                    $online_take_exam_mark->total_marks=$obtain_marks;
                    $online_take_exam_mark->status=2;
                    $online_take_exam_mark->save();
                }
            }
           
            $online_take_exam_mark = SmStudentTakeOnlineExam::where('online_exam_id', $request->online_exam_id)
            ->where('student_id', Auth::user()->student->id)->first();
            if (!$online_take_exam_mark) {
                $online_take_exam_mark = new SmStudentTakeOnlineExam();
                $online_take_exam_mark->online_exam_id=$request->online_exam_id;
                $online_take_exam_mark->student_id=Auth::user()->student->id;
            }
            
            $online_take_exam_mark->student_done=1;
            if (moduleStatusCheck('University')) {
                $online_take_exam_mark->un_academic_id=getAcademicId();
            } else {
                $online_take_exam_mark->academic_id=getAcademicId();
            }
            
            $online_take_exam_mark->save();
            
            $notification = new SmNotification;
            $notification->user_id = $teacher_info->teacher->user_id;
            $notification->role_id = $teacher_info->teacher->role_id;
            $notification->date = date('Y-m-d');
            $notification->message = Auth::user()->student->full_name .' Submit answer for '.$online_exam_info->title;
            $notification->school_id = Auth::user()->school_id;
            $notification->academic_id = getAcademicId();
            $notification->save();

            Toastr::success('Online Exam Taken Successfully', 'Success');
            return redirect('student-online-exam');
        } catch (\Exception $e) {
            Log::info($e->getMessage());
            Toastr::error('Operation Failed', 'Failed');
            return redirect()->back();
        }
    }

    public function takeOnlineExam($id)
    {
        try {

            $online_exam = SmOnlineExam::with(['class', 'section', 'subject', 'examSections', 'assignQuestions.questionBank'])->find($id);
            if (!$online_exam) {
                Toastr::error('Exam not found', 'Failed');
                return redirect()->route('student_online_exam');
            }

            // Require a verified exam code for published exams that have one.
            if (!empty($online_exam->exam_code) && !session('online_exam_code_ok_' . $online_exam->id)) {
                Toastr::error(__('exam.exam_code_required'), 'Failed');
                return redirect()->route('student_online_exam');
            }

            $student = Auth::user()->student;
            if (!$student) {
                Toastr::error(__('exam.exam_not_available'), 'Failed');
                return redirect()->route('student_online_exam');
            }

            $attemptService = app(OnlineExamAttemptService::class);
            $existingAttempt = $attemptService->findAttempt((int) $online_exam->id, (int) $student->id);
            if ($attemptService->submitIfExpired($online_exam, $existingAttempt)) {
                Toastr::warning(__('exam.exam_time_finished'), 'Failed');
                $existingAttempt->refresh();
                return redirect()->to($attemptService->closeRedirect($online_exam, $existingAttempt));
            }

            $blockReason = $attemptService->entryBlockReason($online_exam, $student);
            if ($blockReason) {
                Toastr::warning($blockReason, 'Failed');
                $existingAttempt = $attemptService->findAttempt((int) $online_exam->id, (int) $student->id);
                if ($existingAttempt && !$attemptService->attemptIsOpen($existingAttempt)) {
                    return redirect()->to($attemptService->closeRedirect($online_exam, $existingAttempt));
                }
                return redirect()->route('student_online_exam');
            }

            $exam_attempt = $attemptService->startOrResume($online_exam, $student);
            if (!$attemptService->attemptIsOpen($exam_attempt)) {
                Toastr::warning(__('exam.exam_closed_for_violations'), 'Failed');
                return redirect()->to($attemptService->closeRedirect($online_exam, $exam_attempt));
            }

            $assigned_questions = SmOnlineExamQuestionAssign::with('questionBank.questionMu')
            ->where('online_exam_id', $online_exam->id)
            ->where('academic_id', getAcademicId())->where('school_id', Auth::user()->school_id)
            ->orderByDesc('id')
            ->get()
            ->unique('question_bank_id')
            ->values();
            $assigned_questions = $attemptService->orderAssignedQuestions($online_exam, $exam_attempt, $assigned_questions);
            $exam_ends_at = $attemptService->examEndsAt($online_exam)->format('Y-m-d H:i:s');
            return view('backEnd.studentPanel.take_online_exam', compact('online_exam', 'assigned_questions', 'exam_attempt', 'exam_ends_at'));

        } catch (\Exception $e) {
            Toastr::error('Operation Failed', 'Failed');
            return redirect()->back();
        }
    }

    public function verifyOnlineExamCode(Request $request)
    {
        $request->validate([
            'online_exam_id' => 'required|integer',
            'exam_code' => 'required|string|min:4|max:12',
        ]);

        try {
            $exam = SmOnlineExam::where('id', $request->online_exam_id)
                ->where('school_id', Auth::user()->school_id)
                ->where('status', 1)
                ->first();

            if (!$exam) {
                return response()->json([
                    'success' => false,
                    'message' => __('exam.exam_not_available'),
                ], 404);
            }

            $takeRoute = moduleStatusCheck('OnlineExam') ? 'om-take_online_exam' : 'take_online_exam';
            $redirect = route($takeRoute, [$exam->id]);

            if (empty($exam->exam_code)) {
                session(['online_exam_code_ok_' . $exam->id => true]);
                return response()->json([
                    'success' => true,
                    'redirect' => $redirect,
                ]);
            }

            if (!$exam->codeMatches($request->exam_code)) {
                return response()->json([
                    'success' => false,
                    'message' => __('exam.invalid_exam_code'),
                ], 422);
            }

            session(['online_exam_code_ok_' . $exam->id => true]);

            return response()->json([
                'success' => true,
                'message' => __('exam.exam_code_verified'),
                'redirect' => $redirect,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Operation Failed',
            ], 500);
        }
    }
    public function autoMarking($online_exam_id, $student_id, $question_id, $user_choose,$ajax_post)
    {

        
        $exam_info = SmOnlineExam::find($online_exam_id);
        $question_info = SmQuestionBank::find($question_id);

        if ($question_info->type != 'MI') {
            $question_answer = OnlineExamStudentAnswerMarking::where('online_exam_id', $online_exam_id)->where('student_id', $student_id)->where('question_id', $question_id)->first();
       
        } else {
            if ($question_info->answer_type=='radio') {
                $question_answer = OnlineExamStudentAnswerMarking::where('online_exam_id', $online_exam_id)->where('student_id', $student_id)->where('question_id', $question_id)->first();
       
            } else {
                $question_answer = OnlineExamStudentAnswerMarking::where('online_exam_id', $online_exam_id)
                ->where('student_id', $student_id)
                ->where('question_id', $question_id)
                ->where('user_answer', $user_choose)
                ->first();
           
            }
        }
        
        if ($question_answer == null) {
            $question_answer = new OnlineExamStudentAnswerMarking();
        }
        $question_answer->online_exam_id = $online_exam_id;
        $question_answer->student_id = $student_id;
        $question_answer->question_id = $question_id;
        $question_answer->user_answer = $user_choose;
        // if ($question_info->type == 'M') {
        //     $currect_answer = $question_info->questionMu->where('status', 1)->first();
        //     if ($currect_answer && $user_choose == $currect_answer->id) {
        //         $question_answer->answer_status = 1;
        //         $question_answer->obtain_marks = $question_info->marks;
        //     } else {
        //         $question_answer->answer_status = 0;
        //         $question_answer->obtain_marks = 0;
        //     }
        //     // return $currect_answer;
        // }

        if ($question_info->type == 'M') {
            $correct_answers = $question_info->questionMu->filter(function($option) {
                return $option->status == 1;
            })->pluck('id')->map('intval')->toArray();
        
            $user_answers = is_array($user_choose) ? array_map('intval', $user_choose) : [intval($user_choose)];
        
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
            if ($question_info->answer_type=='radio') {
                // return $question_info;
                $currect_answer = $question_info->questionMu->where('status', 1)->first();
                if ($currect_answer && $user_choose == $currect_answer->id) {
                    $question_answer->answer_status = 1;
                    $question_answer->obtain_marks = $question_info->marks;
                } else {
                    $question_answer->answer_status = 0;
                    $question_answer->obtain_marks = 0;
                }
            } else {
                $question_answer->save();
                if ($ajax_post->submit_value==null) {
                    $user_post = OnlineExamStudentAnswerMarking::where('online_exam_id', $online_exam_id)
                    ->where('student_id', $student_id)
                    ->where('question_id', $question_id)
                    ->where('user_answer', $ajax_post->option)
                    ->first();
                    DB::table('online_exam_student_answer_markings')->delete($user_post->id);
                }
                $wrong=OnlineExamStudentAnswerMarking::where('user_answer','=','')->delete();
                $user_answers = OnlineExamStudentAnswerMarking::where('online_exam_id', $online_exam_id)
                    ->where('student_id', $student_id)
                    ->where('question_id', $question_id)
                    ->get();
                $student_given_answer=[];
                foreach ($user_answers as $key => $value) {
                    $student_given_answer[]=(int)$value->user_answer;
                }
                // return $student_given_answer;
                $currect_answers =SmQuestionBankMuOption::where('question_bank_id',$question_info->id)->where('status', 1)
                ->get();
                $question_currect_answer=[];
                foreach ($currect_answers as $key => $value) {
                    $question_currect_answer[]=$value->id;
                }
                
                sort($student_given_answer);
                sort($question_currect_answer);

                $answer_marking = OnlineExamStudentAnswerMarking::where('online_exam_id', $online_exam_id)->where('student_id', $student_id)->where('question_id', $question_id)->first();
       
                if ($student_given_answer===$question_currect_answer) {
                    $answer_marking->answer_status = 1;
                    $answer_marking->obtain_marks = $question_info->marks;
                } else {
                    
                    $answer_marking->answer_status = 0;
                    $answer_marking->obtain_marks = 0;

                    
                    $wrong = OnlineExamStudentAnswerMarking::where('online_exam_id', $online_exam_id)
                    ->where('student_id', $student_id)
                    ->where('question_id', $question_id)
                    ->update(array('obtain_marks' => 0,'answer_status' => 0));
                }
                $answer_marking->save();
                
            }
            
            
            // return $currect_answer;
        }
        if ($question_info->type == 'T') {
            $currect_answer = $question_info->trueFalse;
            if ($user_choose == $currect_answer) {
                $question_answer->answer_status = 1;
                $question_answer->obtain_marks = $question_info->marks;
            } else {
                $question_answer->answer_status = 0;
                $question_answer->obtain_marks = 0;
            }
        }

        $question_answer->save();
    }
    public function questionAnswer($online_exam_id, $student_id, $question_id, $user_choose,$ajax_post)
    {

        $exam_info = SmOnlineExam::find($online_exam_id);
        $question_info = SmQuestionBank::find($question_id);

        if ($question_info->type == 'MI') {
            if ($question_info->answer_typr!='radio') {

                if ($ajax_post->submit_value==null) {
                    $user_post = OnlineExamStudentAnswerMarking::where('online_exam_id', $online_exam_id)
                    ->where('student_id', $student_id)
                    ->where('question_id', $question_id)
                    ->where('user_answer', $ajax_post->option)
                    ->first();
                    DB::table('online_exam_student_answer_markings')->delete($user_post->id);
                }
                $wrong=OnlineExamStudentAnswerMarking::where('user_answer','=','')->delete();
            }
                $question_answer = OnlineExamStudentAnswerMarking::where('online_exam_id', $online_exam_id)
                ->where('student_id', $student_id)
                ->where('question_id', $question_id)
                ->where('user_answer', $user_choose)
                ->first();
                if ($question_answer == null) {
                    $question_answer = new OnlineExamStudentAnswerMarking();
                }
        } else {
            $question_answer = OnlineExamStudentAnswerMarking::where('online_exam_id', $online_exam_id)->where('student_id', $student_id)->where('question_id', $question_id)->first();
            if ($question_answer == null) {
                $question_answer = new OnlineExamStudentAnswerMarking();
            }
        }
        
      
        $question_answer->online_exam_id = $online_exam_id;
        $question_answer->student_id = $student_id;
        $question_answer->question_id = $question_id;
        $question_answer->user_answer = $user_choose;
        $question_answer->save();
        return $question_answer;
    }

    function universityStudentOnlineExamSubmit($request){
        $student = Auth::user()->student;
        $attemptService = app(OnlineExamAttemptService::class);
        $exam_status = $attemptService->findAttempt((int) $request->online_exam_id, (int) $student->id);
        if (!empty($exam_status) &&  $exam_status->student_done == 1) {
            Toastr::warning('You are already participated this exam', 'Failed');
            return redirect()->back();
        }
        $online_exam = SmOnlineExam::findOrFail($request->online_exam_id);
        if ($attemptService->submitIfExpired($online_exam, $exam_status)) {
            $exam_status->refresh();
            Toastr::warning(__('exam.exam_time_finished'), 'Failed');
            return redirect()->to($attemptService->closeRedirect($online_exam, $exam_status));
        }
        $blockReason = $attemptService->answerBlockReason($online_exam, $student, $exam_status);
        if ($blockReason) {
            Toastr::warning($blockReason, 'Failed');
            return redirect()->back();
        }
        DB::beginTransaction();

        try {
            $online_exam = SmOnlineExam::findOrFail($request->online_exam_id);
            
            $record_id = $student->studentRecord->id;
            $take_online_exam = $exam_status ?: new SmStudentTakeOnlineExam();
            $take_online_exam->online_exam_id = $request->online_exam_id;
            $take_online_exam->student_id = $student->id;
            $take_online_exam->record_id = $record_id ?? null;
            $take_online_exam->status = 1;
            $take_online_exam->student_done = 1;
            $take_online_exam->school_id = Auth::user()->school_id;
            $take_online_exam->un_academic_id =  getAcademicId();
            $attemptService->markSubmitted($take_online_exam);
            $take_online_exam->toArray();
            $question_types = [];
            foreach ($request->question_ids as $key => $question_id) {
                $question_bank = SmQuestionBank::find($question_id);
                $trueFalse = 'trueOrFalse_' . $question_id;
                $trueFalse = $request->$trueFalse;

                $suitable_words = 'answer_word_' . $question_id;
                $suitable_words = $request->$suitable_words;

                $exam_question = new SmStudentTakeOnlineExamQuestion();
                $exam_question->take_online_exam_id = $take_online_exam->id;
                $exam_question->question_bank_id = $question_id;
                $exam_question->trueFalse = $trueFalse;
                $exam_question->suitable_words = $suitable_words;
                $exam_question->school_id = Auth::user()->school_id;
                $exam_question->un_academic_id =  getAcademicId();
                $exam_question->save();
                $exam_question->toArray();

                $question_types[$key] = $question_bank->type;

                $online_exam_info = SmOnlineExam::find($request->online_exam_id);

                if ($question_bank->type == "T") {
                    if ($online_exam_info->auto_mark == 1) {
                        $this->autoMarking($request->online_exam_id, $student->id, $question_id, $request['trueOrFalse_' . $question_id],$request);
                    } else {
                        $this->questionAnswer($request->online_exam_id, $student->id, $question_id, $request['trueOrFalse_' . $question_id],$request);
                    }
                } else if ($question_bank->type == "M") {
                    $question_options = SmQuestionBankMuOption::where('question_bank_id', $question_bank->id)
                        ->where('un_academic_id', getAcademicId())
                        ->where('school_id', Auth::user()->school_id)
                        ->get();

                    $i = 0;
                    $total_marks = 0;
                    foreach ($question_options as $question_option) {
                        $options = 'options_' . $question_id . '_' . $i++;
                        $exam_question_option = new SmStudentTakeOnlnExQuesOption();
                        $exam_question_option->take_online_exam_question_id = $exam_question->id;
                        $exam_question_option->title = $question_option->title;
                        $exam_question_option->school_id = Auth::user()->school_id;
                        $exam_question_option->un_academic_id =  getAcademicId();
                        if (isset($request->$options)) {
                            $exam_question_option->status = $request->$options;
                        } else {
                            $exam_question_option->status = 0;
                        }
                        $exam_question_option->save();
                    }
                    if ($online_exam_info->auto_mark == 1) {
                         $this->autoMarking($request->online_exam_id, $student->id, $question_id, $request['options_' . $question_id],$request);
                    } else {
                        $this->questionAnswer($request->online_exam_id, $student->id, $question_id, $request['options_' . $question_id],$request);
                    }
                } else {
                    $this->questionAnswer($request->online_exam_id, $student->id, $question_id, $request['answer_word_' . $question_id],$request);
                }
            }
            if (!in_array("F", $question_types) && $online_exam_info->auto_mark == 1) {
                $online_take_exam_mark = SmStudentTakeOnlineExam::where('online_exam_id', $request->online_exam_id)
                    ->where('student_id', $student->id)->where('un_academic_id', getAcademicId())->first();
                // return Auth::user()->id;
                if ($online_take_exam_mark) {
                    $total_marks = 0;
                    if (isset($request->marks)) {
                        foreach ($request->marks as $mark) {
                            $question_marks = SmQuestionBank::select('marks')->where('id', $mark)->where('un_academic_id', getAcademicId())->first();
                            $total_marks = $total_marks + $question_marks->marks;
                        }
                    }
                    $online_take_exam_mark->total_marks = $total_marks;
                    $online_take_exam_mark->status = 2;
                    $online_take_exam_mark->save();
                }
            }
            DB::commit();
            Toastr::success('Operation successful', 'Success');
            $take_online_exam->refresh();
            return redirect()->to($attemptService->closeRedirect($online_exam, $take_online_exam));
        } catch (\Exception $e) {
            DB::rollBack();
        }
        Toastr::error('Operation Failed', 'Failed');
        return redirect()->back();
    }
    public function studentOnlineExamSubmit(Request $request)
    {
        if (moduleStatusCheck('University')) {
           return  $this->universityStudentOnlineExamSubmit($request);
        } else {
            $student = Auth::user()->student;
            $attemptService = app(OnlineExamAttemptService::class);
            $exam_status = $attemptService->findAttempt((int) $request->online_exam_id, (int) $student->id);
            if (@$exam_status->student_done == 1) {
                Toastr::warning('You are already participated this exam', 'Failed');
                return redirect()->back();
            }
            $online_exam = SmOnlineExam::findOrFail($request->online_exam_id);
            if ($attemptService->submitIfExpired($online_exam, $exam_status)) {
                $exam_status->refresh();
                Toastr::warning(__('exam.exam_time_finished'), 'Failed');
                return redirect()->to($attemptService->closeRedirect($online_exam, $exam_status));
            }
            $blockReason = $attemptService->answerBlockReason($online_exam, $student, $exam_status);
            if ($blockReason) {
                Toastr::warning($blockReason, 'Failed');
                if ($exam_status && !$attemptService->attemptIsOpen($exam_status)) {
                    return redirect()->to($attemptService->closeRedirect($online_exam, $exam_status));
                }
                return redirect()->back();
            }
            DB::beginTransaction();
    
            try {
                $online_exam = SmOnlineExam::findOrFail($request->online_exam_id);
                $record_id = studentRecords(null, $student->id)
                    ->where('class_id', $online_exam->class_id)
                    ->whereIn('section_id', $online_exam->sectionIds() ?: [0])
                    ->value('id');
                $take_online_exam = $exam_status ?: new SmStudentTakeOnlineExam();
                $take_online_exam->online_exam_id = $request->online_exam_id;
                $take_online_exam->student_id = $student->id;
                $take_online_exam->record_id = $record_id ?? null;
                $take_online_exam->status = 1;
                $take_online_exam->school_id = Auth::user()->school_id;
                $take_online_exam->academic_id =  getAcademicId();
                $take_online_exam->student_done = 1;
                $attemptService->markSubmitted($take_online_exam);
                $take_online_exam->toArray();
    
                $question_types = [];
                foreach ($request->question_ids as $key => $question_id) {
                    $question_bank = SmQuestionBank::find($question_id);
                    $trueFalse = 'trueOrFalse_' . $question_id;
                    $trueFalse = $request->$trueFalse;
    
                    $suitable_words = 'answer_word_' . $question_id;
                    $suitable_words = $request->$suitable_words;
    
                    $exam_question = new SmStudentTakeOnlineExamQuestion();
                    $exam_question->take_online_exam_id = $take_online_exam->id;
                    $exam_question->question_bank_id = $question_id;
                    $exam_question->trueFalse = $trueFalse;
                    $exam_question->suitable_words = $suitable_words;
                    $exam_question->school_id = Auth::user()->school_id;
                    $exam_question->academic_id =  getAcademicId();
                    $exam_question->save();
                    $exam_question->toArray();
    
                    $question_types[$key] = $question_bank->type;
    
                    $online_exam_info = SmOnlineExam::find($request->online_exam_id);
    
                    if ($question_bank->type == "T") {
                        if ($online_exam_info->auto_mark == 1) {
                            $this->autoMarking($request->online_exam_id, $student->id, $question_id, $request['trueOrFalse_' . $question_id],$request);
                        } else {
                            $this->questionAnswer($request->online_exam_id, $student->id, $question_id, $request['trueOrFalse_' . $question_id],$request);
                        }
                    } else if ($question_bank->type == "M") {
                        $question_options = SmQuestionBankMuOption::where('question_bank_id', $question_bank->id)
                            ->where('academic_id', getAcademicId())
                            ->where('school_id', Auth::user()->school_id)
                            ->get();
    
                        $i = 0;
                        $total_marks = 0;
                        foreach ($question_options as $question_option) {
                            $options = 'options_' . $question_id . '_' . $i++;
                            $exam_question_option = new SmStudentTakeOnlnExQuesOption();
                            $exam_question_option->take_online_exam_question_id = $exam_question->id;
                            $exam_question_option->title = $question_option->title;
                            $exam_question_option->school_id = Auth::user()->school_id;
                            $exam_question_option->academic_id =  getAcademicId();
                            if (isset($request->$options)) {
                                $exam_question_option->status = $request->$options;
                            } else {
                                $exam_question_option->status = 0;
                            }
                            $exam_question_option->save();
                        }
                        if ($online_exam_info->auto_mark == 1) {
                             $this->autoMarking($request->online_exam_id, $student->id, $question_id, $request['options_' . $question_id],$request);
                        } else {
                            $this->questionAnswer($request->online_exam_id, $student->id, $question_id, $request['options_' . $question_id],$request);
                        }
                    } else {
                        $this->questionAnswer($request->online_exam_id, $student->id, $question_id, $request['answer_word_' . $question_id],$request);
                    }
                }
                if (!in_array("F", $question_types) && $online_exam_info->auto_mark == 1) {
                    $online_take_exam_mark = SmStudentTakeOnlineExam::where('online_exam_id', $request->online_exam_id)
                        ->where('student_id', $student->id)->where('academic_id', getAcademicId())->first();
                    // return Auth::user()->id;
                    if ($online_take_exam_mark) {
                        // $total_marks = 0;
                        // if (isset($request->marks)) {
                        //     foreach ($request->marks as $mark) {
                        //         $question_marks = SmQuestionBank::select('marks')->where('id', $mark)->where('academic_id', getAcademicId())->first();
                        //         $total_marks = $total_marks + $question_marks->marks;
                        //     }
                        // }

                        $obtain_marks = OnlineExamStudentAnswerMarking::where('online_exam_id', $request->online_exam_id)->where('student_id', $student->id)->get();
                        $total_marks = 0.00;
                        foreach ($obtain_marks as $key => $mark) {
                            $total_marks += $mark->obtain_marks;
                        }

                        $online_take_exam_mark->total_marks = $total_marks;
                        $online_take_exam_mark->status = 2;
                        $online_take_exam_mark->save();
                    }
                }
                DB::commit();
                Toastr::success('Operation successful', 'Success');
                $take_online_exam->refresh();
                if ((int) $online_exam->auto_mark === 1 && (int) $take_online_exam->status !== 2) {
                    $attemptService->submitFromSavedAnswers($online_exam, $take_online_exam);
                    $take_online_exam->refresh();
                }
                return redirect()->to($attemptService->closeRedirect($online_exam, $take_online_exam));
            } catch (\Exception $e) {
                DB::rollBack();
            }
            Toastr::error('Operation Failed', 'Failed');
            return redirect()->back();
        }
        
    }
    public function AjaxStudentOnlineExamSubmit(Request $request)
    {
        $time_zone_setup = SmGeneralSettings::join('sm_time_zones', 'sm_time_zones.id', '=', 'sm_general_settings.time_zone_id')
                ->where('school_id', Auth::user()->school_id)->first();
            date_default_timezone_set($time_zone_setup->time_zone);

        $online_exam = SmOnlineExam::find($request->online_exam_id);
        $question_info = SmQuestionBank::find($request->question_id);
        $student = Auth::user()->student;
        $attemptService = app(OnlineExamAttemptService::class);
        $take_exam = $student ? $attemptService->findAttempt((int) $request->online_exam_id, (int) $student->id) : null;
        if ($online_exam && $student && $attemptService->submitIfExpired($online_exam, $take_exam)) {
            $take_exam->refresh();
            $msg['message'] = __('exam.exam_time_finished');
            $msg['title'] = 'Warning';
            $msg['type'] = 'warning';
            $msg['redirect'] = $attemptService->closeRedirect($online_exam, $take_exam);
            return response()->json($msg);
        }

        $blockReason = (!$online_exam || !$student)
            ? __('exam.exam_not_available')
            : $attemptService->answerBlockReason($online_exam, $student, $take_exam);

        if ($blockReason) {
            $msg['message'] = $blockReason;
            $msg['title'] = "Warning";
            $msg['type'] = "warning";
            if ($take_exam && !$attemptService->attemptIsOpen($take_exam)) {
                $msg['redirect'] = $attemptService->closeRedirect($online_exam, $take_exam);
            }
        } else {
            $student = Auth::user()->student;

            $record_id = studentRecords(null, $student->id)
                ->where('class_id', $online_exam->class_id)
                ->whereIn('section_id', $online_exam->sectionIds() ?: [0])
                ->value('id');
          
            if (empty($take_exam)) {
                $take_exam = new SmStudentTakeOnlineExam();
                $take_exam->student_id = $student->id;
                $take_exam->record_id = $record_id;
                $take_exam->online_exam_id = $request->online_exam_id;
                $take_exam->school_id = Auth::user()->school_id;
                $take_exam->academic_id = getAcademicId();
                $take_exam->save();
            }



            if ($question_info != 'F') {
                if ($online_exam->auto_mark == 1) {
                    $this->autoMarking($request->online_exam_id, $student->id, $request->question_id, $request->submit_value,$request);
                } else {
                    $this->questionAnswer($request->online_exam_id, $student->id, $request->question_id, $request->submit_value,$request);
                }
            } else {
                $this->questionAnswer($request->online_exam_id, $student->id, $request->question_id, $request->submit_value,$request);
            }

            
            //SmStudentTakeOnlineExamQuestion

            $question_bank = SmQuestionBank::find($request->question_id);



            $exam_question =SmStudentTakeOnlineExamQuestion::where('take_online_exam_id',$take_exam->id)->where('question_bank_id',$request->question_id)->first();
            if ($exam_question=="") {
                $exam_question = new SmStudentTakeOnlineExamQuestion();
                $exam_question->take_online_exam_id = $take_exam->id;
                $exam_question->question_bank_id = $request->question_id;
    
                if ($question_bank->type == 'T') {
                    $exam_question->trueFalse = $request->submit_value;
                }
                if ($question_bank->type == 'F') {
                    $exam_question->suitable_words = $request->submit_value;
                }
    
                $exam_question->school_id = Auth::user()->school_id;
                $exam_question->academic_id =  getAcademicId();
                $exam_question->save();
            }
          


            $msg['message'] =Str::limit($question_info->question,50,$end='...') . ' Submited';
            $msg['title'] = "Successful";
            $msg['type'] = "success";

            $obtain_marks = OnlineExamStudentAnswerMarking::where('online_exam_id', $request->online_exam_id)->where('student_id', $student->id)->get();
            $total_marks = 0.00;
            foreach ($obtain_marks as $key => $mark) {
                $total_marks += $mark->obtain_marks;
            }
            $take_exam->status = 1;
            $take_exam->total_marks = $total_marks;
            $take_exam->save();
        }

        return response()->json($msg);
    }

    public function studentViewResult()
    {
        try {
            $time_zone_setup = SmGeneralSettings::join('sm_time_zones', 'sm_time_zones.id', '=', 'sm_general_settings.time_zone_id')
                ->where('school_id', Auth::user()->school_id)->first();

            $result_views = SmStudentTakeOnlineExam::with(['onlineExam.subject', 'onlineExam.assignQuestions.questionBank'])
                ->where('active_status', 1)->where('status', 2)
                ->where('academic_id', getAcademicId())
                ->where('student_id', @Auth::user()->student->id)
                ->where('school_id', Auth::user()->school_id)
                ->get()
                ->sortByDesc(function ($result) {
                    $exam = $result->onlineExam;
                    if (!$exam) {
                        return (string) $result->id;
                    }
                    $end = !empty($exam->end_date_time) ? $exam->end_date_time : trim($exam->date . ' ' . $exam->end_time);

                    return $end . '-' . str_pad((string) $result->id, 10, '0', STR_PAD_LEFT);
                })
                ->values();

            return view('backEnd.studentPanel.student_view_result', compact('result_views', 'time_zone_setup'));
        } catch (\Exception $e) {
            Toastr::error('Operation Failed', 'Failed');
            return redirect()->back();
        }
    }
    public function viewOnlineExam($id)
    {
        try {
            $review = $this->studentExamReview((int) $id);
            if (!$review) {
                return redirect()->route('student_view_result');
            }

            return view('backEnd.studentPanel.view_online_question', $review);
        } catch (\Exception $e) {
            Toastr::error('Operation Failed', 'Failed');
            return redirect()->back();
        }
    }

    public function studentAnswerScript($exam_id, $s_id)
    {
        try {
            $student = Auth::user()->student;
            if (!$student || (int) $s_id !== (int) $student->id) {
                abort(403);
            }

            $review = $this->studentExamReview((int) $exam_id);
            if (!$review) {
                return response(__('exam.exam_not_available'), 403);
            }

            return view('backEnd.examination.online_answer_view_script_modal', $review);
        } catch (\Exception $e) {
            return response(__('exam.exam_not_available'), 403);
        }
    }

    private function studentExamReview(int $examId): ?array
    {
        $student = Auth::user()->student;
        $attemptService = app(OnlineExamAttemptService::class);
        $exam = SmOnlineExam::with(['class', 'section', 'subject', 'examSections'])
            ->where('id', $examId)
            ->where('school_id', Auth::user()->school_id)
            ->first();

        if (!$student || !$exam) {
            Toastr::error(__('exam.exam_not_available'), 'Failed');
            return null;
        }

        $attempt = $attemptService->findAttempt((int) $exam->id, (int) $student->id);
        if (!$attempt) {
            Toastr::error(__('exam.exam_not_available'), 'Failed');
            return null;
        }

        if (!$attemptService->examHasEnded($exam)) {
            Toastr::warning(__('exam.Wait_Till_Exam_Finish'), 'Failed');
            return null;
        }

        $assigned_questions = $attemptService->reviewQuestions($exam, $attempt);
        $student_answers = OnlineExamStudentAnswerMarking::where('online_exam_id', $exam->id)
            ->where('student_id', $student->id)
            ->get()
            ->groupBy('question_id');

        return [
            'online_exam' => $exam,
            'assigned_questions' => $assigned_questions,
            'take_online_exam' => $attempt,
            'student_answers' => $student_answers,
            's_id' => $student->id,
        ];
    }

    public function studentOnlineExamApi(Request $request, $id)
    {

        try {
            if (ApiBaseMethod::checkUrl($request->fullUrl())) {

                $data = [];

                $student = SmStudent::where('user_id', $id)->where('school_id', Auth::user()->school_id)->first();

                $now = date('H:i:s');
                $today = date('Y-m-d');

                $online_exams = SmOnlineExam::where('sm_online_exams.status', '=', 1)
                    ->join('sm_subjects', 'sm_online_exams.class_id', '=', 'sm_subjects.id')
                    ->where('sm_online_exams.class_id', $student->class_id)
                    ->forSections([(int) $student->section_id])
                    ->latestFirst()
                    ->where('end_time', '>', $now)
                    ->where('date', '=', $today)
                    ->select('sm_online_exams.id as exam_id', 'sm_online_exams.title as exam_title', 'sm_subjects.subject_name', 'sm_online_exams.date', 'sm_online_exams.status as onlineExamStatus', 'sm_online_exams.status as onlineExamTakeStatus')
                    ->where('sm_online_exams.school_id', Auth::user()->school_id)->get();
                $examStatus = '0 = Pending , 1 Published';
                $examTakenStatus = '0 = Take Exam , 1 = Alreday Submitted';
                $data['online_exams'] = $online_exams->toArray();
                $data['online_exams_status'] = $examStatus;
                $data['onlineExamTakenStatus'] = $examTakenStatus;
                return ApiBaseMethod::sendResponse($data, null);
            }
        } catch (\Exception $e) {
            Toastr::error('Operation Failed', 'Failed');
            return redirect()->back();
        }
    }
    public function chooseExamApi(Request $request, $id)
    {
        try {
            if (ApiBaseMethod::checkUrl($request->fullUrl())) {

                $student = SmStudent::where('user_id', $id)->where('school_id', Auth::user()->school_id)->first();

                $student_exams = SmOnlineExam::where('class_id', $student->class_id)
                    ->forSections([(int) $student->section_id])
                    ->where('school_id', $student->school_id)
                    ->latestFirst()
                    ->select('title as exam_name', 'id as exam_id')
                    ->get();
                return ApiBaseMethod::sendResponse($student_exams, null);
            }
        } catch (\Exception $e) {
            Toastr::error('Operation Failed', 'Failed');
            return redirect()->back();
        }
    }
    public function examResultApi(Request $request, $id, $exam_id)
    {
        try {
            if (ApiBaseMethod::checkUrl($request->fullUrl())) {
                $data = [];
                $student = SmStudent::where('user_id', $id)->where('school_id', Auth::user()->school_id)->first();

                $student_exams = SmOnlineExam::where('class_id', $student->class_id)
                    ->forSections([(int) $student->section_id])
                    ->where('school_id', $student->school_id)
                    ->latestFirst()
                    ->select('title as exam_name', 'id as exam_id')
                    ->get();
                $exam_result = DB::table('sm_student_take_online_exams')
                    ->join('sm_online_exams', 'sm_online_exams.id', '=', 'online_exam_id')
                    ->join('sm_subjects', 'sm_online_exams.subject_id', '=', 'sm_subjects.id')
                    ->where('sm_student_take_online_exams.student_id', $student->id)
                    ->where('sm_student_take_online_exams.school_id', $student->school_id)
                    ->where('sm_online_exams.id', $exam_id)
                    ->where('sm_online_exams.status', '=', 1)
                    ->where('sm_online_exams.school_id', Auth::user()->school_id)
                    ->select(
                        'sm_online_exams.title as exam_name',
                        'sm_online_exams.id as exam_id',
                        'sm_subjects.subject_name',
                        'sm_student_take_online_exams.total_marks as obtained_marks',
                        'sm_online_exams.percentage as pass_mark_percentage',
                        'sm_student_take_online_exams.total_marks'
                    )
                    ->get();
                $gradeArray = [];
                foreach ($exam_result  as $row) {

                    $mark = floor($row->obtained_marks);
                    $grades = DB::table('sm_marks_grades')
                        ->where('percent_from', '<=', $mark)
                        ->where('percent_upto', '>=', $mark)
                        ->select('grade_name')
                        ->where('school_id', Auth::user()->school_id)->first();
                    $gradeArray[] = array(
                        "grade" => $grades->grade_name,
                        "exam_id" => $row->exam_id,
                        "total_marks" => $row->total_marks,
                        "subject_name" => $row->subject_name,
                        "obtained_marks" => $row->obtained_marks,
                        "pass_mark" => $row->pass_mark_percentage,
                        "exam_name" => $row->exam_name
                    );
                }
                $data['student_exams'] = $student_exams->toArray();
                $data['exam_result'] = $gradeArray;
                return ApiBaseMethod::sendResponse($data, null);
            }
        } catch (\Exception $e) {
            Toastr::error('Operation Failed', 'Failed');
            return redirect()->back();
        }
    }
    public function getGrades(Request $request, $marks)
    {
        try {
            if (ApiBaseMethod::checkUrl($request->fullUrl())) {
                $grades = DB::table('sm_marks_grades')
                    ->where('percent_from', '<=', floor($marks))
                    ->where('percent_upto', '>=', floor($marks))
                    ->select('grade_name')
                    ->where('school_id', Auth::user()->school_id)->first();
                return ApiBaseMethod::sendResponse($grades, null);
            }
        } catch (\Exception $e) {
            Toastr::error('Operation Failed', 'Failed');
            return redirect()->back();
        }
    }

    public function onlineExamTimeSync(Request $request)
    {
        $request->validate([
            'online_exam_id' => 'required|integer',
            'attempt_token' => 'required|string|max:64',
        ]);

        $resolved = $this->resolveMonitoredAttempt($request);
        if (!$resolved) {
            return response()->json(['ok' => false], 403);
        }

        [$exam, $attempt] = $resolved;
        $service = app(OnlineExamAttemptService::class);
        if (!$service->tokenMatches($attempt, (string) $request->attempt_token) || !$service->attemptIsOpen($attempt)) {
            return response()->json(['ok' => false], 403);
        }
        if ($service->submitIfExpired($exam, $attempt)) {
            $attempt->refresh();
            return response()->json([
                'ok' => false,
                'expired' => true,
                'redirect' => $service->closeRedirect($exam, $attempt),
            ]);
        }

        $exam->refresh();

        return response()->json([
            'ok' => true,
            'ends_at' => $service->examEndsAt($exam)->format('Y-m-d H:i:s'),
            'remaining_seconds' => app(\App\Services\OnlineExamTimeExtensionService::class)->remainingSeconds($exam),
        ]);
    }

    public function onlineExamExpire(Request $request)
    {
        $request->validate([
            'online_exam_id' => 'required|integer',
        ]);

        $student = Auth::user()->student;
        $exam = SmOnlineExam::where('id', $request->online_exam_id)
            ->where('school_id', Auth::user()->school_id)
            ->first();
        if (!$student || !$exam) {
            return response()->json(['expired' => false], 403);
        }

        $service = app(OnlineExamAttemptService::class);
        $attempt = $service->findAttempt((int) $exam->id, (int) $student->id);
        if (!$service->examHasEnded($exam)) {
            $exam->refresh();
            return response()->json([
                'expired' => false,
                'ends_at' => $service->examEndsAt($exam)->format('Y-m-d H:i:s'),
                'remaining_seconds' => app(\App\Services\OnlineExamTimeExtensionService::class)->remainingSeconds($exam),
            ]);
        }

        if ($attempt && (int) $attempt->student_done !== 1) {
            $service->submitIfExpired($exam, $attempt);
            $attempt->refresh();
        }

        return response()->json([
            'expired' => true,
            'redirect' => $attempt ? $service->closeRedirect($exam, $attempt) : route('student_online_exam'),
        ]);
    }

    public function onlineExamMonitorReady(Request $request)
    {
        return $this->onlineExamAttemptSignal($request, 'ready');
    }

    public function onlineExamHeartbeat(Request $request)
    {
        return $this->onlineExamAttemptSignal($request, 'heartbeat');
    }

    public function onlineExamLeave(Request $request)
    {
        return $this->onlineExamAttemptSignal($request, 'leave');
    }

    public function onlineExamViolation(Request $request)
    {
        $request->validate([
            'online_exam_id' => 'required|integer',
            'attempt_token' => 'required|string|max:64',
            'event_type' => 'required|string|max:40',
        ]);

        $resolved = $this->resolveMonitoredAttempt($request);
        if (!$resolved) {
            return response()->json(['accepted' => false, 'counted' => false], 403);
        }

        [$exam, $attempt] = $resolved;
        $service = app(OnlineExamAttemptService::class);
        if ($service->submitIfExpired($exam, $attempt)) {
            $attempt->refresh();
            return response()->json([
                'accepted' => false,
                'counted' => false,
                'expired' => true,
                'redirect' => $service->closeRedirect($exam, $attempt),
            ]);
        }
        $result = $service->recordViolation(
            $exam,
            $attempt,
            (string) $request->attempt_token,
            (string) $request->event_type,
            $request->input('details')
        );

        return response()->json($result, !empty($result['accepted']) ? 200 : 403);
    }

    private function onlineExamAttemptSignal(Request $request, string $signal)
    {
        $request->validate([
            'online_exam_id' => 'required|integer',
            'attempt_token' => 'required|string|max:64',
        ]);

        $resolved = $this->resolveMonitoredAttempt($request);
        if (!$resolved) {
            return response()->json(['ok' => false], 403);
        }

        [$exam, $attempt] = $resolved;
        $service = app(OnlineExamAttemptService::class);
        if ($service->submitIfExpired($exam, $attempt)) {
            $attempt->refresh();
            return response()->json([
                'ok' => false,
                'expired' => true,
                'redirect' => $service->closeRedirect($exam, $attempt),
            ]);
        }
        if ($signal === 'leave') {
            $ok = $service->markLeft($attempt, (string) $request->attempt_token);
        } elseif ($signal === 'ready') {
            $ok = $service->markMonitorReady($attempt, (string) $request->attempt_token);
        } else {
            $ok = $service->heartbeat($attempt, (string) $request->attempt_token);
        }

        return response()->json(['ok' => $ok], $ok ? 200 : 403);
    }

    private function resolveMonitoredAttempt(Request $request): ?array
    {
        $student = Auth::user()->student;
        if (!$student) {
            return null;
        }

        $exam = SmOnlineExam::where('id', $request->online_exam_id)
            ->where('school_id', Auth::user()->school_id)
            ->first();
        if (!$exam) {
            return null;
        }

        $attempt = app(OnlineExamAttemptService::class)->findAttempt((int) $exam->id, (int) $student->id);
        if (!$attempt) {
            return null;
        }

        return [$exam, $attempt];
    }
}
