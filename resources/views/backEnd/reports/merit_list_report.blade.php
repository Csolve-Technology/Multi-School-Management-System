@extends('backEnd.master')
@section('title')
@lang('reports.merit_list_report')
@endsection
@section('mainContent')
<style>
    tr {
        border: 1px solid var(--border_color);
    }

    table.meritList {
        width: 100%;
        border: 1px solid var(--border_color);
    }

    table.meritList th {
        padding: 2px;
        text-transform: capitalize !important;
        font-size: 11px !important;
        text-align: center !important;
        border: 1px solid var(--border_color);
        text-align: center;

    }

    table.meritList td {
        padding: 2px;
        font-size: 11px !important;
        border: 1px solid var(--border_color);
        text-align: center !important;
    }

    .single-report-admit table tr td {
        padding: 5px 5px !important;

        border: 1px solid var(--border_color);
    }

    .single-report-admit table tr th {
        padding: 5px 5px !important;
        vertical-align: middle;
        border: 1px solid var(--border_color);
    }

    .main-wrapper {
        display: block !important;
    }

    #main-content {
        width: auto !important;
    }

    hr {
        margin: 0px;
    }

    .gradeChart tbody td {
        padding: 0;
        border: 1px solid var(--border_color);
    }

    table.gradeChart {
        padding: 0px;
        margin: 0px;
        width: 60%;
        text-align: right;
    }

    table.gradeChart thead th {
        border: 1px solid #000000;
        border-collapse: collapse;
        text-align: center !important;
        padding: 0px;
        margin: 0px;
        font-size: 9px;
    }

    table.gradeChart tbody td {
        border: 1px solid #000000;
        border-collapse: collapse;
        text-align: center !important;
        padding: 0px;
        margin: 0px;
        font-size: 9px;
    }

    #grade_table th {
        border: 1px solid black;
        text-align: center;
        background: #351681;
        color: white;
    }

    #grade_table td {
        color: black;
        text-align: center;
        border: 1px solid black;
    }

    .roster-exam-hint {
        color: #6b7280;
        font-size: 13px;
        margin-bottom: 8px;
    }

    .roster-exam-checks {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
    }

    .roster-exam-check {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        margin: 0;
        padding: 8px 12px;
        border: 1px solid #d7deea;
        border-radius: 6px;
        background: #fff;
        cursor: pointer;
        font-weight: 500;
        color: #1f2a44;
    }

    .roster-exam-check input {
        margin: 0;
    }

    .roster-exam-all {
        background: #f4f7fb;
    }

    .roster-sheet-wrap {
        width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }

    .roster-sheet {
        width: 100%;
        min-width: 980px;
        border-collapse: collapse;
        background: #fff;
    }

    .roster-sheet th,
    .roster-sheet td {
        border: 1px solid #c5d0de !important;
        padding: 6px 7px !important;
        text-align: center !important;
        vertical-align: middle !important;
        font-size: 12px !important;
        color: #1f2937 !important;
        white-space: nowrap;
    }

    .roster-sheet thead th {
        background: #1f4e79 !important;
        color: #fff !important;
        font-weight: 600;
        border-color: #1a4268 !important;
    }

    .roster-sheet .roster-name {
        text-align: left !important;
        font-weight: 600;
        min-width: 180px;
        white-space: normal;
    }

    .roster-group td {
        background: #fff;
    }

    .roster-group-alt td {
        background: #e7f0fa;
    }

    .roster-sheet td.roster-low {
        background: #f4c7c3 !important;
    }

    .roster-sheet td.roster-mid {
        background: #f8e7a0 !important;
    }

    .roster-sheet td.roster-high {
        background: #b7e1c0 !important;
    }

    .roster-average-row td {
        background: #cfead6 !important;
        font-weight: 600;
    }

    .roster-rank {
        background: #f6c6d0 !important;
        font-weight: 700;
    }

    .roster-report-header {
        border: 1px solid #d7deea;
        border-radius: 8px;
        overflow: hidden;
        margin-bottom: 18px;
        background: #fff;
    }

    .roster-report-brand {
        display: flex;
        align-items: center;
        gap: 18px;
        padding: 18px 22px;
        background: #1f4e79;
        color: #fff;
    }

    .roster-report-logo {
        width: 78px;
        height: 78px;
        object-fit: contain;
        background: #fff;
        border-radius: 8px;
        padding: 6px;
    }

    .roster-report-school h3 {
        margin: 0 0 4px;
        color: #fff;
        font-size: 24px;
    }

    .roster-report-school p {
        margin: 0;
        color: #fff;
        font-size: 13px;
    }

    .roster-report-meta {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 16px;
        padding: 16px 22px 8px;
    }

    .roster-report-meta h4 {
        margin: 0 0 8px;
        color: #1f4e79;
        font-size: 18px;
    }

    .roster-report-meta p {
        margin: 0 0 4px;
        color: #334155;
    }

    .roster-report-subjects {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 4px 16px;
        margin: 0;
        padding: 0;
        list-style: none;
        color: #1f4e79;
        font-weight: 600;
    }

    @media (max-width: 767px) {
        .roster-report-brand {
            align-items: flex-start;
        }

        .roster-report-meta,
        .roster-report-subjects {
            grid-template-columns: 1fr;
        }
        .roster-exam-check {
            width: calc(50% - 6px);
        }

        .roster-sheet th,
        .roster-sheet td {
            font-size: 11px !important;
            padding: 5px 4px !important;
        }
    }

    @media print {
        @page {
            size: A4 landscape;
            margin: 6mm;
        }

        .sms-breadcrumb,
        .admin-visitor-area,
        .student-details > .container-fluid > .row,
        #sidebar,
        .header_iner,
        .footer-area {
            display: none !important;
        }

        .white-box,
        .student-details,
        #main-content,
        .main-wrapper {
            margin: 0 !important;
            padding: 0 !important;
            box-shadow: none !important;
            background: #fff !important;
        }

        .roster-sheet-wrap {
            overflow: visible !important;
        }

        .roster-sheet {
            min-width: 0 !important;
            width: 100% !important;
            table-layout: fixed;
        }

        .roster-sheet th,
        .roster-sheet td {
            white-space: normal !important;
            font-size: 8px !important;
            padding: 2px !important;
            min-width: 0 !important;
        }

        .roster-sheet .roster-name {
            min-width: 0 !important;
        }

        .roster-col-index { width: 3.5%; }
        .roster-col-name { width: 14%; }
        .roster-col-sex { width: 4%; }
        .roster-col-quarter { width: 6%; }
        .roster-col-total,
        .roster-col-average { width: 6.5%; }
        .roster-col-rank { width: 4.5%; }
    }

