<?php

namespace App\Http\Controllers;

use App\User;
use App\SmToDo;
use App\SmClass;
use App\SmEvent;
use App\SmSchool;
use App\SmHoliday;
use App\SmSection;
use App\SmStudent;
use App\SmUserLog;
use App\YearCheck;
use Carbon\Carbon;
use App\CheckSection;
use App\GlobalVariable;
use App\SmNoticeBoard;
use App\SmAcademicYear;
use App\SmClassSection;
use App\SmGeneralSettings;
use App\InfixModuleManager;
use App\Models\DueFeesLoginPrevent;
use App\Services\SchoolAdminDashboard;
use App\Services\TeacherDashboard;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use App\Models\SmCalendarSetting;
use Illuminate\Support\Facades\DB;
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Session;
use Modules\Lead\Entities\LeadReminder;
use Modules\Saas\Entities\SmPackagePlan;
use Modules\RolePermission\Entities\InfixRole;
use Modules\Saas\Entities\SmSubscriptionPayment;

class HomeController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function dashboard()
    {
        try {
            $user = Auth::user();
            $role_id = $user->role_id;
            $is_due_fees_login_permission   = SmGeneralSettings::where('school_id',Auth::user()->school_id)->first('due_fees_login');
            $is_due_fees_login_permission   = $is_due_fees_login_permission->due_fees_login;
            $student_due_fees_login_prevent = DueFeesLoginPrevent::where('user_id',$user->id)->where('school_id',$user->school_id)->where('role_id',2)->first();
            $parent_due_fees_login_prevent  = DueFeesLoginPrevent::where('user_id',$user->id)->where('school_id',$user->school_id)->where('role_id',3)->first();
            
            if( ($user->role_id == 1) && ($user->is_administrator == "yes") && (moduleStatusCheck('Saas') == true) ){   #SuperAdmin
                return redirect('superadmin-dashboard');
            } else if (($user->is_administrator == "yes") && (moduleStatusCheck('Saas') == true) && (moduleStatusCheck('SaasHr') == true)) {  
                return redirect('superadmin-dashboard');
            }

            // City Education Officers land on city dashboard (unless break-glass is active)
            if (function_exists('isCityOfficer') && isCityOfficer($user) && !activeBreakGlass($user)) {
                $cityRoleId = function_exists('cityRoleId') ? cityRoleId() : null;
                if ($cityRoleId && (int) $user->role_id === (int) $cityRoleId) {
                    return redirect()->route('city.dashboard');
                }
            }

            if ($role_id == 2) {    #Student
                if($is_due_fees_login_permission == 1){
                    if($student_due_fees_login_prevent != null){
                        $errorMessage = '';
                        Auth::logout();
                        session(['role_id' => '']);
                        Session::flash('toast_message', [
                            'type' => 'error', // 'success', 'info', 'warning', 'error'
                            'message' => 'Operation Failed, Unable to log in due to unpaid fees.'
                        ]);
                        return redirect('login')->withErrors(['custom_error' => $errorMessage]);
                    } else {
                        return redirect('student-dashboard');
                    }
                } else {
                    return redirect('student-dashboard');
                }
            } elseif ($role_id == 3) {  #Parent
                if($is_due_fees_login_permission == 1){
                    if($parent_due_fees_login_prevent != null){
                        $errorMessage = '';
                        Auth::logout();
                        session(['role_id' => '']);
                        Session::flash('toast_message', [
                            'type' => 'error', // 'success', 'info', 'warning', 'error'
                            'message' => 'Operation Failed, Unable to log in due to unpaid fees.'
                        ]);
                        return redirect('login')->withErrors(['custom_error' => $errorMessage]);
                    }else {
                        return redirect('parent-dashboard');
                    }
                } else {
                    return redirect('parent-dashboard');
                }
            } elseif($role_id == GlobalVariable::isAlumni()) {  #Alumni
                return redirect('alumni-dashboard');
            } elseif ($role_id == "") {
                return redirect('login');
            } elseif (Auth::user()->is_saas == 1) {
                return redirect('saasStaffDashboard');
            }
            else {
                return redirect('admin-dashboard');
            }
        } catch (\Exception $e) {
            Toastr::error('Operation Failed,' . $e->getMessage(), 'Failed');
            return redirect()->back();
        }
    }
    
    // for display dashboard
    public function index(Request $request)
    {
       try {
            $count_event = 0;
            $SaasSubscription = isSubscriptionEnabled();
            if ($SaasSubscription == TRUE) {
                if (!\Modules\Saas\Entities\SmPackagePlan::isSubscriptionAutheticate()) {
                    return redirect('subscription/package-list');
                }
            }
            $user_id = Auth::id();
            $school_id = function_exists('resolveTenantSchoolId')
                ? resolveTenantSchoolId()
                : Auth::user()->school_id;

            $package_info = [];
            if(isSubscriptionEnabled()){
                $last_payment = SmSubscriptionPayment::where('school_id',Auth::user()->school_id)
                    ->where('start_date', '<=', Carbon::now())
                    ->where('end_date', '>=', Carbon::now())
                    ->where('approve_status', '=','approved')
                    ->latest()->first();

                if($last_payment){
                    $package = SmPackagePlan::find($last_payment->package_id);

                    $now_time = date('Y-m-d', strtotime(date('Y-m-d'). ' + 1 days'));
                    $formatted_dt1=Carbon::parse($now_time);
                    $formatted_dt2=Carbon::parse($last_payment->end_date);
                    $remain_days =$formatted_dt1->diffInDays($formatted_dt2);

                    $package_info['package_name'] = $package->name;
                    $package_info['student_quantity'] = $package->student_quantity;
                    $package_info['staff_quantity'] = $package->staff_quantity;
                    $package_info['remaining_days'] = $remain_days;
                    $package_info['expire_date'] =  date('Y-m-d', strtotime($last_payment->end_date. ' + 1 days'));
                }
            }

            if (Auth::user()->role_id == 4) {
                $events = SmEvent::where('active_status', 1)
                    ->where('academic_id', getAcademicId())
                    ->where('school_id', $school_id)
                    ->where(function ($q) {
                        $q->where('for_whom', 'All')->orWhere('for_whom', 'Teacher');
                    })
                    ->get();
            } else {
                $events = SmEvent::where('active_status', 1)
                    ->where('academic_id', getAcademicId())
                    ->where('school_id', Auth::user()->school_id)
                    ->where('for_whom', 'All')
                    ->get();
            }

            $holidays = SmHoliday::where('active_status', 1)
                ->where('academic_id', getAcademicId())
                ->where('school_id', $school_id)
                ->get();

            $calendar_events = array();
            foreach($holidays as $k => $holiday) {
                $calendar_events[$k]['title'] = $holiday->holiday_title;
                $calendar_events[$k]['start'] = $holiday->from_date;
                $calendar_events[$k]['end'] = Carbon::parse($holiday->to_date)->addDays(1)->format('Y-m-d');
                $calendar_events[$k]['description'] = $holiday->details;
                $calendar_events[$k]['url'] = $holiday->upload_image_file;
                $count_event = $k;
                $count_event++;
            }

            foreach($events as $k => $event) {
                $calendar_events[$count_event]['title'] = $event->event_title;
                $calendar_events[$count_event]['start'] = $event->from_date;
                $calendar_events[$count_event]['end'] = Carbon::parse($event->to_date)->addDays(1)->format('Y-m-d');
                $calendar_events[$count_event]['description'] = $event->event_des;
                $calendar_events[$count_event]['url'] = $event->uplad_image_file;
                $count_event++;
            }
            //added by abu nayem -for lead
            if (moduleStatusCheck('Lead')==true) {
                $reminders = LeadReminder::with('lead:first_name,last_name,id')->where('academic_id', getAcademicId())
                    ->where('school_id', $school_id)
                    ->when(auth()->user()->role_id!=1 && auth()->user()->staff, function ($q) {
                        $q->where('reminder_to', auth()->user()->staff->id);
                    })->get();
                foreach ($reminders as $k => $event) {
                    $calendar_events[$count_event]['title'] = 'Lead Reminder';
                    $calendar_events[$count_event]['start'] = Carbon::parse($event->date_time)->format('Y-m-d').' '.$event->time;
                    $calendar_events[$count_event]['end'] = Carbon::parse($event->date_time)->format('Y-m-d');
                    $calendar_events[$count_event]['description'] = view('lead::lead_calender', compact('event'))->render();
                    $calendar_events[$count_event]['url'] = 'lead/show/'.$event->id;
                    $count_event++;
                }
            }
            //end lead reminder

            $notices = SmNoticeBoard::query();
            $notices->where('active_status', 1)->where('academic_id', getAcademicId())->where('school_id', $school_id)->where('publish_on', '<=', date('Y-m-d')) ;
            $notices->when(auth()->user()->role_id != 1, function ($query) {
                $query->where('inform_to', 'LIKE', '%'.auth()->user()->role_id.'%');
            });
            $notices = $notices->get();

            $isTeacher = (int) Auth::user()->role_id === 4
                || (int) (optional(Auth::user()->staff)->role_id ?? 0) === 4
                || (int) (optional(Auth::user()->staff)->previous_role_id ?? 0) === 4;

            $data = [
                'toDos' => SmToDo::where('created_by', $user_id)
                    ->where('school_id', $school_id)
                    ->get(),
                'notices' => $notices,
                'holidays' => $holidays,
                'events' => $events,
                'year' => YearCheck::getYear(),
            ];

            if ($isTeacher) {
                // Teacher dashboard: scoped teaching stats only — never school-wide admin KPIs.
                $data['teacherDashboard'] = (new TeacherDashboard())->build(
                    (int) $user_id,
                    (int) $school_id,
                    (int) getAcademicId()
                );
            } else {
                $analytics = (new SchoolAdminDashboard())->build((int) $school_id, (int) getAcademicId());
                $data['totalStudents'] = $analytics['students']['total'];
                $data['totalParents'] = SmStudent::where('active_status', 1)
                    ->where('school_id', $school_id)
                    ->whereNotNull('parent_id')
                    ->distinct('parent_id')
                    ->count('parent_id');
                $data['totalTeachers'] = $analytics['teachers']['total'];
                $data['totalStaffs'] = $analytics['staff']['total'];
                $data['analytics'] = $analytics;
            }

            if (Session::has('info_check')) {
                session(['info_check' => 'no']);
            } else {
                session(['info_check' => 'yes']);
            }

            $data['settings'] = SmCalendarSetting::get();
            $data['roles'] = InfixRole::where('is_saas',0)->where(function ($q) {
                $q->where('school_id', auth()->user()->school_id)->orWhere('type', 'System');
            })
            ->whereNotIn('id', [1, 2])
            ->get();
            $academicCalendar = new SmAcademicCalendarController();
            $data['events'] = $academicCalendar->calenderData();

            $view = $isTeacher ? 'backEnd.teacher_dashboard' : 'backEnd.dashboard';
            if (isSubscriptionEnabled()) {
                return view($view, compact('calendar_events', 'package_info'))->with($data);
            }

            return view($view, compact('calendar_events'))->with($data);

        } catch (\Exception $e) {
            Toastr::error('Operation Failed, ' . $e, 'Failed');
            Auth::logout();
            session(['role_id' => '']);
            Session::flush();
            return redirect('login');
        }
    }

    public function saveToDoData(Request $request)
    {
        try {
            $toDolists = new SmToDo();
            $toDolists->todo_title = $request->todo_title;
            $toDolists->date = date('Y-m-d', strtotime($request->date));
            $toDolists->created_by = Auth()->user()->id;
            $toDolists->school_id = Auth()->user()->school_id;
            $toDolists->academic_id = getAcademicId();
            $results = $toDolists->save();

            if ($results) {
                Toastr::success('Operation successful', 'Success');
                return redirect()->back();
            } else {
                Toastr::error('Operation Failed', 'Failed');
                return redirect()->back();
            }
        } catch (\Exception $e) {
            Toastr::error('Operation Failed', 'Failed');
            return redirect()->back();
        }
    }

    public function viewToDo($id)
    {
        try {
            if (checkAdmin()) {
                $toDolists = SmToDo::find($id);
            }else{
                $toDolists = SmToDo::where('id',$id)->where('school_id',Auth::user()->school_id)->first();
            }
            return view('backEnd.dashboard.viewToDo', compact('toDolists'));
        } catch (\Exception $e) {
            Toastr::error('Operation Failed', 'Failed');
            return redirect()->back();
        }
    }

    public function editToDo($id)
    {
        try {
            // $editData = SmToDo::find($id);
            if (checkAdmin()) {
                $editData = SmToDo::find($id);
            }else{
                $editData = SmToDo::where('id',$id)->where('school_id',Auth::user()->school_id)->first();
            }
            return view('backEnd.dashboard.editToDo', compact('editData', 'id'));
        } catch (\Exception $e) {
            Toastr::error('Operation Failed', 'Failed');
            return redirect()->back();
        }
    }

    public function updateToDo(Request $request)
    {
        try {
            $to_do_id = $request->to_do_id;
            $toDolists = SmToDo::find($to_do_id);
            $toDolists->todo_title = $request->todo_title;
            $toDolists->date = date('Y-m-d', strtotime($request->date));
            $toDolists->complete_status = $request->complete_status;
            $toDolists->updated_by = Auth()->user()->id;
            $results = $toDolists->update();

            if ($results) {
                Toastr::success('Operation successful', 'Success');
                return redirect()->back();
            } else {
                Toastr::error('Operation Failed', 'Failed');
                return redirect()->back();
            }
        } catch (\Exception $e) {
            Toastr::error('Operation Failed', 'Failed');
            return redirect()->back();
        }
    }

    public function removeToDo(Request $request)
    {
        try {
            $to_do = SmToDo::find($request->id);
            $to_do->complete_status = "C";
            $to_do->academic_id = getAcademicId();
            $to_do->save();
            $html = "";
            return response()->json('html');
        } catch (\Exception $e) {
            Toastr::error('Operation Failed', 'Failed');
            return redirect()->back();
        }
    }

    public function getToDoList(Request $request)
    {
        try {

            $to_do_list = SmToDo::where('complete_status', 'C')->where('school_id', Auth::user()->school_id)->get();
            $datas = [];
            foreach ($to_do_list as $to_do) {
                $datas[] = array(
                    'title' => $to_do->todo_title,
                    'date' => date('jS M, Y', strtotime($to_do->date))
                );
            }
            return response()->json($datas);
        } catch (\Exception $e) {
            Toastr::error('Operation Failed', 'Failed');
            return redirect()->back();
        }
    }

    public function viewNotice($id)
    {
        try {
            $notice = SmNoticeBoard::find($id);
            return view('backEnd.dashboard.view_notice', compact('notice'));
        } catch (\Exception $e) {
            Toastr::error('Operation Failed', 'Failed');
            return redirect()->back();
        }
    }


    public function updatePassowrd()
    {
        return view('backEnd.update_password');
    }


    public function updatePassowrdStore(Request $request)
    {
        $request->validate([
            'current_password' => "required",
            'new_password' => "required|same:confirm_password|min:6|different:current_password",
            'confirm_password' => 'required|min:6'
        ]);

        try {
            $user = Auth::user();
            if (Hash::check($request->current_password, $user->password)) {
                $user->password = Hash::make($request->new_password);
                $result = $user->save();
                if ($result){
                    Toastr::success('Operation successful', 'Success');
                    return redirect()->back();
                    // return redirect()->back()->with('message-success', 'Password has been changed successfully');
                } else {
                    Toastr::error('Operation Failed', 'Failed');
                    return redirect()->back();
                    // return redirect()->back()->with('message-danger', 'Something went wrong, please try again');
                }
            } else {
                Toastr::error('Current password not match!', 'Failed');
                return redirect()->back();
                // return redirect()->back()->with('password-error', 'You have entered a wrong current password');
            }
        } catch (\Exception $e) {
            Toastr::error('Operation Failed', 'Failed');
            return redirect()->back();
        }
    }

    public function userCustomMenu ($slug = null)
    {
        if (!moduleStatusCheck('CustomMenu') || !class_exists(\Modules\CustomMenu\Entities\CustomMenu::class)) {
            Toastr::error('This menu is not available.', 'Failed');
            return redirect()->back();
        }

        $custom_menus = \Modules\CustomMenu\Entities\CustomMenu::where('active_status', 1)->where('slug', $slug)->first();
        if (!$custom_menus) {
            Toastr::error('Menu not found.', 'Failed');
            return redirect()->back();
        }
        if ($custom_menus->menu_type == 'url') {
            return redirect()->to($custom_menus->url_link);
        }
        $menu_item = $custom_menus;

        return view('backEnd.userCustomMenu.index', compact('menu_item'));
    }
}