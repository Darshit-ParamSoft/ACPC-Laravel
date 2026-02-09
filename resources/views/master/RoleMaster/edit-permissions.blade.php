@extends('layouts.master')

@section('title')
@lang('translation.RolePermissions')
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

    .table-container {
        overflow-x: auto;
        margin-bottom: 30px;
    }

    .table {
        width: 100%;
        border-collapse: collapse;
    }

    .table th,
    .table td {
        padding: 12px;
        text-align: left;
        border-bottom: 1px solid #ddd;
    }

    .table th {
        background-color: #f8f9fa;
        font-weight: bold;
    }
</style>
@endsection

@section('content')

@component('common-components.breadcrumb')
@slot('pagetitle') Masters @endslot
@slot('title') Edit Permissions - {{ $role->role_name }} @endslot
@endcomponent

<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-body">

                <h4 class="card-title mb-4">Edit Permissions for: {{ $role->role_name }}</h4>

                @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <strong>Error!</strong> {{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
                @endif

                @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <strong>Success!</strong> {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
                @endif

                @if($errors->any())
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <strong>Validation Error!</strong>
                    <ul class="mb-0">
                        @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
                @endif

                <div class="col-md-8">
                    <label class="form-label"><strong>Select Module</strong> <span class="text-danger">*</span></label>
                    <select name="module" class="form-select @error('module') is-invalid @enderror">
                        <option value="">-- Select Module --</option>
                        @foreach($modules as $module) <!-- Assuming you have a list of modules -->
                        <option value="{{ $module->id }}" {{ old('module') == $module->id ? 'selected' : '' }}>
                            {{ $module->name }}
                        </option>
                        @endforeach
                    </select>
                    @error('module')
                    <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                
                <form action="{{ route('roles.update-permissions', encrypt($role->id)) }}" method="POST">
                    @csrf
                    @method('PUT')

                    <!-- Module Permissions Table -->
                    <div class="table-container">
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th>Module</th>
                                    <th>All</th>
                                    <th>Create</th>
                                    <th>Edit</th>
                                    <th>View</th>
                                    <th>Delete</th>
                                    <th>Print</th>
                                </tr>
                            </thead>
                            <tbody id="permissionsTable">
                                @foreach($groupedForms as $module => $moduleForms)
                                @foreach($moduleForms as $form)
                                @php
                                $permission = $existingPermissions->get($form->id);
                                @endphp
                                <tr data-module="{{ $module }}">
                                    <td>{{ $form->form_name }}</td>
                                    <td>
                                        <input class="permission-checkbox perm check-all"
                                            type="checkbox"
                                            data-module="{{ $module }}"
                                            data-permission="Full"
                                            name="permissions[{{ $form->id }}][]"
                                            value="full"
                                            id="full_{{ $form->id }}"
                                            {{ $permission && $permission->can_full ? 'checked' : '' }}>
                                    </td>
                                    <td>
                                        <input class="permission-checkbox perm"
                                            type="checkbox"
                                            data-module="{{ $module }}"
                                            data-permission="Create"
                                            name="permissions[{{ $form->id }}][]"
                                            value="create"
                                            id="create_{{ $form->id }}"
                                            {{ $permission && $permission->can_add ? 'checked' : '' }}>
                                    </td>
                                    <td>
                                        <input class="permission-checkbox perm"
                                            type="checkbox"
                                            data-module="{{ $module }}"
                                            data-permission="Edit"
                                            name="permissions[{{ $form->id }}][]"
                                            value="edit"
                                            id="edit_{{ $form->id }}"
                                            {{ $permission && $permission->can_edit ? 'checked' : '' }}>
                                    </td>
                                    <td>
                                        <input class="permission-checkbox perm"
                                            type="checkbox"
                                            data-module="{{ $module }}"
                                            data-permission="View"
                                            name="permissions[{{ $form->id }}][]"
                                            value="view"
                                            id="view_{{ $form->id }}"
                                            {{ $permission && $permission->can_view ? 'checked' : '' }}>
                                    </td>
                                    <td>
                                        <input class="permission-checkbox perm"
                                            type="checkbox"
                                            data-module="{{ $module }}"
                                            data-permission="Delete"
                                            name="permissions[{{ $form->id }}][]"
                                            value="delete"
                                            id="delete_{{ $form->id }}"
                                            {{ $permission && $permission->can_delete ? 'checked' : '' }}>
                                    </td>
                                    <td>
                                        <input class="permission-checkbox perm"
                                            type="checkbox"
                                            data-module="{{ $module }}"
                                            data-permission="Print"
                                            name="permissions[{{ $form->id }}][]"
                                            value="print"
                                            id="print_{{ $form->id }}"
                                            {{ $permission && $permission->can_print ? 'checked' : '' }}>
                                    </td>
                                </tr>
                                @endforeach
                                @endforeach
                            </tbody>

                        </table>
                    </div>

                    <div class="mt-4 d-flex justify-content-between">
                        <a href="{{ route('roles.index') }}" class="btn btn-secondary">
                            Cancel
                        </a>
                        <button type="submit" class="btn btn-primary">
                            Update Permissions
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
    $('#permissionsTable').on('change', '.perm', function() {
        const module = $(this).data('module');
        const permission = $(this).data('permission');
        const isChecked = $(this).is(':checked');

        // ===== When FULL is checked/unchecked =====
        if (permission === 'Full') {
            $(`#permissionsTable [data-module="${module}"]`)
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
            $(`#permissionsTable [data-module="${module}"]`)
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

        $(`[data-module="${module}"][data-permission="Full"]`)
            .prop('checked', allChecked);
    });
</script>
@endsection