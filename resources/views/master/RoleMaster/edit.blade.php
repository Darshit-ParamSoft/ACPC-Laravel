@extends('layouts.master')

@section('title')
@lang('translation.EditRole')
@endsection

@section('css')
<style>
    .table {
        border: 1px solid #dee2e6 !important;
    }

    .step-indicator {
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 30px;
    }

    .step {
        display: flex;
        align-items: center;
    }

    .step-number {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        background: #e9ecef;
        color: #6c757d;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: bold;
        margin-right: 10px;
    }

    .step.active .step-number {
        background: #405189;
        color: white;
    }

    .step.completed .step-number {
        background: #198754;
        color: white;
    }

    .step-line {
        width: 100px;
        height: 2px;
        background: #e9ecef;
        margin: 0 20px;
    }

    .nav-tabs .nav-link.active {
        background-color: #405189;
        color: white;
        border-color: #405189;
    }

    .nav-tabs .nav-link {
        color: #405189;
    }

    .module-section {
        background: #f8f9fa;
        border: 1px solid #dee2e6;
        border-radius: 8px;
        margin-bottom: 20px;
        overflow: hidden;
    }

    .module-header {
        background: #e9ecef;
        padding: 12px 20px;
        font-weight: 600;
        color: #495057;
        border-bottom: 1px solid #dee2e6;
    }

    .permissions-table {
        width: 100%;
        border-collapse: collapse;
        background: white;
    }

    .permissions-table th {
        background: #f8f9fa;
        padding: 12px 15px;
        text-align: center;
        font-weight: 600;
        color: #495057;
        border: 1px solid #dee2e6;
    }

    .permissions-table td {
        padding: 12px 15px;
        border: 1px solid #dee2e6;
        vertical-align: middle;
        text-align: center;
    }

    .module-name {
        font-weight: 500;
        color: #495057;
        min-width: 200px;
        text-align: left;
    }

    .checkbox-cell {
        width: 100px;
    }

    .form-check-input {
        width: 18px;
        height: 18px;
        cursor: pointer;
        margin: 0 auto;
    }

    .form-check-input:checked {
        background-color: #4171d2;
        border-color: #4171d2;
    }

    .table-responsive {
        overflow-x: auto;
    }

    .select-all-cell {
        width: 120px;
    }

    .select-all-checkbox {
        margin-right: 5px;
    }

    .form-check {
        display: inline-block;
        margin: 0;
    }

    .form-check-label {
        margin-left: 5px;
    }
</style>
@endsection

@section('content')

@component('common-components.breadcrumb')
@slot('pagetitle') Masters @endslot
@slot('title') Edit Role @endslot
@endcomponent

<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-body">

                <!-- Tab Navigation -->
                <ul class="nav nav-tabs mb-4" id="editRoleTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="details-tab" data-bs-toggle="tab" data-bs-target="#details" type="button" role="tab">
                            <i class="uil uil-user-circle me-1"></i> Role Details
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="permissions-tab" data-bs-toggle="tab" data-bs-target="#permissions" type="button" role="tab">
                            <i class="uil uil-key-skeleton me-1"></i> Permissions
                        </button>
                    </li>
                </ul>

                <div class="tab-content" id="editRoleTabsContent">
                    <!-- Tab 1: Role Details -->
                    <div class="tab-pane fade show active" id="details" role="tabpanel">
                        <h4 class="card-title mb-4">Edit Role Details</h4>

                        @if($errors->any())
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <strong>Validation Error!</strong> Please fix the following errors:
                            <ul class="mb-0">
                                @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                        @endif

                        <form action="{{ route('roles.update', encrypt($role->id)) }}" method="POST" id="editRoleForm">
                            @csrf
                            @method('PUT')

                            <div class="row">
                                <!-- Role Name -->
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">
                                            Role Name <span class="text-danger">*</span>
                                        </label>
                                        <input type="text"
                                            name="role_name"
                                            class="form-control @error('role_name') is-invalid @enderror"
                                            value="{{ old('role_name', $role->role_name) }}"
                                            placeholder="Enter role name"
                                            required>

                                        @error('role_name')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>

                                <!-- Priority Level -->
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">
                                            Priority Level <span class="text-danger">*</span>
                                        </label>
                                        <input type="number"
                                            name="priority_order"
                                            class="form-control @error('priority_order') is-invalid @enderror"
                                            value="{{ old('priority_order', $role->priority_order) }}"
                                            placeholder="Enter priority"
                                            min="1"
                                            max="999"
                                            required>

                                        @error('priority_order')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                        <small class="text-muted">Enter a number (1 = Highest Priority)</small>
                                    </div>
                                </div>
                            </div>

                            <!-- Status -->
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">
                                            Status <span class="text-danger">*</span>
                                        </label>
                                        <div class="form-check form-switch form-switch-lg">
                                            <input type="hidden" name="is_active" value="0">
                                            <input type="checkbox"
                                                class="form-check-input"
                                                name="is_active"
                                                value="1"
                                                id="is_active"
                                                {{ old('is_active', $role->is_active) == 1 ? 'checked' : '' }}>
                                            <label class="form-check-label" for="is_active">
                                                {{ old('is_active', $role->is_active) == 1 ? 'Active' : 'Inactive' }}
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="mt-4 d-flex justify-content-between">
                                <a href="{{ route('roles.index') }}" class="btn btn-secondary">
                                    <i class="uil uil-times"></i> Cancel
                                </a>
                                <button type="submit" class="btn btn-primary">
                                    <i class="uil uil-check"></i> Update Role
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Tab 2: Permissions -->
                    <div class="tab-pane fade" id="permissions" role="tabpanel">
                        <h4 class="card-title mb-4">Edit Permissions for: {{ $role->role_name }}</h4>

                        <form action="{{ route('roles.update-permissions', encrypt($role->id)) }}" method="POST" id="editPermissionsForm">
                            @csrf
                            @method('PUT')

                            <div id="editPermissionsContainer">
                                <!-- Permissions will be loaded via AJAX -->
                                <div class="text-center py-4">
                                    <div class="spinner-border text-primary" role="status">
                                        <span class="visually-hidden">Loading...</span>
                                    </div>
                                    <p class="mt-2">Loading permissions...</p>
                                </div>
                            </div>

                            <div class="mt-4 d-flex justify-content-between">
                                <a href="{{ route('roles.index') }}" class="btn btn-secondary">
                                    <i class="uil uil-times"></i> Cancel
                                </a>
                                <button type="submit" class="btn btn-primary">
                                    <i class="uil uil-check"></i> Update Permissions
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

