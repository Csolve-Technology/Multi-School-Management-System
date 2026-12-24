<?php

namespace App\Http\Controllers\Admin\Library;

use App\SmBook;
use App\SmClass;
use App\SmStaff;
use App\SmParent;
use App\SmStudent;
use App\SmSubject;
use App\tableList;
use Carbon\Carbon;
use App\SmBookIssue;
use App\ApiBaseMethod;
use App\LibrarySubject;
use App\SmBookCategory;
use App\SmLibraryMember;
use App\Rules\UniqueSubject;
use Illuminate\Http\Request;
use App\Rules\UniqueSubjectCode;
use App\Traits\NotificationSend;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Controller;
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use App\Http\Requests\Admin\Library\SmBookRequest;
use App\Http\Requests\Admin\Library\SaveIssueBookRequest;
use App\Http\Requests\Admin\Library\LibrarySubjectRequest;

class SmBookController extends Controller
{
    use NotificationSend;
    public function __construct()
    {
        $this->middleware('PM');
        // User::checkAuth();
    }

    public function index(Request $request)
    {

        try {
            $books = SmBook::leftjoin('library_subjects', 'sm_books.book_subject_id', '=', 'library_subjects.id')
                ->leftjoin('sm_book_categories', 'sm_books.book_category_id', '=', 'sm_book_categories.id')
                ->select('sm_books.*', 'library_subjects.subject_name', 'sm_book_categories.category_name')
                ->orderby('sm_books.id', 'DESC')
                ->get();


            return view('backEnd.library.bookList', compact('books'));
        } catch (\Exception $e) {
            Toastr::error('Operation Failed', 'Failed');
            return redirect()->back();
        }
    }

    public function addBook(Request $request)
    {
        try {
            $categories = SmBookCategory::get();
            $subjects = LibrarySubject::get();

            return view('backEnd.library.addBook', compact('categories', 'subjects'));
        } catch (\Exception $e) {
            Toastr::error('Operation Failed', 'Failed');
            return redirect()->back();
        }
    }

    public function saveBookData(SmBookRequest $request)
    {
        try {
            $books = new SmBook();
            $books->book_title = $request->book_title;
            $books->book_category_id = $request->book_category_id;
            $books->book_number = $request->book_number;
            $books->isbn_no = $request->isbn_no;
            $books->publisher_name = $request->publisher_name;
            $books->author_name = $request->author_name;
            if (@$request->subject) {
                $books->book_subject_id = $request->subject;
            }
            $books->rack_number = $request->rack_number;
            if (@$request->quantity != "") {
                $books->quantity = $request->quantity;
            }
            if (@$request->book_price != "") {
                $books->book_price = $request->book_price;
            }
            $books->details = $request->details;
            $books->post_date = date('Y-m-d');
            $books->created_by = auth::user()->id;
            $books->school_id = Auth::user()->school_id;
            if (moduleStatusCheck('University')) {
                $books->un_academic_id = getAcademicId();
            } else {
                $books->academic_id = getAcademicId();
            }
            $books->save();

            Toastr::success('Operation successful', 'Success');
            return redirect('book-list');
        } catch (\Exception $e) {
            Toastr::error('Operation Failed', 'Failed');
            return redirect()->back();
        }
    }

    public function editBook(Request $request, $id)
    {
        try {
            if (checkAdmin()) {
                $editData = SmBook::find($id);
            } else {
                $editData = SmBook::where('id', $id)->first();
            }
            $categories = SmBookCategory::get();
            $subjects = LibrarySubject::get();

            return view('backEnd.library.addBook', compact('editData', 'categories', 'subjects'));
        } catch (\Exception $e) {
            Toastr::error('Operation Failed', 'Failed');
            return redirect()->back();
        }
    }