</style>
<section class="sms-breadcrumb mb-20">
    <div class="container-fluid">
        <div class="row justify-content-between">
            <h1>@lang('reports.merit_list_report') </h1>
            <div class="bc-pages">
                <a href="{{route('dashboard')}}">@lang('common.dashboard')</a>
                <a href="#">@lang('reports.reports')</a>
                <a href="#">@lang('reports.merit_list_report')</a>
            </div>
        </div>
    </div>
</section>
<section class="admin-visitor-area">
    @if (session('merit_list_error'))
        <div class="alert alert-danger">{{ session('merit_list_error') }}</div>
    @endif
    <div class="container-fluid p-0">
    </div>
    <div class="row">
        <div class="col-lg-12">
            <div class="white-box">
                <div class="row">
                    <div class="col-lg-8 col-md-6">
                        <div class="main-title">
                            <h3 class="mb-15">@lang('common.select_criteria')</h3>
                        </div>
                    </div>
                </div>
                {{ Form::open(['class' => 'form-horizontal', 'route' => 'merit_list_reports', 'method' => 'POST', 'id' => 'search_student']) }}
                <div class="row">
                    <input type="hidden" name="url" id="url" value="{{URL::to('/')}}">
                    @if(moduleStatusCheck('University'))
                    <div class="col-lg-12">
                        <div class="row">
                            @includeIf('university::common.session_faculty_depart_academic_semester_level',
                            ['required' =>
                            ['USN', 'UD', 'UA', 'US', 'USL'],'hide'=> ['USUB']
                            ])

                            <div class="col-lg-3 mt-15" id="select_exam_typ_subject_div">
                                <label for="">@lang('exam.select_exam')</label>
                                {{ Form::select('exam_type',[""=>__('exam.select_exam').'*'], null , ['class' => 'primary_select  form-control'. ($errors->has('exam_type') ? ' is-invalid' : ''), 'id'=>'select_exam_typ_subject']) }}

                                <div class="pull-right loader loader_style" id="select_exam_type_loader">
                                    <img class="loader_img_style" src="{{asset('public/backEnd/img/demo_wait.gif')}}"
                                        alt="loader">
                                </div>
                                @if ($errors->has('exam_type'))
                                <span class="text-danger custom-error-message" role="alert">
                                    {{ @$errors->first('exam_type') }}
                                </span>
                                @endif
                            </div>
                        </div>
                    </div>
                    @else
                    @include('backEnd.reports.partials.merit_list_exam_checkboxes')
                    @php
                        $selectedClassId = old('class', $InputClassId ?? ($class_id ?? null));
                        $selectedSectionId = old('section', $InputSectionId ?? ($section_id ?? null));
                    @endphp
                    <div class="col-lg-6 mt-30-md md_mb_20">
                        <label class="primary_input_label" for="">{{ __('common.class') }}<span class="text-danger">
                                *</span></label>
                        <select class="primary_select form-control {{ $errors->has('class') ? ' is-invalid' : '' }}"
                            id="select_class" name="class">
                            <option data-display="@lang('common.select_class') *" value="">@lang('common.select_class')
                                *</option>
                            @foreach($classes as $classOption)
                            <option value="{{$classOption->id}}"
                                {{ (string) $selectedClassId === (string) $classOption->id ? 'selected' : '' }}>{{$classOption->class_name}}
                            </option>
                            @endforeach
                        </select>
                        @if ($errors->has('class'))
                        <span class="text-danger invalid-select" role="alert">
                            {{ $errors->first('class') }}
                        </span>
                        @endif
                    </div>
                    <div class="col-lg-6 mt-30-md md_mb_20" id="select_section_div">
                        <label class="primary_input_label" for="">{{ __('common.section') }}<span class="text-danger">
                                *</span></label>
                        <select
                            class="primary_select form-control{{ $errors->has('section') ? ' is-invalid' : '' }} select_section"
                            id="select_section" name="section">
                            <option data-display="@lang('common.select_section')*" value="">
                                @lang('common.select_section') *</option>
                        </select>
                        <div class="pull-right loader loader_style" id="select_section_loader">
                            <img class="loader_img_style" src="{{asset('public/backEnd/img/demo_wait.gif')}}"
                                alt="loader">
                        </div>
                        @if ($errors->has('section'))
                        <span class="text-danger invalid-select" role="alert">
                            {{ $errors->first('section') }}
                        </span>
                        @endif
                    </div>
                    @endif
                    <div class="col-lg-12 mt-20 text-right">
                        <button type="submit" class="primary-btn small fix-gr-bg">
                            <span class="ti-search pr-2"></span>
                            @lang('common.search')
                        </button>
                    </div>
                </div>
                {{ Form::close() }}
            </div>
        </div>
    </div>