@endsection

@section('script')
<script>
    $(document).ready(function() {
        // Tab switching
        $('#editRoleTabs button').click(function(e) {
            e.preventDefault();
            $(this).tab('show');
        });

        // Load permissions when permissions tab is clicked
        $('#permissions-tab').click(function() {
            loadPermissions();
        });

        // Load permissions via AJAX
        function loadPermissions() {
            $.ajax({
                url: '{{ route("forms.get-with-permissions", encrypt($role->id)) }}',
                type: 'GET',
                success: function(response) {
                    if (response.status === 'success') {
                        renderPermissions(response);
                    } else {
                        $('#editPermissionsContainer').html('<div class="alert alert-danger">' + response.error + '</div>');
                    }
                },
                error: function() {
                    $('#editPermissionsContainer').html('<div class="alert alert-danger">Failed to load permissions.</div>');
                }
            });
        }

        // Render permissions in table format matching the image
        function renderPermissions(data) {

            let html = `
    <div class="table-responsive">
        <table class="table table-bordered align-middle permissions-table">
            <thead class="table-light">
                <tr class="text-center">
                    <th style="width:25%;">Module</th>
                    <th style="width:13%;">All</th>
                    <th style="width:13%;">Create</th>
                    <th style="width:13%;">Edit</th>
                    <th style="width:13%;">View</th>
                    <th style="width:13%;">Delete</th>
                    <th style="width:13%;">Print</th>
                </tr>
            </thead>
            <tbody id="permissionsTable">
    `;

            data.forms.forEach(form => {

                const perms = data.permissions[form.id] ?? {};

                html += `
        <tr>
            <td class="module-name" style="text-align: left;">${form.form_name}</td>

            <td class="text-center">
                <input type="checkbox"
                    class="permission-checkbox check-all"
                    name="permissions[${form.id}][]"
                    value="full"
                    ${perms.can_full ? 'checked' : ''}>
            </td>
            <td class="text-center">
                <input type="checkbox"
                    class="perm"
                    name="permissions[${form.id}][]"
                    value="create"
                    ${perms.can_add ? 'checked' : ''}
                    data-module="${form.id}"
                    data-permission="Create">
            </td>

            <td class="text-center">
                <input type="checkbox"
                    class="perm"
                    name="permissions[${form.id}][]"
                    value="edit"
                    ${perms.can_edit ? 'checked' : ''}
                    data-module="${form.id}"
                    data-permission="Edit">
            </td>

            <td class="text-center">
                <input type="checkbox"
                    class="perm"
                    name="permissions[${form.id}][]"
                    value="view"
                    ${perms.can_view ? 'checked' : ''}
                    data-module="${form.id}"
                    data-permission="View">
            </td>

            <td class="text-center">
                <input type="checkbox"
                    class="perm"
                    name="permissions[${form.id}][]"
                    value="delete"
                    ${perms.can_delete ? 'checked' : ''}
                    data-module="${form.id}"
                    data-permission="Delete">
            </td>
            <td class="text-center">
                <input type="checkbox"
                    class="perm"
                    name="permissions[${form.id}][]"
                    value="print"
                    ${perms.can_print ? 'checked' : ''}
                    data-module="${form.id}"
                    data-permission="Print">
            </td>
        </tr>
        `;
            });

            html += `
        </tbody>
    </table>
    </div>
    `;

            $('#editPermissionsContainer').html(html);

            // Check/Uncheck all functionality for full permission
            $('.check-all').on('change', function() {
                let row = $(this).closest('tr');
                let checkboxes = row.find('input[type="checkbox"]');

                if ($(this).prop('checked')) {
                    checkboxes.prop('checked', true); // Check all checkboxes in the row
                } else {
                    checkboxes.prop('checked', false); // Uncheck all checkboxes in the row
                }
            });





            $('#editPermissionsContainer').on('change', '.perm', function() {
                const module = $(this).data('module');
                const permission = $(this).data('permission');
                const isChecked = $(this).is(':checked');

                // ===== When FULL is checked/unchecked =====
                if (permission === 'Full') {
                    $(`#editPermissionsContainer [data-module="${module}"]`)
                        .not('[data-permission="Full"]')
                        .prop('checked', isChecked);
                    return;
                }

                // ===== If Edit/Create/Delete/Print checked → force View =====
                if (isChecked && permission !== 'View') {
                    $(`[data-module="${module}"][data-permission="View"]`)
                        .prop('checked', true);
                }

                // ===== If View is unchecked → uncheck others =====
                if (!isChecked && permission === 'View') {
                    $(`#editPermissionsContainer [data-module="${module}"]`)
                        .not('[data-permission="View"], [data-permission="Full"]')
                        .prop('checked', false);
                }

                // ===== When individual permissions change =====
                const allChecked =
                    $(`[data-module="${module}"][data-permission="View"]`).is(':checked') &&
                    $(`[data-module="${module}"][data-permission="Create"]`).is(':checked') &&
                    $(`[data-module="${module}"][data-permission="Edit"]`).is(':checked') &&
                    $(`[data-module="${module}"][data-permission="Delete"]`).is(':checked') &&
                    $(`[data-module="${module}"][data-permission="Print"]`).is(':checked');

                // If all permissions are checked, check 'Full' permission
                $(`[data-module="${module}"][data-permission="Full"]`)
                    .prop('checked', allChecked);
            });



            // Check/Uncheck all functionality (this is now integrated within the permission management logic)
            $('.check-all').on('change', function() {
                let row = $(this).closest('tr');
                let checkboxes = row.find('input[type="checkbox"]');

                if ($(this).prop('checked')) {
                    checkboxes.prop('checked', true); // Check all checkboxes in the row
                } else {
                    checkboxes.prop('checked', false); // Uncheck all checkboxes in the row
                }
            });

            // Uncheck "check-all" if any checkbox in the row is unchecked
            $('input[type="checkbox"]').on('change', function() {
                let row = $(this).closest('tr');
                let checkboxes = row.find('input[type="checkbox"]:not(.check-all)');
                let checkAllCheckbox = row.find('.check-all');

                // Check if all checkboxes in the row are checked
                if (checkboxes.filter(':checked').length === checkboxes.length) {
                    checkAllCheckbox.prop('checked', true); // If all are checked, check the "check-all" checkbox
                } else {
                    checkAllCheckbox.prop('checked', false); // Otherwise, uncheck the "check-all" checkbox
                }
            });




        }
        // Status toggle
        $('#is_active').change(function() {
            $(this).next('label').text(this.checked ? 'Active' : 'Inactive');
        });

        // Edit role form submission
        $('#editRoleForm').submit(function(e) {
            e.preventDefault();

            // notificationToastCustom('info', 'Updating role...', 'Please wait');

            $.ajax({
                url: $(this).attr('action'),
                type: 'POST',
                data: $(this).serialize(),
                success: function(response) {
                    if (response.status === 'success') {
                        notificationToastCustom('success', response.message, 'Success');
                        setTimeout(() => {
                            window.location.href = response.redirect;
                        }, 1500);
                    } else {
                        if (response.errors) {
                            let errorMessages = '';
                            for (let field in response.errors) {
                                errorMessages += response.errors[field].join('<br>') + '<br>';
                            }
                            notificationToastCustom('error', errorMessages, 'Validation Error');
                        } else {
                            notificationToastCustom('error', response.message, 'Error');
                        }
                    }
                },
                error: function(xhr) {
                    if (xhr.status === 422) {
                        let errors = xhr.responseJSON.errors;
                        let errorMessages = '';

                        for (let field in errors) {
                            errorMessages += errors[field].join('<br>') + '<br>';
                        }

                        notificationToastCustom('error', errorMessages || 'Validation failed', 'Validation Error');
                    } else {
                        notificationToastCustom('error', 'An error occurred while updating the role.', 'Error');
                    }
                }
            });
        });

        // Edit permissions form submission
        $('#editPermissionsForm').submit(function(e) {
            e.preventDefault();

            // notificationToastCustom('info', 'Updating permissions...', 'Please wait');

            $.ajax({
                url: $(this).attr('action'),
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
                        notificationToastCustom('error', xhr.responseJSON.message, 'Validation Error');
                    } else {
                        notificationToastCustom('error', 'An error occurred while updating permissions.', 'Error');
                    }
                }
            });
        });

        // AJAX setup
        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            }
        });
    });
</script>

@if(session('success'))
<script>
    notificationToastCustom(
        'success',
        "{{ session('success') }}",
        'Success'
    );
</script>
@endif

@if(session('error'))
<script>
    notificationToastCustom(
        'error',
        "{{ session('error') }}",
        'Error'
    );
</script>
@endif
@endsection