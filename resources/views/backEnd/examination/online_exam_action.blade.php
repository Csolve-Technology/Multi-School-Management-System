<x-drop-down>
    @php
        $is_set_online_exam_questions = isset($row->question_assignments_count)
            ? ((int) $row->question_assignments_count > 0)
            : DB::table('sm_online_exam_question_assigns')
                ->where('online_exam_id', $row->id)
                ->exists();
        $startTime = strtotime($row->date . ' ' . $row->start_time);
        $endTime = strtotime($row->date . ' ' . $row->end_time);
        $now = date('h:i:s');
        $now = strtotime('now');
        $actionPermissions = $actionPermissions ?? [
            'manage_question' => userPermission('manage_online_exam_question'),
            'marks_register' => userPermission('online_exam_marks_register'),
            'edit' => userPermission('online-exam-edit'),
            'delete' => userPermission(241),
            'view_question' => userPermission('online-exam-question-view'),
            'result' => userPermission('online_exam_result'),
            'add_time' => userPermission('online-exam-add-time'),
        ];
        $cityManaged = method_exists($row, 'isExternallyManaged') && $row->isExternallyManaged();
        $canAddTime = !$cityManaged
            && !empty($actionPermissions['add_time'])
            && app(\App\Services\OnlineExamTimeExtensionService::class)->canAddTime($row);
    @endphp
    @if ($cityManaged)
        <span class="dropdown-item text-muted">@lang(method_exists($row, 'isZoneExam') && $row->isZoneExam() ? 'exam.zone_exam_managed_by_zone' : 'exam.city_exam_managed_by_city')</span>
    @endif
    @if (!$cityManaged && $startTime < $now && $row->status == 1)
    @else
        @if (!$cityManaged && !empty($is_set_online_exam_questions))
            @if (!empty($actionPermissions['manage_question']))
                <a class="dropdown-item"
                    href="{{ route('manage_online_exam_question', [$row->id]) }}">@lang('exam.manage_question')</a>
            @endif
        @endif
    @endif

    @if ($startTime < $now && $row->status == 1)
        @if (!empty($actionPermissions['marks_register']))
            <a class="dropdown-item"
                href="{{ route('online_exam_marks_register', [$row->id]) }}">@lang('exam.marks_register')</a>
        @endif
    @endif

    @if (!$cityManaged && !($startTime < $now && $row->status == 1))
        @if (!empty($actionPermissions['edit']))
            <a class="dropdown-item"
                href="{{ route('online-exam-edit', $row->id) }}">@lang('common.edit')</a>
        @endif
        @if (!empty($actionPermissions['delete']))
            <a onclick="examDelete({{ $row->id }})"
                href="javascript:void(0)"
                class="dropdown-item ">@lang('common.delete')</a>
        @endif
    @endif
    @if (!empty($is_set_online_exam_questions))
        @if (!empty($actionPermissions['view_question']))
            <a class="dropdown-item"
                href="{{ route('online-exam-question-view', [$row->id]) }}">@lang('common.view_question')</a>
        @endif
    @endif
    @if ($row->end_date_time < date('Y-m-d H:i:s') && $row->status == 1)
        @if (!empty($actionPermissions['result']))
            <a class="dropdown-item"
                href="{{ route('online_exam_result', [$row->id]) }}">@lang('exam.result')</a>
        @endif
    @endif
    <!-- </div> -->
    @if (!$cityManaged && empty($is_set_online_exam_questions))
        @if (!empty($actionPermissions['manage_question']))
            <a href="{{ route('manage_online_exam_question', [$row->id]) }}" class="dropdown-item">
                @lang('exam.set_question')
            </a>
        @endif
    @elseif (!empty($is_set_online_exam_questions))
        @if (!$cityManaged && $row->status == 0)
            <a href="javascript:void(0)" class="dropdown-item publish-online-exam-btn"
               data-id="{{ $row->id }}"
               data-url="{{ route('online_exam_publish', [$row->id]) }}">
               @lang('exam.published_now')
            </a>
        @elseif ($row->status == 1)
            <a href="javascript:void(0)" class="dropdown-item view-online-exam-code-btn"
               data-id="{{ $row->id }}"
               data-url="{{ route('online_exam_code', [$row->id]) }}">
               @lang('exam.view_exam_code')
            </a>
        @endif
    @endif
    <a href="javascript:void(0)" class="dropdown-item copy-online-exam-link-btn"
       data-link="{{ $row->shareUrl() }}">
        @lang('exam.exam_share_link_copy')
    </a>
    @if (!empty($canAddTime))
        <a href="javascript:void(0)" class="dropdown-item online-exam-add-time-btn"
           data-id="{{ $row->id }}"
           data-title="{{ $row->title }}">
            @lang('exam.online_exam_add_time')
        </a>
    @endif
</x-drop-down>
