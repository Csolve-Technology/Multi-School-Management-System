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
                                <th>Reason</th>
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
                                    <td>{{ $log->reason }}</td>
                                    <td>{{ $log->ip }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="6">No break-glass events yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="mt-20">{{ $logs->links() }}</div>
            </div>
        </div>
    </section>
@endsection