</section>
@if(isset($rosterRows))
<section class="student-details">
    <div class="container-fluid p-0">
        <div class="row justify-content-end">
            <div class="col-lg-8 pull-right mt-2 pt-2">
                <a href="{{ route('merit-list/print', [$InputExamId, $InputClassId, $InputSectionId]) }}?exams={{ implode(',', $InputExamIds) }}"
                    class="primary-btn small fix-gr-bg pull-right" target="_blank"><i class="ti-printer"> </i>
                    @lang('reports.print')</a>
            </div>
        </div>
        <div class="white-box mt-20">
            @include('backEnd.reports.partials.merit_list_roster_header')
            @include('backEnd.reports.partials.merit_list_roster_table')
            @if($exam_content)
                <p class="result-date mt-20">
                    @lang('reports.date_of_publication_of_result') :
                    <strong>{{ dateConvert(@$exam_content->publish_date) }}</strong>
                </p>
            @endif
        </div>
    </div>
</section>
@endif
@endsection
@push('script')
<script>
    $(function () {
        var classId = @json(old('class', $InputClassId ?? null));
        var sectionId = @json(old('section', $InputSectionId ?? null));
        var $examChecks = $('.roster-exam-checkbox');
        var $selectAll = $('#roster_select_all_exams');

        function syncSelectAll() {
            $selectAll.prop('checked', $examChecks.length > 0 && $examChecks.filter(':checked').length === $examChecks.length);
        }

        $selectAll.on('change', function () {
            $examChecks.prop('checked', this.checked);
        });
        $examChecks.on('change', syncSelectAll);
        syncSelectAll();

        $('#search_student').on('submit', function (event) {
            if ($examChecks.length && $examChecks.filter(':checked').length === 0) {
                event.preventDefault();
                toastr.error(@json(__('reports.roster_select_exam')), 'Failed');
            }
        });

        if (!classId || !$('#select_class').length) {
            return;
        }
        $('#select_class').val(String(classId));
        if ($.fn.niceSelect) {
            $('#select_class').niceSelect('update');
        }
        $('#select_class').trigger('change');
        if (sectionId) {
            var tries = 0;
            var timer = setInterval(function () {
                var $section = $('#select_section');
                if ($section.find('option[value="' + sectionId + '"]').length) {
                    $section.val(String(sectionId));
                    if ($.fn.niceSelect) {
                        $section.niceSelect('update');
                    }
                    clearInterval(timer);
                } else if (++tries > 40) {
                    clearInterval(timer);
                }
            }, 150);
        }
        if ($('table.roster-sheet').length) {
            $('html, body').animate({ scrollTop: $('table.roster-sheet').offset().top - 90 }, 300);
        }
    });
