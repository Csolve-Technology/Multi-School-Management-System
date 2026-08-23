@extends('backEnd.master')
@section('title')
    Configure {{ $school->school_name }}
@endsection
@section('mainContent')
    <section class="sms-breadcrumb mb-20">
        <div class="container-fluid">
            <div class="row">
                <div class="col-lg-6"><h1>Configure school</h1></div>
                <div class="col-lg-6 text-right mt-10">
                    <a href="{{ route('city.schools.show', $school->id) }}" class="primary-btn small fix-gr-bg">Details</a>
                    <a href="{{ route('city.schools') }}" class="primary-btn small fix-gr-bg">Schools</a>
                </div>
            </div>
        </div>
    </section>
    <section class="admin-visitor-area">
        <div class="container-fluid p-0">
            <div class="white-box">
                @if($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                <p class="mb-20">Updates this school’s identity only. Students, fees and exams are not edited here — use break-glass for operational screens.</p>
                <form method="POST" action="{{ route('city.schools.configure.update', $school->id) }}">
                    @csrf
                    <div class="row">
                        <div class="col-lg-6 mb-20">
                            <div class="primary_input">
                                <label class="primary_input_label">School name <span class="text-danger">*</span></label>
                                <input class="primary-input form-control" type="text" name="school_name" value="{{ old('school_name', $school->school_name) }}" required maxlength="200">
                            </div>
                        </div>
                        <div class="col-lg-6 mb-20">
                            <div class="primary_input">
                                <label class="primary_input_label">Domain key <span class="text-danger">*</span></label>
                                <input class="primary-input form-control" type="text" name="domain" value="{{ old('domain', $school->domain) }}" required maxlength="191">
                            </div>
                        </div>
                        <div class="col-lg-6 mb-20">
                            <div class="primary_input">
                                <label class="primary_input_label">Phone</label>
                                <input class="primary-input form-control" type="text" name="phone" value="{{ old('phone', $school->phone) }}" maxlength="40">
                            </div>
                        </div>
                        <div class="col-lg-6 mb-20">
                            <div class="primary_input">
                                <label class="primary_input_label">Address</label>
                                <input class="primary-input form-control" type="text" name="address" value="{{ old('address', $school->address) }}" maxlength="500">
                            </div>
                        </div>
                        <div class="col-lg-6 mb-20">
                            <div class="primary_input">
                                <label class="primary_input_label">Status</label>
                                <select class="primary-input form-control" name="active_status" required>
                                    <option value="1" {{ (string)old('active_status', $school->active_status) === '1' ? 'selected' : '' }}>Active</option>
                                    <option value="0" {{ (string)old('active_status', $school->active_status) === '0' ? 'selected' : '' }}>Inactive</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <button type="submit" class="primary-btn fix-gr-bg">Save</button>
                </form>
            </div>
        </div>
    </section>
@endsection