    public function updateBookData(SmBookRequest $request, $id)
    {
        try {
            if (checkAdmin()) {
                $books = SmBook::find($id);
            } else {
                $books = SmBook::where('id', $id)->first();
            }
            $books->book_title = $request->book_title;
            $books->book_category_id = $request->book_category_id;
            $books->book_number = $request->book_number;
            $books->isbn_no = $request->isbn_no;
            $books->publisher_name = $request->publisher_name;
            $books->author_name = $request->author_name;
            if (@$request->subject) {
                $books->book_subject_id = $request->subject;
            }
            $books->rack_number = $request->rack_number;
            if (@$request->quantity != "") {
                $books->quantity = $request->quantity;
            }
            $books->book_price = $request->book_price;
            $books->details = $request->details;
            $books->post_date = date('Y-m-d');
            $books->updated_by = auth()->user()->id;
            $books->update();

            Toastr::success('Operation successful', 'Success');
            return redirect('book-list');
        } catch (\Exception $e) {
            Toastr::error('Operation Failed', 'Failed');
            return redirect()->back();
        }
    }

    public function deleteBookView(Request $request, $id)
    {
        try {
            $title = __('common.are_you_sure_to_delete');
            $url = url('delete-book/' . $id);
            return view('backEnd.modal.delete', compact('id', 'title', 'url'));
        } catch (\Exception $e) {
            Toastr::error('Operation Failed', 'Failed');
            return redirect()->back();
        }
    }

    public function deleteBook(Request $request, $id)
    {
        $tables = \App\tableList::getTableList('book_id', $id);
        try {
            if ($tables == null) {

                if (checkAdmin()) {
                    $result = SmBook::destroy($id);
                } else {
                    $result = SmBook::where('id', $id)->delete();
                }
                if ($result) {
                    Toastr::success('Operation successful', 'Success');
                    return redirect()->back();
                } else {
                    Toastr::error('Operation Failed', 'Failed');
                    return redirect()->back();
                }
                Toastr::success('Operation successful', 'Success');
                return redirect()->back();
            } else {
                $msg = 'This data already used in  : ' . $tables . ' Please remove those data first';
                Toastr::error($msg, 'Failed');
                return redirect()->back();
            }
        } catch (\Illuminate\Database\QueryException $e) {
            $msg = 'This data already used in  : ' . $tables . ' Please remove those data first';
            Toastr::error($msg, 'Failed');
            return redirect()->back();
        }
    }

