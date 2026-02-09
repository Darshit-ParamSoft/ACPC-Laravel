@extends('layouts.master')

@section('title')
@lang('translation.SetPermissions')
@endsection

@section('css')
<style>
    .module-card {
        border: 1px solid #e9ecef;
        border-radius: 8px;
        margin-bottom: 20px;
        overflow: hidden;
    }
    .module-header {
        background: #f8f9fa;
        padding: 15px;
        font-weight: bold;
        border-bottom: 1px solid #e9ecef;
        cursor: pointer;
    }
    .module-body {
        padding: 15px;
    }
    .form-row {
        display: flex;
        align-items: center;
        padding: 10px 0;
        border-bottom: 1px solid #f8f9fa;
    }
    .form-row:last-child {
        border-bottom: none;
    }
    .form-name {
        flex: 1;
        font-weight: 500;
        min-width: 200px;
    }
    .permissions-checkboxes {
        display: flex;
        gap: 20px;
    }
</style>
@endsection

@section('content')

@component('common-components.breadcrumb')
    @slot('pagetitle') Masters @endslot
    @slot('title') Set Permissions - {{ $role->role_name }} @endslot
@endcomponent

<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-body">

                <h4 class="card-title mb-4">Set Permissions for: {{ $role->role_name }}</h4>

                <form id="permissionsForm">
                    @csrf
                    <input type="hidden" name="role_id" value="{{ encrypt($role->id) }}">
                    
                    @foreach($groupedForms as $module => $moduleForms)
                        <div class="module-card">
                            <div class="module-header">
                                {{ ucfirst(str_replace('_', ' ', $module)) }}
                            </div>
                            <div class="module-body">
                                @foreach($moduleForms as $form)
                                <div class="form-row">
                                    <div class="form-name">
                                        {{ $form->form_name }}
                                    </div>
                                    <div class="permissions-checkboxes">
                                        <div class="form-check">
                                            <input class="form-check-input permission-checkbox" 
                                                   type="checkbox" 
                                                   name="permissions[{{ $form->id }}][]" 
                                                   value="view"
                                                   id="view_{{ $form->id }}">
                                            <label class="form-check-label" for="view_{{ $form->id }}">View</label>
                                        </div>
                                        <div class="form-check">
                                            <input class="form-check-input permission-checkbox" 
                                                   type="checkbox" 
                                                   name="permissions[{{ $form->id }}][]" 
                                                   value="create"
                                                   id="create_{{ $form->id }}">
                                            <label class="form-check-label" for="create_{{ $form.id }}">Create</label>
                                        </div>
                                        <div class="form-check">
                                            <input class="form-check-input permission-checkbox" 
                                                   type="checkbox" 
                                                   name="permissions[{{ $form->id }}][]" 
                                                   value="edit"
                                                   id="edit_{{ $form->id }}">
                                            <label class="form-check-label" for="edit_{{ $form->id }}">Edit</label>
                                        </div>
                                        <div class="form-check">
                                            <input class="form-check-input permission-checkbox" 
                                                   type="checkbox" 
                                                   name="permissions[{{ $form->id }}][]" 
                                                   value="delete"
                                                   id="delete_{{ $form->id }}">
                                            <label class="form-check-label" for="delete_{{ $form->id }}">Delete</label>
                                        </div>
                                    </div>
                                </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach

                    <div class="mt-4 d-flex justify-content-between">
                        <a href="{{ route('roles.index') }}" class="btn btn-secondary">
                            Cancel
                        </a>
                        <button type="submit" class="btn btn-primary">
                            Save Permissions
                        </button>
                    </div>

                </form>

            </div>
        </div>
    </div>
</div>

@endsection

@section('script')
<script>
    $(document).ready(function() {
        // Select all checkboxes in a module when clicking module header
        $('.module-header').click(function() {
            const moduleCard = $(this).closest('.module-card');
            const checkboxes = moduleCard.find('.permission-checkbox');
            const allChecked = checkboxes.length === checkboxes.filter(':checked').length;
            
            checkboxes.prop('checked', !allChecked);
        });

        // Form submission
        $('#permissionsForm').submit(function(e) {
            e.preventDefault();
            
            // Show loading
            notificationToastCustom('info', 'Saving permissions...', 'Please wait');
            
            // Submit form via AJAX
            $.ajax({
                url: '{{ route("roles.store-permissions") }}',
                type: 'POST',
                data: $(this).serialize(),
                success: function(response) {
                    if (response.status === 'success') {
                        notificationToastCustom('success', response.message, 'Success');
                        setTimeout(() => {
                            window.location.href = response.redirect;
                        }, 1500);
                    } else {
                        notificationToastCustom('error', response.message, 'Error');
                    }
                },
                error: function(xhr) {
                    if (xhr.status === 422) {
                        let errors = xhr.responseJSON.errors;
                        let errorMessages = '';
                        
                        for (let field in errors) {
                            if (errors[field]) {
                                errorMessages += errors[field].join('<br>') + '<br>';
                            }
                        }
                        
                        notificationToastCustom('error', errorMessages || 'Validation failed', 'Validation Error');
                    } else {
                        notificationToastCustom('error', 'An error occurred while saving permissions.', 'Error');
                    }
                }
            });
        });
    });
</script>
@endsection