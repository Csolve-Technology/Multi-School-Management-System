@extends('backEnd.master')
@section('title')
    Break-glass audit
@endsection
@section('mainContent')
    <section class="sms-breadcrumb mb-20">
        <div class="container-fluid">
            <div class="row">
                <div class="col-lg-6"><h1>Break-glass audit log</h1></div>
                <div class="col-lg-6 text-right mt-10">
                    <a href="{{ route('city.dashboard') }}" class="primary-btn small fix-gr-bg">Dashboard</a>
                </div>
            </div>
        </div>
    </section>
    <section class="admin-visitor-area">
        <div class="container-fluid p-0">
            <div class="white-box">
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Started</th>
                                <th>Ended</th>
                                <th>Officer</th>
                                <th>School</th>
                                <th>Mode</th>
                                <th>Reason</th>
                                <th>Writes</th>
                                <th>IP</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($logs as $log)
                                <tr>
                                    <td>{{ optional($log->started_at)->format('Y-m-d H:i') }}</td>
                                    <td>{{ optional($log->ended_at)->format('Y-m-d H:i') ?: '—' }}</td>
                                    <td>{{ optional($log->cityUser)->full_name }}</td>
                                    <td>{{ optional($log->school)->school_name }}</td>
                                    <td>{{ $log->allowsWrite() ? 'Write' : 'Read-only' }}</td>
                                    <td>{{ $log->reason }}</td>
                                    <td>{{ $log->actions_count ?? 0 }}</td>
                                    <td>{{ $log->ip }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="8">No break-glass events yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="mt-20">{{ $logs->links() }}</div>
            </div>

            <div class="white-box mt-20">
                <h4 class="mb-20">Onboard / configure log</h4>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>When</th>
                                <th>Officer</th>
                                <th>Action</th>
                                <th>School</th>
                                <th>Summary</th>
                                <th>IP</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($adminLogs ?? [] as $row)
                                <tr>
                                    <td>{{ optional($row->created_at)->format('Y-m-d H:i') }}</td>
                                    <td>{{ optional($row->actor)->full_name }}</td>
                                    <td>{{ $row->action }}</td>
                                    <td>{{ optional($row->school)->school_name ?: '—' }}</td>
                                    <td>{{ $row->payload_summary }}</td>
                                    <td>{{ $row->ip }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="6">No onboard or configure events yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>
@endsection