    public function memberList(Request $request)
    {

        try {
            $class_id = $request->class_id;
            $section_id = $request->section_id;
            $name = trim((string) $request->name);
            $classes = SmClass::get();
            $hasFilter = $class_id || $section_id || $name !== '';
            $activeMembers = collect();

            // Avoid loading every member on first open (timeouts after bulk registration).
            // Require class / section / name before querying.
            if ($hasFilter) {
                $activeMembersQuery = SmLibraryMember::with([
                    'memberTypes:id,name',
                    'studentDetails:id,user_id,full_name,first_name,middle_name,last_name,mobile,email,admission_no,active_status',
                    'studentDetails.studentRecord:id,student_id,class_id,section_id,academic_id,school_id,active_status,is_promote,is_default',
                    'studentDetails.studentRecord.class:id,class_name',
                    'studentDetails.studentRecord.section:id,section_name',
                    'staffDetails:id,user_id,full_name,mobile,email',
                    'parentsDetails:id,user_id,fathers_name,guardians_name,fathers_mobile,guardians_email',
                ])
                    ->where('school_id', Auth::user()->school_id)
                    ->where('active_status', 1);

                if ($class_id || $section_id) {
                    $activeMembersQuery->where('member_type', 2)
                        ->whereHas('studentDetails', function ($studentQuery) use ($class_id, $section_id, $name) {
                            $studentQuery->where('active_status', 1)
                                ->when($name !== '', function ($q) use ($name) {
                                    $q->where(function ($nameQuery) use ($name) {
                                        $nameQuery->where('full_name', 'like', '%' . $name . '%')
                                            ->orWhere('first_name', 'like', '%' . $name . '%')
                                            ->orWhere('last_name', 'like', '%' . $name . '%')
                                            ->orWhere('admission_no', 'like', '%' . $name . '%');
                                    });
                                })
                                ->whereHas('studentRecords', function ($recordQuery) use ($class_id, $section_id) {
                                    $recordQuery->where('active_status', 1)
                                        ->where('is_promote', 0)
                                        ->where('academic_id', getAcademicId())
                                        ->where('school_id', Auth::user()->school_id)
                                        ->when($class_id, function ($q) use ($class_id) {
                                            $q->where('class_id', $class_id);
                                        })
                                        ->when($section_id, function ($q) use ($section_id) {
                                            $q->where('section_id', $section_id);
                                        });
                                });
                        });
                } else {
                    $activeMembersQuery->where(function ($memberQuery) use ($name) {
                        $memberQuery->where(function ($studentMember) use ($name) {
                            $studentMember->where('member_type', 2)
                                ->whereHas('studentDetails', function ($studentQuery) use ($name) {
                                    $studentQuery->where(function ($nameQuery) use ($name) {
                                        $nameQuery->where('full_name', 'like', '%' . $name . '%')
                                            ->orWhere('first_name', 'like', '%' . $name . '%')
                                            ->orWhere('last_name', 'like', '%' . $name . '%')
                                            ->orWhere('admission_no', 'like', '%' . $name . '%');
                                    });
                                });
                        })->orWhere(function ($staffMember) use ($name) {
                            $staffMember->whereNotIn('member_type', [2, 3])
                                ->whereHas('staffDetails', function ($staffQuery) use ($name) {
                                    $staffQuery->where('full_name', 'like', '%' . $name . '%');
                                });
                        })->orWhere(function ($parentMember) use ($name) {
                            $parentMember->where('member_type', 3)
                                ->whereHas('parentsDetails', function ($parentQuery) use ($name) {
                                    $parentQuery->where('fathers_name', 'like', '%' . $name . '%')
                                        ->orWhere('guardians_name', 'like', '%' . $name . '%');
                                });
                        });
                    });
                }

                $activeMembers = $activeMembersQuery
                    ->orderBy('id', 'ASC')
                    ->limit(500)
                    ->get();
            }

            return view('backEnd.library.memberLists', compact(
                'activeMembers',
                'classes',
                'class_id',
                'section_id',
                'name',
                'hasFilter'
            ));
        } catch (\Exception $e) {
            Toastr::error('Operation Failed', 'Failed');
            return redirect()->back();
        }
    }

    public function issueBooks(Request $request, $member_type, $student_staff_id)
    {

        try {
            $memberDetails = SmLibraryMember::where('student_staff_id', '=', $student_staff_id)->first();

            if ($member_type == 2) {
                $getMemberDetails = SmStudent::where('user_id', '=', $student_staff_id)
                    ->select('first_name', 'middle_name', 'last_name', 'full_name', 'email', 'mobile', 'student_photo')
                    ->first();
            } elseif ($member_type == 3) {
                $getMemberDetails = SmParent::where('user_id', '=', $student_staff_id)
                    ->select('guardians_name', 'guardians_email', 'guardians_mobile', 'guardians_photo')
                    ->first();
            } else {
                $getMemberDetails = SmStaff::where('user_id', '=', $student_staff_id)
                    ->select('full_name', 'email', 'mobile', 'staff_photo')
                    ->first();
            }

            $books = SmBook::where('school_id', Auth::user()->school_id)->get();
            $bookCategories = SmBookCategory::where('school_id', Auth::user()->school_id)
                ->orderBy('category_name', 'ASC')
                ->get();
            $totalIssuedBooks = SmBookIssue::with('books')
                ->where('school_id', Auth::user()->school_id)
                ->where('member_id', '=', $student_staff_id)
                ->orderBy('id', 'DESC')
                ->get();
            $activeIssuedBooks = $totalIssuedBooks->where('issue_status', 'I')->values();

            return view('backEnd.library.issueBooks', compact(
                'memberDetails',
                'books',
                'bookCategories',
                'getMemberDetails',
                'totalIssuedBooks',
                'activeIssuedBooks'
            ));
        } catch (\Exception $e) {
            Toastr::error('Operation Failed', 'Failed');
            return redirect()->back();
        }
    }

