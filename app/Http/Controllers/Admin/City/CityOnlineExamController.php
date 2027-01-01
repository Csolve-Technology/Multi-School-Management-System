<?php

namespace App\Http\Controllers\Admin\City;

use App\CityOnlineExam;
use App\Http\Controllers\Controller;
use App\Services\CityOnlineExamService;
use App\Services\OnlineExamTimeExtensionService;
use App\Services\OnlineExamQuestionImporter;
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Http\Request;

class CityOnlineExamController extends Controller
{
    public function index()
    {
        $exams = CityOnlineExam::with('targets.school')->orderByDesc('id')->get();
        $zoneExams = \Illuminate\Support\Facades\Schema::hasTable('zone_online_exams')
            ? \Illuminate\Support\Facades\DB::table('zone_online_exams as z')
                ->leftJoin('zone_online_exam_targets as t', 't.zone_online_exam_id', '=', 'z.id')
                ->select('z.id', 'z.title', 'z.status', 'z.zone_exam_id', \Illuminate\Support\Facades\DB::raw('COUNT(t.id) as schools'))
                ->groupBy('z.id', 'z.title', 'z.status', 'z.zone_exam_id')
                ->orderByDesc('z.id')
                ->get()
            : collect();

        return view('backEnd.city.online_exam.index', compact('exams', 'zoneExams'));
    }

    public function create(CityOnlineExamService $service)
    {
        $schools = $service->citySchools();

        return view('backEnd.city.online_exam.create', compact('schools'));
    }

    public function store(Request $request, CityOnlineExamService $service)
    {
        $request->validate([
            'title' => 'required|string|max:191',
            'date' => 'required',
            'start_time' => 'required',
            'end_time' => 'required',
            'percentage' => 'required',
            'school_ids' => 'required|array|min:1',
            'school_ids.*' => 'integer',
        ]);

        try {
            $exam = $service->createFromRequest($request);
            Toastr::success(__('exam.city_online_exam_created'), 'Success');

            return redirect()->route('city.online-exam.show', $exam->id);
        } catch (\InvalidArgumentException $e) {
            Toastr::error($e->getMessage(), 'Failed');

            return redirect()->back()->withInput();
        } catch (\Exception $e) {
            Toastr::error('Operation Failed', 'Failed');

            return redirect()->back()->withInput();
        }
    }

    public function show($id, CityOnlineExamService $service)
    {
        $exam = CityOnlineExam::with('targets.school')->findOrFail($id);
        $targets = $exam->targets->map(function ($target) use ($service) {
            $target->school_exam = $service->schoolExam($target);
            $target->class_name = optional(\App\SmClass::withoutGlobalScopes()->find($target->class_id))->class_name;
            $target->subject_name = optional(\App\SmSubject::withoutGlobalScopes()->find($target->subject_id))->subject_name;
            $sectionIds = json_decode((string) $target->section_ids, true) ?: [];
            $target->section_names = \App\SmSection::withoutGlobalScopes()
                ->whereIn('id', $sectionIds ?: [0])
                ->orderBy('section_name')
                ->pluck('section_name')
                ->implode(', ');

            return $target;
        });

        $canAddTime = app(OnlineExamTimeExtensionService::class)->canAddCityTime($exam);

        return view('backEnd.city.online_exam.show', compact('exam', 'targets', 'canAddTime'));
    }

    public function classes($schoolId, CityOnlineExamService $service)
    {
        return response()->json($service->classesForSchool((int) $schoolId));
    }

    public function subjects($schoolId, $classId, CityOnlineExamService $service)
    {
        return response()->json($service->subjectsForClass((int) $schoolId, (int) $classId));
    }

    public function sections(Request $request, $schoolId, $classId, CityOnlineExamService $service)
    {
        $subjectId = (int) $request->query('subject_id');

        return response()->json($service->sectionsForClass((int) $schoolId, (int) $classId, $subjectId ?: null));
    }

    public function import(Request $request, $id, CityOnlineExamService $service, OnlineExamQuestionImporter $importer)
    {
        $request->validate([
            'question_file' => 'required|file|max:4096',
        ]);

        $exam = CityOnlineExam::with('targets.school')->findOrFail($id);
        $result = $service->importQuestions($exam, $request->file('question_file'), $importer);
        if ($result['errors'] !== []) {
            return redirect()->back()->with('import_errors', $result['errors']);
        }

        Toastr::success($result['imported'] . ' question(s) imported for each selected school.', 'Success');

        return redirect()->back();
    }

    public function publish($id, CityOnlineExamService $service)
    {
        $exam = CityOnlineExam::with('targets')->findOrFail($id);
        $service->publish($exam);
        Toastr::success('Operation successful', 'Success');

        return redirect()->route('city.online-exam.show', $exam->id);
    }

    public function addTime(Request $request, $id, OnlineExamTimeExtensionService $service)
    {
        $request->validate([
            'minutes' => 'required|integer|min:1|max:120',
        ]);

        $exam = CityOnlineExam::findOrFail($id);
        $result = $service->addCityTime($exam, (int) $request->minutes);
        if (!empty($result['error'])) {
            Toastr::error($result['error'], 'Failed');
            return redirect()->back();
        }

        Toastr::success(__('exam.online_exam_time_added', ['minutes' => $result['minutes'], 'end' => $result['ends_at']]), 'Success');

        return redirect()->route('city.online-exam.show', $exam->id);
    }

    public function template()
    {
        $path = base_path('online_exam_question_import_template.xlsx');
        abort_unless(is_file($path), 404);

        return response()->download($path, 'online_exam_question_import_template.xlsx');
    }
}
