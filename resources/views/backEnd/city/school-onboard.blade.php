@extends('backEnd.master')
@section('title')
    Onboard school
@endsection
@section('mainContent')
    <section class="sms-breadcrumb mb-20">
        <div class="container-fluid">
            <div class="row">
                <div class="col-lg-6"><h1>Onboard school</h1></div>
                <div class="col-lg-6 text-right mt-10">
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
                <p class="mb-20">Creates an independent school tenant (settings, admin login, permissions). Academic data is not copied. Same steps as <code>php artisan city:onboard-school</code>.</p>
                <form method="POST" action="{{ route('city.schools.onboard.store') }}">
                    @csrf
                    <div class="row">
                        <div class="col-lg-6 mb-20">
                            <div class="primary_input">
                                <label class="primary_input_label">School name <span class="text-danger">*</span></label>
                                <input class="primary-input form-control" type="text" name="name" value="{{ old('name') }}" required maxlength="200">
                            </div>
                        </div>
                        <div class="col-lg-6 mb-20">
                            <div class="primary_input">
                                <label class="primary_input_label">Domain key <span class="text-danger">*</span></label>
                                <input class="primary-input form-control" type="text" name="domain" value="{{ old('domain') }}" required maxlength="191" placeholder="addisketema">
                                <small>Letters and numbers only. Used as the subdomain when DNS is ready.</small>
                            </div>
                        </div>
                        <div class="col-lg-6 mb-20">
                            <div class="primary_input">
                                <label class="primary_input_label">School admin email <span class="text-danger">*</span></label>
                                <input class="primary-input form-control" type="email" name="email" value="{{ old('email') }}" required maxlength="191">
                            </div>
                        </div>
                        <div class="col-lg-3 mb-20">
                            <div class="primary_input">
                                <label class="primary_input_label">Admin password <span class="text-danger">*</span></label>
                                <input class="primary-input form-control" type="password" name="password" required minlength="8">
                            </div>
                        </div>
                        <div class="col-lg-3 mb-20">
                            <div class="primary_input">
                                <label class="primary_input_label">Confirm password <span class="text-danger">*</span></label>
                                <input class="primary-input form-control" type="password" name="password_confirmation" required minlength="8">
                            </div>
                        </div>
                        <div class="col-lg-6 mb-20">
                            <div class="primary_input">
                                <label class="primary_input_label">Phone</label>
                                <input class="primary-input form-control" type="text" name="phone" value="{{ old('phone') }}" maxlength="40">
                            </div>
                        </div>
                        <div class="col-lg-6 mb-20">
                            <div class="primary_input">
                                <label class="primary_input_label">Address</label>
                                <input class="primary-input form-control" type="text" name="address" value="{{ old('address') }}" maxlength="500">
                            </div>
                        </div>
                        <div class="col-lg-4 mb-20">
                            <div class="primary_input">
                                <label class="primary_input_label">Academic year</label>
                                <input class="primary-input form-control" type="text" name="year" value="{{ old('year', date('Y')) }}" maxlength="16">
                            </div>
                        </div>
                        <div class="col-lg-4 mb-20">
                            <div class="primary_input">
                                <label class="primary_input_label">Organization <span class="text-danger">*</span></label>
                                <select class="primary-input form-control" name="org_id" required>
                                    @foreach($organizations as $org)
                                        <option value="{{ $org->id }}" {{ (int)old('org_id', optional($defaultOrg)->id) === (int)$org->id ? 'selected' : '' }}>{{ $org->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-lg-4 mb-20">
                            <div class="primary_input">
                                <label class="primary_input_label">Copy settings from</label>
                                <select class="primary-input form-control" name="template">
                                    <option value="">Default template</option>
                                    @foreach($templates as $tpl)
                                        <option value="{{ $tpl->id }}" {{ (int)old('template', $defaultTemplate) === (int)$tpl->id ? 'selected' : '' }}>{{ $tpl->school_name }} ({{ $tpl->domain }})</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                    <button type="submit" class="primary-btn fix-gr-bg">Create school</button>
                </form>
            </div>
        </div>
    </section>
@endsection
