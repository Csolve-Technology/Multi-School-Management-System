@extends('backEnd.master')
@section('title')
@lang('library.member_list')
@endsection
@section('mainContent')
<section class="sms-breadcrumb mb-20">
  <div class="container-fluid">
    <div class="row justify-content-between">
      <h1>@lang('library.issue_books')</h1>
      <div class="bc-pages">
        <a href="{{route('dashboard')}}">@lang('common.dashboard')</a>
        <a href="#">@lang('library.library')</a>
        <a href="#">@lang('library.issue_books')</a>
      </div>
    </div>
  </div>
</section>
<section class="admin-visitor-area up_admin_visitor">
  <div class="container-fluid p-0">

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

          {{ Form::open(['class' => 'form-horizontal', 'method' => 'GET', 'route' => 'member-list']) }}
          <div class="row">
            <input type="hidden" name="url" id="url" value="{{ URL::to('/') }}">

            @include('backEnd.common.search_criteria', [
                'div' => 'col-lg-3',
                'required' => [],
                'visiable' => ['class', 'section'],
                'selected' => [
                    'class_id' => $class_id ?? null,
                    'section_id' => $section_id ?? null,
                ],
            ])

            <div class="col-lg-3">
              <div class="primary_input">
                <label class="primary_input_label" for="">@lang('student.search_by_name')</label>
                <input class="primary_input_field" type="text" name="name"
                  value="{{ isset($name) ? $name : '' }}"
                  placeholder="@lang('student.search_by_name')">
              </div>
            </div>

            <div class="col-lg-12 mt-20 text-right">
              <a href="{{ route('member-list') }}" class="primary-btn small tr-bg mr-10">
                @lang('common.cancel')
              </a>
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

    <div class="white-box mt-40">
      <div class="row">
        <div class="col-lg-12">
          @include('backEnd.partials.alertMessage')
          <div class="row">
            <div class="col-lg-4 no-gutters">
              <div class="main-title">
                <h3 class="mb-15">@lang('library.members')</h3>
              </div>
            </div>
          </div>
          <div class="row">
           <div class="col-lg-12">
            @if(empty($hasFilter))
              <div class="alert alert-info mb-0">
                @lang('library.member_list_search_hint')
              </div>
            @else
            <x-table>
            <table id="table_id" class="table" cellspacing="0" width="100%">
              <thead>
                <tr>
                  <th width="12%">@lang('library.member_id')</th>
                  <th width="18%">@lang('library.full_name')</th>
                  <th width="12%">@lang('library.member_type')</th>
                  <th width="12%">@lang('common.class')</th>
                  <th width="10%">@lang('common.section')</th>
                  <th width="12%">@lang('common.phone')</th>
                  <th width="12%">@lang('common.email')</th>
                  <th width="12%">@lang('common.action')</th>
                </tr>
              </thead>

              <tbody>
                 @forelse($activeMembers as $value)
                <tr>
                  <td>{{$value->member_ud_id}}</td>

                  <td>

                    @if($value->member_type == '2')
                        {{$value->studentDetails != ""? $value->studentDetails->full_name:''}}
                    @elseif($value->member_type == '3')

                        {{$value->parentsDetails != ""? $value->parentsDetails->fathers_name ? $value->parentsDetails->fathers_name : $value->parentsDetails->guardians_name  :'No Name'}}
                    @else
                        {{$value->staffDetails != ""? $value->staffDetails->full_name:''}}
                    @endif

                  </td>

                  <td>{{@$value->memberTypes->name}}</td>
                  <td>
                    @if($value->member_type == '2')
                      {{ @$value->studentDetails->studentRecord->class->class_name }}
                    @else
                      —
                    @endif
                  </td>
                  <td>
                    @if($value->member_type == '2')
                      {{ @$value->studentDetails->studentRecord->section->section_name }}
                    @else
                      —
                    @endif
                  </td>
                  <td>
                    @if($value->member_type == '2')
                        {{$value->studentDetails != ""? $value->studentDetails->mobile:''}}
                    @elseif($value->member_type == '3')
                        {{$value->parentsDetails != ""? $value->parentsDetails->fathers_mobile:''}}
                    @else
                        {{$value->staffDetails != ""? $value->staffDetails->mobile:''}}
                    @endif

                    </td>
                  <td>
                    @if($value->member_type == '2')
                        {{$value->studentDetails != ""? $value->studentDetails->email:''}}
                    @elseif($value->member_type == '3')
                        {{$value->parentsDetails != ""? $value->parentsDetails->guardians_email:''}}
                    @else
                        {{$value->staffDetails != ""? $value->staffDetails->email:''}}
                    @endif
                  </td>
                  <td>
                      <a class="primary-btn fix-gr-bg nowrap" href="{{route('issue-books',[@$value->member_type,@$value->student_staff_id])}}">@lang('library.issue_return_Book')</a>
                  </td>
                    </tr>
                    @empty
                    <tr>
                      <td colspan="8" class="text-center">@lang('common.no_data_available_in_table')</td>
                    </tr>
                    @endforelse
                  </tbody>
                </table>
              </x-table>
            @endif
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>
  @endsection
  @include('backEnd.partials.data_table_js')