</script>
@endpush
@if(moduleStatusCheck('University'))
@push('script')
<script>
    $( document ).ready( function () {
        $( "#select_semester_label" ).on( "change", function () {

            var url = $( "#url" ).val();
            var i = 0;
            let semester_id = $( this ).val();
            let academic_id = $( '#select_academic' ).val();
            let session_id = $( '#select_session' ).val();
            let faculty_id = $( '#select_faculty' ).val();
            let department_id = $( '#select_dept' ).val();
            let un_semester_label_id = $( '#select_semester_label' ).val();

            if ( session_id == '' ) {
                setTimeout( function () {
                    toastr.error(
                        "Session Not Found",
                        "Error ", {
                            timeOut: 5000,
                        } );
                }, 500 );

                $( "#select_semester option:selected" ).prop( "selected", false )
                return;
            }
            if ( department_id == '' ) {
                setTimeout( function () {
                    toastr.error(
                        "Department Not Found",
                        "Error ", {
                            timeOut: 5000,
                        } );
                }, 500 );
                $( "#select_semester option:selected" ).prop( "selected", false )

                return;
            }
            if ( semester_id == '' ) {
                setTimeout( function () {
                    toastr.error(
                        "Semester Not Found",
                        "Error ", {
                            timeOut: 5000,
                        } );
                }, 500 );
                $( "#select_semester option:selected" ).prop( "selected", false )

                return;
            }
            if ( academic_id == '' ) {
                setTimeout( function () {
                    toastr.error(
                        "Academic Not Found",
                        "Error ", {
                            timeOut: 5000,
                        } );
                }, 500 );
                return;
            }
            if ( un_semester_label_id == '' ) {
                setTimeout( function () {
                    toastr.error(
                        "Semester Label Not Found",
                        "Error ", {
                            timeOut: 5000,
                        } );
                }, 500 );
                return;
            }

            var formData = {
                semester_id: semester_id,
                academic_id: academic_id,
                session_id: session_id,
                faculty_id: faculty_id,
                department_id: department_id,
                un_semester_label_id: un_semester_label_id,
            };

            // Get Student
            $.ajax( {
                type: "GET",
                data: formData,
                dataType: "json",
                url: url + "/university/" + "get-university-wise-student",
                beforeSend: function () {
                    $( '#select_un_student_loader' ).addClass( 'pre_loader' ).removeClass(
                        'loader' );
                },
                success: function ( data ) {
                    var a = "";
                    $.each( data, function ( i, item ) {
                        if ( item.length ) {
                            $( "#select_un_student" ).find( "option" ).not(
                                ":first" ).remove();
                            $( "#select_un_student_div ul" ).find( "li" ).not(
                                ":first" ).remove();

                            $.each( item, function ( i, students ) {
                                console.log( students );
                                $( "#select_un_student" ).append(
                                    $( "<option>", {
                                        value: students.student.id,
                                        text: students.student
                                            .full_name,
                                    } )
                                );

                                $( "#select_un_student_div ul" ).append(
                                    "<li data-value='" +
                                    students.student.id +
                                    "' class='option'>" +
                                    students.student.full_name +
                                    "</li>"
                                );
                            } );
                        } else {
                            $( "#select_un_student_div .current" ).html(
                                "SELECT STUDENT *" );
                            $( "#select_un_student" ).find( "option" ).not(
                                ":first" ).remove();
                            $( "#select_un_student_div ul" ).find( "li" ).not(
                                ":first" ).remove();
                        }
                    } );
                },
                error: function ( data ) {
                    console.log( "Error:", data );
                },
                complete: function () {
                    i--;
                    if ( i <= 0 ) {
                        $( '#select_un_student_loader' ).removeClass( 'pre_loader' )
                            .addClass( 'loader' );
                    }
                }
            } );
        } );
    } );

</script>
@endpush
@endif