    public function ajaxBooksByCategory(Request $request)
    {
        $request->validate([
            'category_id' => 'required|integer',
            'member_id' => 'required|integer',
        ]);

        $alreadyIssuedIds = SmBookIssue::where('school_id', Auth::user()->school_id)
            ->where('member_id', $request->member_id)
            ->where('issue_status', 'I')
            ->pluck('book_id')
            ->all();

        $books = SmBook::where('school_id', Auth::user()->school_id)
            ->where('book_category_id', $request->category_id)
            ->where('active_status', 1)
            ->where('quantity', '>', 0)
            ->whereNotIn('id', $alreadyIssuedIds)
            ->orderBy('book_title', 'ASC')
            ->get(['id', 'book_title', 'book_number', 'quantity', 'isbn_no']);

        return response()->json(['books' => $books]);
    }

    public function bulkSaveIssueBookData(Request $request)
    {
        $request->validate([
            'member_id' => 'required|integer',
            'book_ids' => 'required|array|min:1',
            'book_ids.*' => 'integer',
            'due_date' => 'required|after_or_equal:' . date('m/d/Y'),
        ], [
            'book_ids.required' => 'Please select at least one book.',
        ]);

        try {
            $memberId = (int) $request->member_id;
            $dueDate = date('Y-m-d', strtotime($request->due_date));
            $issued = 0;
            $skipped = 0;

            DB::beginTransaction();

            foreach (array_unique($request->book_ids) as $bookId) {
                $alreadyIssued = SmBookIssue::where('member_id', $memberId)
                    ->where('book_id', $bookId)
                    ->where('issue_status', 'I')
                    ->exists();

                if ($alreadyIssued) {
                    $skipped++;
                    continue;
                }

                $book = SmBook::where('school_id', Auth::user()->school_id)->find($bookId);
                if (!$book || (int) $book->quantity <= 0) {
                    $skipped++;
                    continue;
                }

                $bookIssue = new SmBookIssue();
                $bookIssue->book_id = $bookId;
                $bookIssue->member_id = $memberId;
                $bookIssue->given_date = date('Y-m-d');
                $bookIssue->due_date = $dueDate;
                $bookIssue->issue_status = 'I';
                $bookIssue->school_id = Auth::user()->school_id;
                $bookIssue->created_by = auth()->user()->id;

                if (moduleStatusCheck('University')) {
                    $bookIssue->un_academic_id = getAcademicId();
                } else {
                    $bookIssue->academic_id = getAcademicId();
                }

                $bookIssue->save();

                $book->quantity = (int) $book->quantity - 1;
                $book->update();
                $issued++;
            }

            DB::commit();

            if ($issued === 0) {
                Toastr::warning('No books were issued. Selected books may already be issued or unavailable.', 'Failed');
                return redirect()->back();
            }

            $message = "{$issued} book(s) issued successfully";
            if ($skipped > 0) {
                $message .= ", {$skipped} skipped";
            }
            Toastr::success($message, 'Success');
            return redirect()->back();
        } catch (\Exception $e) {
            DB::rollBack();
            Toastr::error('Operation Failed', 'Failed');
            return redirect()->back();
        }
    }

