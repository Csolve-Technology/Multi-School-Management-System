@extends('backEnd.master')
@section('title')
    City Education Office
@endsection
@section('mainContent')
    <section class="sms-breadcrumb mb-20">
        <div class="container-fluid">
            <div class="row">
                <div class="col-lg-6">
                    <h1>City Education Office Dashboard</h1>
                </div>
                <div class="col-lg-6 text-right mt-10">
                    <a href="{{ route('city.schools') }}" class="primary-btn small fix-gr-bg">Schools</a>
                    <a href="{{ route('city.export', ['date' => $date]) }}" class="primary-btn small fix-gr-bg">Export CSV</a>
                    <a href="{{ route('city.audit') }}" class="primary-btn small fix-gr-bg">Break-glass audit</a>
                </div>
            </div>
        </div>
    </section>

    @if($breakGlass)
        <div class="alert alert-warning">
            Active break-glass on <strong>{{ optional($breakGlass->school)->school_name }}</strong>
            (expires {{ optional($breakGlass->expires_at)->format('Y-m-d H:i') }}).
            <a href="{{ route('city.exit-school') }}">Exit to City Office</a>
        </div>
    @endif

    <section class="admin-visitor-area">
        <div class="container-fluid p-0">
            <div class="row">
                <div class="col-lg-3 col-md-6 mb-20">
                    <div class="white-box text-center">
                        <h3>{{ $totals['schools'] }}</h3>
                        <p>Schools</p>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6 mb-20">
                    <div class="white-box text-center">
                        <h3>{{ $totals['students_active'] }}</h3>
                        <p>Active students</p>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6 mb-20">
                    <div class="white-box text-center">
                        <h3>{{ $totals['staff_total'] }}</h3>
                        <p>Staff</p>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6 mb-20">
                    <div class="white-box text-center">
                        <h3>{{ $totals['attendance_rate'] !== null ? $totals['attendance_rate'].'%' : '—' }}</h3>
                        <p>Attendance ({{ $date }})</p>
                    </div>
                </div>
            </div>

            <div class="row mt-20">
                <div class="col-lg-12">
                    <div class="white-box">
                        <h4 class="mb-20">School comparison (metrics date: {{ $date }})</h4>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>School</th>
                                        <th>Students</th>
                                        <th>Staff</th>
                                        <th>Classes</th>
                                        <th>Attendance</th>
                                        <th>Fees collected</th>
                                        <th>Break-glass</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($metrics as $m)
                                        <tr>
                                            <td>{{ optional($m->school)->school_name }}</td>
                                            <td>{{ $m->students_active }} / {{ $m->students_total }}</td>
                                            <td>{{ $m->staff_total }}</td>
                                            <td>{{ $m->classes_total }}</td>
                                            <td>
                                                @if($m->attendance_total)
                                                    {{ $m->attendance_present }}/{{ $m->attendance_total }}
                                                    ({{ $m->attendanceRate() }}%)
                                                @else
                                                    —
                                                @endif
                                            </td>
                                            <td>{{ number_format($m->fees_collected, 2) }}</td>
                                            <td>
                                                <button type="button" class="primary-btn small fix-gr-bg"
                                                    data-toggle="modal"
                                                    data-target="#breakGlassModal{{ $m->school_id }}">Enter</button>

                                                <div class="modal fade" id="breakGlassModal{{ $m->school_id }}" tabindex="-1">
                                                    <div class="modal-dialog modal-dialog-centered">
                                                        <div class="modal-content">
                                                            <form method="POST" action="{{ route('city.enter-school', $m->school_id) }}">
                                                                @csrf
                                                                <div class="modal-header">
                                                                    <h5 class="modal-title">Break-glass: {{ optional($m->school)->school_name }}</h5>
                                                                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                                                                </div>
                                                                <div class="modal-body">
                                                                    <p>This action is audited. Provide a reason (min 10 characters).</p>
                                                                    <textarea name="reason" class="form-control" rows="3" required minlength="10"></textarea>
                                                                </div>
                                                                <div class="modal-footer">
                                                                    <button type="button" class="primary-btn tr-bg" data-dismiss="modal">Cancel</button>
                                                                    <button type="submit" class="primary-btn fix-gr-bg">Start session</button>
                                                                </div>
                                                            </form>
                                                        </div>
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="7">
                                                No metrics yet. Run:
                                                <code>php artisan city:aggregate-metrics</code>
                                                after schools are onboarded.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
