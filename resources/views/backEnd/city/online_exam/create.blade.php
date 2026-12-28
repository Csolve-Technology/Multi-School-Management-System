@extends('backEnd.master')
@section('title')
    @lang('exam.city_online_exam')
@endsection
@section('mainContent')
    <style>
        .city-exam-school .ms-options-wrap,
        .city-exam-school .ms-options-wrap > button {
            width: 100%;
        }
    </style>
    <section class="sms-breadcrumb mb-20">
        <div class="container-fluid">
            <div class="row justify-content-between">
                <h1>@lang('exam.city_online_exam')</h1>
                <div class="bc-pages">
                    <a href="{{ route('city.dashboard') }}">@lang('common.dashboard')</a>
                    <a href="{{ route('city.online-exam') }}">@lang('exam.city_online_exam')</a>
                    <a href="{{ route('city.online-exam.create') }}">@lang('exam.add_online_exam')</a>
                </div>
            </div>
        </div>
    </section>
    <section class="admin-visitor-area">
        <div class="container-fluid p-0">
            <div class="white-box">
                <p class="mb-20">@lang('exam.city_online_exam_hint')</p>
                <form method="POST" action="{{ route('city.online-exam.store') }}">
                    @csrf
                    <input type="hidden" name="security_settings_present" value="1">
                    <div class="row">
                        <div class="col-lg-6">
                            <div class="primary_input mb-20">
                                <label class="primary_input_label" for="title">@lang('exam.title')</label>
                                <input class="primary_input_field" type="text" name="title" id="title" value="{{ old('title') }}" required>
                            </div>
                        </div>
                        <div class="col-lg-3">
                            <div class="primary_input mb-20">
                                <label class="primary_input_label" for="date">@lang('common.date')</label>
                                <input class="primary_input_field" type="date" name="date" id="date" value="{{ old('date', date('Y-m-d')) }}" required>
                            </div>
                        </div>
                        <div class="col-lg-3">
                            <div class="primary_input mb-20">
                                <label class="primary_input_label" for="end_date">@lang('exam.end_date')</label>
                                <input class="primary_input_field" type="date" name="end_date" id="end_date" value="{{ old('end_date', date('Y-m-d')) }}">
                            </div>
                        </div>
                        <div class="col-lg-3">
                            <div class="primary_input mb-20">
                                <label class="primary_input_label" for="start_time">@lang('exam.start_time')</label>
                                <input class="primary_input_field" type="time" name="start_time" id="start_time" value="{{ old('start_time', date('H:i')) }}" required>
                            </div>
                        </div>
                        <div class="col-lg-3">
                            <div class="primary_input mb-20">
                                <label class="primary_input_label" for="end_time">@lang('exam.end_time')</label>
                                <input class="primary_input_field" type="time" name="end_time" id="end_time" value="{{ old('end_time', date('H:i')) }}" required>
                            </div>
                        </div>
                        <div class="col-lg-3">
                            <div class="primary_input mb-20">
                                <label class="primary_input_label" for="percentage">@lang('exam.passing_percentage')</label>
                                <input class="primary_input_field" type="number" name="percentage" id="percentage" value="{{ old('percentage', 50) }}" required>
                            </div>
                        </div>
                        <div class="col-lg-12">
                            <div class="primary_input mb-20">
                                <label class="primary_input_label" for="instruction">@lang('exam.instruction')</label>
                                <textarea class="primary_input_field" name="instruction" id="instruction">{{ old('instruction') }}</textarea>
                            </div>
                        </div>
                        <div class="col-lg-12 mb-15">
                            <input type="checkbox" class="common-checkbox" name="auto_mark" id="auto_mark" value="1" {{ old('auto_mark') ? 'checked' : '' }}>
                            <label for="auto_mark">@lang('exam.auto_mark_register')</label>
                        </div>
                    </div>

                    @include('backEnd.examination.partials.online_exam_security_settings')

                    <h4 class="mt-30 mb-15">@lang('exam.city_online_exam_schools')</h4>
                    @foreach ($schools as $school)
                        <div class="border rounded p-3 mb-15 city-exam-school" data-school="{{ $school->id }}">
                            <div class="primary_input mb-10">
                                <input type="checkbox" class="common-checkbox city-exam-school-toggle" name="school_ids[]" id="school_{{ $school->id }}" value="{{ $school->id }}">
                                <label for="school_{{ $school->id }}">{{ $school->school_name }}</label>
                            </div>
                            <div class="row city-exam-school-fields" hidden>
                                <div class="col-lg-4">
                                    <label>@lang('common.class')</label>
                                    <select class="primary_select form-control city-exam-class" name="class_id[{{ $school->id }}]">
                                        <option value="">@lang('common.select_class')</option>
                                    </select>
                                </div>
                                <div class="col-lg-4">
                                    <label>@lang('common.subject')</label>
                                    <select class="primary_select form-control city-exam-subject" name="subject_id[{{ $school->id }}]">
                                        <option value="">@lang('common.select_subjects')</option>
                                    </select>
                                </div>
                                <div class="col-lg-4">
                                    <label>@lang('common.section')</label>
                                    <select multiple class="multypol_check_select active position-relative city-exam-section" name="section_ids[{{ $school->id }}][]" data-placeholder="@lang('common.select_section')"></select>
                                </div>
                                <div class="col-lg-12">
                                    <small class="text-danger city-exam-school-error" hidden></small>
                                </div>
                            </div>
                        </div>
                    @endforeach

                    <div class="text-center mt-30">
                        <button type="submit" class="primary-btn fix-gr-bg">@lang('exam.save_online_exam')</button>
                    </div>
                </form>
            </div>
        </div>
    </section>
