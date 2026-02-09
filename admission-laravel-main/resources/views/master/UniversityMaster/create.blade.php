@extends('layouts.master')
@section('title')
@lang('translation.CreateUniversity')
@endsection

@section('css')
@endsection

@section('content')
@component('common-components.breadcrumb')
@slot('pagetitle')
Masters
@endslot
@slot('title')
Create University
@endslot
@endcomponent

<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-body">
                <h4 class="card-title">Create New University</h4>
                <form action="{{ route('universities.store') }}" method="POST">
                    @csrf

                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="uni_name" class="form-label">University Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control @error('uni_name') is-invalid @enderror"
                                    id="uni_name" name="uni_name" value="{{ old('uni_name') }}">
                                @error('uni_name')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="state_name" class="form-label">State Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control @error('state_name') is-invalid @enderror"
                                    id="state_name" name="state_name" value="{{ old('state_name') }}">
                                @error('state_name')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="code" class="form-label">University Code <span class="text-danger">*</span></label>
                                <input type="text" class="form-control @error('code') is-invalid @enderror"
                                    id="code" name="code" value="{{ old('code') }}">
                                @error('code')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="email" class="form-label">Email <span class="text-danger">*</span></label>
                                <input type="email" class="form-control @error('email') is-invalid @enderror"
                                    id="email" name="email" value="{{ old('email') }}">
                                @error('email')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="mobile" class="form-label">Mobile Number <span class="text-danger">*</span></label>
                                <input type="text" class="form-control @error('mobile') is-invalid @enderror  onlyNumber"
                                    id="mobile" name="mobile" value="{{ old('mobile') }}"
                                    pattern="[0-9]{10}" maxlength="10">
                                @error('mobile')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <small class="text-muted">Enter 10 digit mobile number</small>
                            </div>
                        </div>



                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Status <span class="text-danger">*</span></label>

                                <!-- Toggle Switch for Status - Fixed Version -->
                                <div class="form-check form-switch form-switch-lg">
                                    <input type="checkbox" class="form-check-input"
                                        id="customSwitchsizelg"
                                        name="status"
                                        value="1"
                                        {{ old('status', 1) == '1' ? 'checked' : '' }}>
                                    <input type="hidden" name="status" value="0">
                                    <label class="form-check-label" for="customSwitchsizelg">
                                        {{ old('status', 1) == 1 ? 'Active' : 'Inactive' }}
                                    </label>
                                </div>
                                <small class="text-muted">Toggle to activate/deactivate university</small>
                                @error('status')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="form-check form-switch form-switch-lg">
                            <input type="checkbox" class="form-check-input" id="status" checked="" value="1"
                                {{ old('status', 1) == '1' ? 'checked' : '' }}>
                        </div>
                    </div>

                    <div class="mt-3">
                        <button type="submit" class="btn btn-primary">Submit</button>
                        <a href="{{ route('universities.index') }}" class="btn btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@section('script')
<!-- Bootstrap Switch -->
<script>
    $(document).ready(function() {
        // Initialize Bootstrap Switch
        $("[data-switch]").bootstrapSwitch();

    });
</script>
@endsection