    public function bulkReturnBooks(Request $request)
    {
        $request->validate([
            'member_id' => 'required|integer',
            'issue_ids' => 'required|array|min:1',
            'issue_ids.*' => 'integer',
        ], [
            'issue_ids.required' => 'Please select at least one issued book to return.',
        ]);

        try {
            $returned = 0;
            $skipped = 0;

            DB::beginTransaction();

            $issues = SmBookIssue::where('school_id', Auth::user()->school_id)
                ->where('member_id', $request->member_id)
                ->whereIn('id', $request->issue_ids)
                ->where('issue_status', 'I')
                ->get();

            foreach ($issues as $issue) {
                $issue->issue_status = 'R';
                $issue->updated_by = Auth::user()->id;
                $issue->update();

                $book = SmBook::find($issue->book_id);
                if ($book) {
                    $book->quantity = (int) $book->quantity + 1;
                    $book->update();
                }
                $returned++;
            }

            $skipped = count($request->issue_ids) - $returned;

            DB::commit();

            if ($returned === 0) {
                Toastr::warning('No books were returned.', 'Failed');
                return redirect()->back();
            }

            $message = "{$returned} book(s) returned successfully";
            if ($skipped > 0) {
                $message .= ", {$skipped} skipped";
            }
            Toastr::success($message, 'Success');
            return redirect()->back();
        } catch (\Exception $e) {
            DB::rollBack();
            Toastr::error('Operation Failed', 'Failed');
            return redirect()->back();
        }
    }

    public function saveIssueBookData(SaveIssueBookRequest $request)
    {
        $input = $request->all();
        if (ApiBaseMethod::checkUrl($request->fullUrl())) {
            $validator = Validator::make($input, [
                'book_id' => "required",
                'due_date' => "required|after:now",
                'user_id' => "required",
            ]);
        } else {
            $validator = Validator::make($input, [
                'book_id' => "required",
                'due_date' => "required|after:now",
            ]);
        }

        $check_issue_status = SmBookIssue::where('member_id', $request->member_id)
            ->where('book_id', $request->book_id)
            ->where('issue_status', '=', 'I')
            ->first();
        if ($check_issue_status) {
            Toastr::warning('You have already issued this book', 'Failed');
            return redirect()->back();
        }
        $book_quantity = SmBook::find($request->book_id);
        $book_quantity = $book_quantity->quantity;


        if ($book_quantity == 0) {
            Toastr::warning('This book not available now', 'Failed');
            return redirect()->back();
        }

        try {
            $bookIssue = new SmBookIssue();
            $bookIssue->book_id = $request->book_id;
            $bookIssue->member_id = $request->member_id;
            $bookIssue->given_date = date('Y-m-d');
            $bookIssue->due_date = date('Y-m-d', strtotime($request->due_date));
            $bookIssue->issue_status = 'I';
            $bookIssue->school_id = Auth::user()->school_id;

            if (moduleStatusCheck('University')) {
                $bookIssue->un_academic_id = getAcademicId();
            } else {
                $bookIssue->academic_id = getAcademicId();
            }

            $bookIssue->created_by = auth()->user()->id;
            $results = $bookIssue->save();

            $data['date'] = $bookIssue->given_date;
            $data['book'] = $bookIssue->books->book_title;
            $data['class_id'] = $bookIssue->member->studentDetails->studentRecord->class_id;
            $data['section_id'] = $bookIssue->member->studentDetails->studentRecord->section_id;
            $records = $this->studentRecordInfo($data['class_id'], $data['section_id'])->pluck('studentDetail.user_id');
            $this->sent_notifications('Issue/Return_Book', $records, $data, ['Student', 'Parent']);

            $bookIssue->toArray();

            if ($results) {
                $books = SmBook::find($request->book_id);
                $books->quantity = $books->quantity - 1;
                $books->update();
            }

            Toastr::success('Operation successful', 'Success');
            return redirect()->back();
        } catch (\Exception $e) {
            Toastr::error('Operation Failed', 'Failed');
            return redirect()->back();
        }
    }

