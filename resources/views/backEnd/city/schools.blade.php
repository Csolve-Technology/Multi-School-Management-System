@extends('backEnd.master')
@section('title')
    City Schools
@endsection
@section('mainContent')
    <section class="sms-breadcrumb mb-20">
        <div class="container-fluid">
            <div class="row">
                <div class="col-lg-6"><h1>City schools</h1></div>
                <div class="col-lg-6 text-right mt-10">
                    <a href="{{ route('city.dashboard') }}" class="primary-btn small fix-gr-bg">Dashboard</a>
                    @if(!empty($canOnboard) && userPermission('city.schools.onboard'))
                        <a href="{{ route('city.schools.onboard') }}" class="primary-btn small fix-gr-bg">Add school</a>
                    @endif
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
                                <th>Name</th>
                                <th>Domain</th>
                                <th>Organization</th>
                                <th>Email</th>
                                <th>Status</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($schools as $school)
                                <tr>
                                    <td>{{ $school->school_name }}</td>
                                    <td>{{ $school->domain }}</td>
                                    <td>{{ optional($school->organization)->name }}</td>
                                    <td>{{ $school->email }}</td>
                                    <td>{{ $school->active_status == 1 ? 'Active' : 'Inactive' }}</td>
                                    <td>
                                        <a href="{{ route('city.schools.show', $school->id) }}" class="primary-btn small fix-gr-bg">Details</a>
                                        @if(!empty($canManage) && userPermission('city.schools.configure') && (int)$school->id !== cityPlatformSchoolId())
                                            <a href="{{ route('city.schools.configure', $school->id) }}" class="primary-btn small tr-bg">Edit</a>
                                        @endif
                                        @if(!empty($canManage) && userPermission('city.schools.destroy') && (int)$school->id !== cityPlatformSchoolId() && (int)$school->id !== cityTemplateSchoolId())
                                            <a href="{{ route('city.schools.show', $school->id) }}#delete-school" class="primary-btn small bg-danger text-white">Delete</a>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6">No schools assigned to your organization yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>
@endsection
