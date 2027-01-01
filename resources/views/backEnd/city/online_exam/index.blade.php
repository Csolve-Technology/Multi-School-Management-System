@extends('backEnd.master')
@section('title')
    @lang('exam.city_online_exam')
@endsection
@section('mainContent')
    <section class="sms-breadcrumb mb-20">
        <div class="container-fluid">
            <div class="row justify-content-between">
                <h1>@lang('exam.city_online_exam')</h1>
                <div class="bc-pages">
                    <a href="{{ route('city.dashboard') }}">@lang('common.dashboard')</a>
                    <a href="{{ route('city.online-exam') }}">@lang('exam.city_online_exam')</a>
                </div>
            </div>
        </div>
    </section>
    <section class="admin-visitor-area">
        <div class="container-fluid p-0">
            <div class="row mb-20">
                <div class="col-lg-8">
                    <p>@lang('exam.city_online_exam_hint')</p>
                </div>
                <div class="col-lg-4 text-right">
                    <a href="{{ route('city.online-exam.create') }}" class="primary-btn fix-gr-bg">@lang('exam.add_online_exam')</a>
                </div>
            </div>
            <div class="white-box">
                <table class="table school-table-style" cellspacing="0" width="100%">
                    <thead>
                        <tr>
                            <th>@lang('exam.title')</th>
                            <th>@lang('common.date')</th>
                            <th>@lang('exam.city_online_exam_schools')</th>
                            <th>@lang('common.status')</th>
                            <th>@lang('common.action')</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($exams as $exam)
                            <tr>
                                <td>{{ $exam->title }}</td>
                                <td>{{ $exam->date }}</td>
                                <td>{{ $exam->targets->pluck('school.school_name')->filter()->implode(', ') }}</td>
                                <td>{{ (int) $exam->status === 1 ? __('exam.published') : __('common.pending') }}</td>
                                <td>
                                    <a href="{{ route('city.online-exam.show', $exam->id) }}" class="primary-btn small fix-gr-bg">@lang('common.view')</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center">No data found</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if (!empty($zoneExams) && count($zoneExams))
                <div class="white-box mt-20">
                    <h3 class="mb-15">@lang('exam.exam_scope_zone')</h3>
                    <p>@lang('exam.zone_exam_managed_by_zone')</p>
                    <table class="table school-table-style" cellspacing="0" width="100%">
                        <thead>
                            <tr>
                                <th>@lang('exam.title')</th>
                                <th>@lang('exam.city_online_exam_schools')</th>
                                <th>@lang('common.status')</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($zoneExams as $exam)
                                <tr>
                                    <td>{{ $exam->title }}</td>
                                    <td>{{ $exam->schools }}</td>
                                    <td>{{ (int) $exam->status === 1 ? __('exam.published') : __('common.pending') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </section>
@endsection
