@extends('layouts.master')
@section('title')
@lang('translation.EditUniversity')
@endsection

@section('content')
@component('common-components.breadcrumb')
@slot('pagetitle')
Masters
@endslot
@slot('title')
Edit University
@endslot
@endcomponent

<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-body">
                <h4 class="card-title">Edit University</h4>
                <form action="{{ route('universities.update', encrypt($university->id)) }}" method="POST">
                    @csrf
                    @method('PUT')

                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="uni_name" class="form-label">University Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control @error('uni_name') is-invalid @enderror"
                                    id="uni_name" name="uni_name" value="{{ old('uni_name', $university->uni_name) }}">
                                @error('uni_name')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>


                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="state_name" class="form-label">State Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control @error('state_name') is-invalid @enderror"
                                    id="state_name" name="state_name" value="{{ old('state_name', $university->state_name) }}">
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
                                    id="code" name="code" value="{{ old('code', $university->code) }}">
                                @error('code')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="email" class="form-label">Email <span class="text-danger">*</span></label>
                                <input type="email" class="form-control @error('email') is-invalid @enderror"
                                    id="email" name="email" value="{{ old('email', $university->email) }}">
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
                                <input type="text" class="form-control @error('mobile') is-invalid @enderror onlyNumber"
                                    id="mobile" name="mobile" value="{{ old('mobile', $university->mobile) }}">
                                @error('mobile')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Status <span class="text-danger">*</span></label>

                                <!-- Toggle Switch for Status - Fixed Version -->
                                <div class="form-check form-switch form-switch-lg">
                                    <input type="checkbox"
                                        class="form-check-input"
                                        id="customSwitchsizelg"
                                        name="status"
                                        value="1"
                                        {{ old('status', $university->status) == 1 ? 'checked' : '' }}>

                                    <label class="form-check-label" for="customSwitchsizelg">
                                        {{ old('status', $university->status) == 1 ? 'Active' : 'Inactive' }}
                                    </label>
                                </div>

                                <small class="text-muted">Toggle to activate/deactivate university</small>
                                @error('status')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="mt-3">
                        <button type="submit" class="btn btn-primary">Update</button>
                        <a href="{{ route('universities.index') }}" class="btn btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- JavaScript to update toggle label -->
@section('script')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const statusToggle = document.getElementById('customSwitchsizelg');
        const statusLabel = document.querySelector('label[for="customSwitchsizelg"]');

        // Update label on page load
        updateToggleLabel();

        // Update label on toggle change
        statusToggle.addEventListener('change', function() {
            updateToggleLabel();
        });

        function updateToggleLabel() {
            statusLabel.textContent = statusToggle.checked ? 'Active' : 'Inactive';
        }


    });
</script>
@endsection
@endsection