    public function returnBookView(Request $request, $issue_book_id)
    {
        try {
            return view('backEnd.library.returnBookView', compact('issue_book_id'));
        } catch (\Exception $e) {
            Toastr::error('Operation Failed', 'Failed');
            return redirect()->back();
        }
    }

    public function returnBook(Request $request, $issue_book_id)
    {

        try {
            $user = Auth()->user();
            if ($user) {
                $updated_by = $user->id;
            } else {
                $updated_by = $request->updated_by;
            }
            $return = SmBookIssue::find($issue_book_id);
            $return->issue_status = "R";
            $return->updated_by = Auth()->user()->id;
            $results = $return->update();

            if ($results) {
                $books_id = SmBookIssue::where('id', $issue_book_id)
                    ->select('book_id')
                    ->first();
                $books = SmBook::find($books_id->book_id);
                $books->quantity = $books->quantity + 1;
                $books->update();
            }

            $data['date'] = $return->given_date;
            $data['book'] = $return->books->book_title;
            $data['class_id'] = $return->member->studentDetails->studentRecord->class_id;
            $data['section_id'] = $return->member->studentDetails->studentRecord->section_id;
            $records = $this->studentRecordInfo($data['class_id'], $data['section_id'])->pluck('studentDetail.user_id');
            $this->sent_notifications('Issue/Return_Book', $records, $data, ['Student', 'Parent']);

            Toastr::success('Operation successful', 'Success');
            return redirect()->back();
        } catch (\Exception $e) {
            Toastr::error('Operation Failed', 'Failed');
            return redirect()->back();
        }
    }

    public function allIssuedBook(Request $request)
    {
        try {
            $books = SmBook::select('id', 'book_title')->get();
            $subjects = LibrarySubject::select('id', 'subject_name')->get();
            $now = Carbon::now();
            return view('backEnd.library.allIssuedBook', compact('books', 'subjects', 'now'));
        } catch (\Exception $e) {
            Toastr::error('Operation Failed', 'Failed');
            return redirect()->back();
        }
    }

    public function searchIssuedBook(Request $request)
    {
        try {
            $book_id = $request->book_id;
            $book_number = $request->book_number;
            $subject_id = $request->subject_id;
            $now = Carbon::now();
            $issueBooks = SmBookIssue::whereHas('books', function ($query) use ($request) {
                $query->where('id', $request->book_id);
            })->get();

            if ($request->book_number) {
                $issueBooks = SmBookIssue::whereHas('books', function ($query) use ($request) {
                    $query->where('id', $request->book_id)->where('book_number', $request->book_number);
                })->get();
            }

            if ($request->subject_id) {
                $issueBooks = SmBookIssue::whereHas('books', function ($query) use ($request) {
                    $query->where('id', $request->book_id)->where('book_subject_id', $request->subject_id);
                })->get();
            }

            if ($request->subject_id && $request->book_number) {
                $issueBooks = SmBookIssue::whereHas('books', function ($query) use ($request) {
                    $query->where('id', $request->book_id)->where('book_number', $request->book_number)->where('subject_id', $request->subject_id);
                })->get();
            }

            $books = SmBook::select('id', 'book_title')->where('active_status', 1)->get();
            $subjects = LibrarySubject::select('id', 'subject_name')->where('active_status', 1)->get();


            return view('backEnd.library.allIssuedBook', compact('issueBooks', 'books', 'subjects', 'book_id', 'book_number', 'subject_id', 'now'));
        } catch (\Exception $e) {
            Toastr::error($e->getMessage(), 'Failed');
            return redirect()->back();
        }
    }

    public static function pp($data)
    {

        echo "<pre>";
        print_r($data);
        exit;
    }

    public function bookListApi(Request $request)
    {

        try {
            $books = DB::table('sm_books')
                ->join('library_subjects', 'sm_books.subject', '=', 'library_subjects.id')
                ->where('sm_books.school_id', Auth::user()->school_id)
                ->get();
            if (ApiBaseMethod::checkUrl($request->fullUrl())) {

                return ApiBaseMethod::sendResponse($books, null);
            }
        } catch (\Exception $e) {
            Toastr::error('Operation Failed', 'Failed');
            return redirect()->back();
        }
    }

