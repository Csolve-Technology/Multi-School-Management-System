@extends('backEnd.master')
@section('title')
    @lang('library.bulk_add_members')
@endsection
@section('mainContent')
    <section class="sms-breadcrumb mb-20">
        <div class="container-fluid">
            <div class="row justify-content-between">
                <h1>@lang('library.bulk_add_members')</h1>
                <div class="bc-pages">
                    <a href="{{ route('dashboard') }}">@lang('common.dashboard')</a>
                    <a href="#">@lang('library.library')</a>
                    <a href="{{ route('library-member') }}">@lang('library.add_member')</a>
                    <a href="#">@lang('library.bulk_add_members')</a>
                </div>
            </div>
        </div>
    </section>

    <section class="admin-visitor-area up_st_admin_visitor">
        <div class="container-fluid p-0">
            <div class="row mb-20">
                <div class="col-lg-12 text-right">
                    <a href="{{ route('library-member') }}" class="primary-btn small fix-gr-bg">
                        <span class="ti-arrow-left pr-2"></span>
                        @lang('library.add_member')
                    </a>
                </div>
            </div>

            <div class="row">
                <div class="col-lg-8 col-md-10">
                    <div class="white-box">
                        <div class="main-title">
                            <h3 class="mb-15">@lang('library.bulk_add_members')</h3>
                        </div>
                        <p class="mb-25">@lang('library.bulk_add_members_help')</p>

                        @if (userPermission('library-member-store'))
                            {{ Form::open([
                                'class' => 'form-horizontal',
                                'route' => 'library-member-bulk-store',
                                'method' => 'POST',
                                'id' => 'bulkLibraryMemberForm',
                            ]) }}

                            <div class="row">
                                <div class="col-lg-12 mb-25">
                                    <label class="primary_input_label" for="">
                                        @lang('common.class') <span class="text-danger">*</span>
                                    </label>
                                    <select multiple
                                        class="multypol_check_select active position-relative {{ $errors->has('class_ids') ? ' is-invalid' : '' }}"
                                        name="class_ids[]" id="bulk_class_ids" style="width:100%">
                                        @foreach ($classes as $class)
                                            <option value="{{ $class->id }}"
                                                {{ is_array(old('class_ids')) && in_array($class->id, old('class_ids')) ? 'selected' : '' }}>
                                                {{ $class->class_name }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @if ($errors->has('class_ids'))
                                        <span class="text-danger d-block mt-1">{{ $errors->first('class_ids') }}</span>
                                    @endif
                                </div>

                                <div class="col-lg-12 mb-25" id="bulk_sections_wrap">
                                    <label class="primary_input_label" for="">
                                        @lang('common.section')
                                        <small class="text-muted">(@lang('library.all_sections_if_empty'))</small>
                                    </label>
                                    <select multiple
                                        class="multypol_check_select active position-relative"
                                        name="section_ids[]" id="bulk_section_ids" style="width:100%">
                                    </select>
                                    <div class="pull-right loader loader_style" id="bulk_section_loader" style="display:none;">
                                        <img class="loader_img_style" src="{{ asset('public/backEnd/img/demo_wait.gif') }}"
                                            alt="loader">
                                    </div>
                                </div>
                            </div>

                            <input type="hidden" id="url" value="{{ URL::to('/') }}">

                            <div class="row mt-30">
                                <div class="col-lg-12 text-center">
                                    <button type="button" class="primary-btn fix-gr-bg submit"
                                        data-toggle="modal" data-target="#bulkLibraryMemberConfirmModal">
                                        <span class="ti-check"></span>
                                        @lang('library.register_students_as_members')
                                    </button>
                                </div>
                            </div>

                            {{ Form::close() }}
                        @else
                            <div class="alert alert-warning mb-0">You have no permission to add library members.</div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </section>

    <div class="modal fade admin-query" id="bulkLibraryMemberConfirmModal">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title">@lang('library.bulk_add_members')</h4>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="text-center">
                        <h4>@lang('library.bulk_add_confirm')</h4>
                    </div>
                    <div class="mt-40 d-flex justify-content-between">
                        <button type="button" class="primary-btn tr-bg" data-dismiss="modal">
                            @lang('common.cancel')
                        </button>
                        <button type="button" class="primary-btn fix-gr-bg" id="bulkLibraryMemberConfirmBtn">
                            @lang('common.yes')
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@include('backEnd.partials.multi_select_js')

@push('script')
    <script>
        (function() {
            var url = $('#url').val();

            function reinitMultiselect($el) {
                if (!$el.length || typeof $el.multiselect !== 'function') {
                    return;
                }
                try {
                    $el.multiselect('unload');
                } catch (e) {}
                $el.multiselect({
                    columns: 1,
                    placeholder: 'Select',
                    search: true,
                    searchOptions: { default: 'Select' },
                    selectAll: true
                });
            }

            function loadSectionsForClasses() {
                var classIds = $('#bulk_class_ids').val() || [];
                var $section = $('#bulk_section_ids');
                $section.empty();

                if (classIds.length === 0) {
                    reinitMultiselect($section);
                    return;
                }

                $('#bulk_section_loader').show();

                var requests = classIds.map(function(classId) {
                    return $.ajax({
                        type: 'GET',
                        dataType: 'json',
                        url: url + '/ajaxSectionStudent',
                        data: { id: classId }
                    });
                });

                $.when.apply($, requests).done(function() {
                    var responses = requests.length === 1 ? [arguments] : arguments;
                    var seen = {};
                    var options = [];

                    for (var i = 0; i < responses.length; i++) {
                        var data = responses[i][0];
                        var sections = Array.isArray(data) ? (data[0] || data) : [];
                        if (!Array.isArray(sections)) {
                            continue;
                        }
                        sections.forEach(function(sec) {
                            if (!sec || !sec.id || seen[sec.id]) {
                                return;
                            }
                            seen[sec.id] = true;
                            options.push(sec);
                        });
                    }

                    options.sort(function(a, b) {
                        return String(a.section_name).localeCompare(String(b.section_name));
                    });

                    options.forEach(function(sec) {
                        $section.append(
                            $('<option></option>').attr('value', sec.id).text(sec.section_name)
                        );
                    });

                    reinitMultiselect($section);
                    $('#bulk_section_loader').hide();
                }).fail(function() {
                    reinitMultiselect($section);
                    $('#bulk_section_loader').hide();
                });
            }

            $(document).on('change', '#bulk_class_ids', loadSectionsForClasses);

            $(document).on('click', '#bulkLibraryMemberConfirmBtn', function() {
                var $form = $('#bulkLibraryMemberForm');
                if (!$form.length) {
                    return;
                }
                $('#bulkLibraryMemberConfirmModal').modal('hide');
                $form.trigger('submit');
            });
        })();
    </script>
@endpush