@endsection
@include('backEnd.partials.multi_select_js')
@push('script')
<script>
    (function () {
        var schoolsBase = @json(url('city/online-exam/schools'));

        function refreshSelect(select) {
            if (window.jQuery && jQuery.fn.niceSelect) {
                jQuery(select).niceSelect('update');
            }
        }

        function fillSelect(select, rows, labelKey, selectedAll, placeholder) {
            select.innerHTML = '';
            if (placeholder) {
                var empty = document.createElement('option');
                empty.value = '';
                empty.textContent = placeholder;
                select.appendChild(empty);
            }
            (rows || []).forEach(function (row) {
                var option = document.createElement('option');
                option.value = row.id;
                option.textContent = row[labelKey];
                option.selected = !!selectedAll;
                select.appendChild(option);
            });
            refreshSelect(select);
        }

        function setError(card, message) {
            var error = card.querySelector('.city-exam-school-error');
            if (!error) {
                return;
            }
            error.hidden = !message;
            error.textContent = message || '';
        }

        function loadJson(url) {
            return fetch(url, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin'
            }).then(function (response) {
                if (!response.ok) {
                    throw new Error('Unable to load school options.');
                }
                return response.json();
            }).then(function (rows) {
                return Array.isArray(rows) ? rows : [];
            });
        }

        function refreshSections(select) {
            if (!window.jQuery || !jQuery.fn.multiselect) {
                return;
            }
            var $select = jQuery(select);
            if ($select.hasClass('jqmsLoaded')) {
                $select.multiselect('reload');
                return;
            }
            $select.multiselect({
                columns: 1,
                placeholder: @json(__('common.select_section')),
                search: true,
                searchOptions: { default: @json(__('common.select_section')) },
                selectAll: true
            });
        }

        function fillSections(select, rows) {
            select.innerHTML = '';
            (rows || []).forEach(function (row) {
                var option = document.createElement('option');
                option.value = row.id;
                option.textContent = row.section_name;
                select.appendChild(option);
            });
            refreshSections(select);
        }

        function loadClassOptions(card) {
            var schoolId = card.getAttribute('data-school');
            var classId = card.querySelector('.city-exam-class').value;
            var subjectSelect = card.querySelector('.city-exam-subject');
            var sectionSelect = card.querySelector('.city-exam-section');
            fillSelect(subjectSelect, [], 'subject_name', false, @json(__('common.select_subjects')));
            fillSections(sectionSelect, []);
            if (!classId) {
                return;
            }
            loadJson(schoolsBase + '/' + schoolId + '/classes/' + classId + '/subjects')
                .then(function (rows) {
                    fillSelect(subjectSelect, rows, 'subject_name', false, @json(__('common.select_subjects')));
                    if (!rows.length) {
                        setError(card, 'This class has no assigned subjects.');
                    } else {
                        setError(card, '');
                    }
                })
                .catch(function () {
                    setError(card, 'Unable to load subjects for this school.');
                });
        }

        function loadSectionOptions(card) {
            var schoolId = card.getAttribute('data-school');
            var classId = card.querySelector('.city-exam-class').value;
            var subjectId = card.querySelector('.city-exam-subject').value;
            var sectionSelect = card.querySelector('.city-exam-section');
            fillSections(sectionSelect, []);
            if (!classId || !subjectId) {
                return;
            }
            loadJson(schoolsBase + '/' + schoolId + '/classes/' + classId + '/sections?subject_id=' + encodeURIComponent(subjectId))
                .then(function (rows) {
                    fillSections(sectionSelect, rows);
                    if (!rows.length) {
                        setError(card, 'This subject has no assigned sections.');
                    } else {
                        setError(card, '');
                    }
                })
                .catch(function () {
                    setError(card, 'Unable to load sections for this school.');
                });
        }

        function loadSchool(card) {
            var schoolId = card.getAttribute('data-school');
            var classSelect = card.querySelector('.city-exam-class');
            setError(card, '');
            loadJson(schoolsBase + '/' + schoolId + '/classes')
                .then(function (rows) {
                    fillSelect(classSelect, rows, 'class_name', false, @json(__('common.select_class')));
                    if (!rows.length) {
                        setError(card, 'This school has no active classes.');
                        fillSelect(card.querySelector('.city-exam-subject'), [], 'subject_name', false, @json(__('common.select_subjects')));
                        fillSections(card.querySelector('.city-exam-section'), []);
                        return;
                    }
                    classSelect.value = String(rows[0].id);
                    refreshSelect(classSelect);
                    loadClassOptions(card);
                })
                .catch(function () {
                    setError(card, 'Unable to load classes for this school.');
                });
        }

        document.querySelectorAll('.city-exam-school-toggle').forEach(function (toggle) {
            toggle.addEventListener('change', function () {
                var card = toggle.closest('.city-exam-school');
                var fields = card.querySelector('.city-exam-school-fields');
                fields.hidden = !toggle.checked;
                if (toggle.checked) {
                    loadSchool(card);
                    refreshSections(card.querySelector('.city-exam-section'));
                }
            });
        });

        if (window.jQuery) {
            jQuery(document).on('change', '.city-exam-class', function () {
                loadClassOptions(this.closest('.city-exam-school'));
            });
            jQuery(document).on('change', '.city-exam-subject', function () {
                loadSectionOptions(this.closest('.city-exam-school'));
            });
        } else {
            document.querySelectorAll('.city-exam-class').forEach(function (classSelect) {
                classSelect.addEventListener('change', function () {
                    loadClassOptions(classSelect.closest('.city-exam-school'));
                });
            });
            document.querySelectorAll('.city-exam-subject').forEach(function (subjectSelect) {
                subjectSelect.addEventListener('change', function () {
                    loadSectionOptions(subjectSelect.closest('.city-exam-school'));
                });
            });
        }
    })();
</script>
@endpush