    //Library Book Subjects

    public function subjectList(Request $request)
    {
        try {
            $subjects = LibrarySubject::where('school_id', auth()->user()->school_id)->with('category')->get();
            $bookCategories = SmBookCategory::get();

            // return $subjects;
            return view('backEnd.library.subject', compact('subjects', 'bookCategories'));
        } catch (\Exception $e) {
            Toastr::error($e->getMessage(), 'Failed');
            return redirect()->back();
        }
    }
    public function store(LibrarySubjectRequest $request)
    {
        try {
            $subject = new LibrarySubject();
            $subject->subject_name = $request->subject_name;
            $subject->subject_type = $request->subject_type;
            $subject->sb_category_id = $request->category;
            $subject->subject_code = $request->subject_code;
            $subject->school_id = Auth::user()->school_id;
            if (moduleStatusCheck('University')) {
                $subject->un_academic_id = getAcademicId();
            } else {
                $subject->academic_id = getAcademicId();
            }
            $subject->save();

            Toastr::success('Operation successful', 'Success');
            return redirect()->back();
        } catch (\Exception $e) {
            Toastr::error('Operation Failed', 'Failed');
            return redirect()->back();
        }
    }
    public function edit(Request $request, $id)
    {
        try {
            if (checkAdmin()) {
                $subject = LibrarySubject::find($id);
            } else {
                $subject = LibrarySubject::where('id', $id)->first();
            }
            $subjects = LibrarySubject::where('school_id', auth()->user()->school_id)->with('category')->get();

            $bookCategories = SmBookCategory::get();

            return view('backEnd.library.subject', compact('subject', 'subjects', 'bookCategories'));
        } catch (\Exception $e) {
            Toastr::error('Operation Failed', 'Failed');
            return redirect()->back();
        }
    }
    public function update(LibrarySubjectRequest $request)
    {
        try {
            if (checkAdmin()) {
                $subject = LibrarySubject::find($request->id);
            } else {
                $subject = LibrarySubject::where('id', $request->id)->first();
            }
            $subject->subject_name = $request->subject_name;
            $subject->subject_type = $request->subject_type;
            $subject->sb_category_id = $request->category;
            $subject->subject_code = $request->subject_code;
            $subject->save();

            Toastr::success('Operation successful', 'Success');
            return redirect()->route('library_subject');
        } catch (\Exception $e) {
            Toastr::error('Operation Failed', 'Failed');
            return redirect()->back();
        }
    }

    public function delete(Request $request, $id)
    {
        try {
            $tables = tableList::getTableList('book_subject_id', $id);
            try {
                if ($tables == null) {
                    // $delete_query = $section = LibrarySubject::destroy($request->id);
                    if (checkAdmin()) {
                        $delete_query = LibrarySubject::destroy($request->id);
                    } else {
                        $delete_query = LibrarySubject::where('id', $request->id)->where('school_id', Auth::user()->school_id)->delete();
                    }
                    if ($delete_query) {
                        Toastr::success('Operation successful', 'Success');
                        return redirect()->route('library_subject');
                    } else {
                        Toastr::error('Operation Failed', 'Failed');
                        return redirect()->back();
                    }
                } else {
                    $msg = 'This data already used in  : ' . $tables . ' Please remove those data first';
                    Toastr::error($msg, 'Failed');
                    return redirect()->back();
                }
            } catch (\Illuminate\Database\QueryException $e) {

                $msg = 'This data already used in  : ' . $tables . ' Please remove those data first';
                Toastr::error($msg, 'Failed');
                return redirect()->back();
            }
        } catch (\Exception $e) {
            Toastr::error('Operation Failed', 'Failed');
            return redirect()->back();
        }
    }
}
