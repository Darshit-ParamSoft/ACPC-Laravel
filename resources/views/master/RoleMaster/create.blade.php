@extends('layouts.master')

@section('title')
@lang('translation.CreateRole')
@endsection

@section('css')
<style>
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

    .step-content {
        display: none;
    }

    .step-content.active {
        display: block;
    }

    .error-message {
        color: #dc3545;
        font-size: 0.875rem;
    }

    .focus-btn-group .btn {
        display: none;
    }
</style>
@endsection

@section('content')

@component('common-components.breadcrumb')
@slot('pagetitle') Masters @endslot
@slot('title') Create New Role @endslot
@endcomponent

<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-body">

                <!-- Step Indicator -->
                <div class="step-indicator">
                    <div class="step active" data-step="1">
                        <div class="step-number">1</div>
                        <div>Role Details</div>
                    </div>
                    <div class="step-line"></div>
                    <div class="step" data-step="2">
                        <div class="step-number">2</div>
                        <div>Permissions</div>
                    </div>
                </div>

                <!-- <h4 class="card-title mb-4">1. Create  Role Details</h4> -->

                <form action="{{ route('roles.store') }}" method="POST" id="createRoleForm">
                    @csrf

                    <!-- STEP 1 -->
                    <div id="step1" class="step-content active">

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Role Name <span class="text-danger">*</span></label>
                                    <input type="text" name="role_name" class="form-control" required>
                                    <div id="roleNameError" class="error-message"></div>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Priority Level</label>
                                    <input type="number" name="priority_order" class="form-control" min="1" max="999" required>
                                    <div id="priorityError" class="error-message"></div>
                                </div>
                            </div>
                        </div>

                        <div class="mt-4 d-flex justify-content-between">
                            <a href="{{ route('roles.index') }}" class="btn btn-secondary">Cancel</a>
                            <button type="button" class="btn btn-primary next-step" data-next="2">
                                Next: Permissions
                            </button>
                        </div>
                    </div>

                    <!-- STEP 2 -->
                    <div id="step2" class="step-content">

                        <h5 class="text-primary mb-3">2. Permissions</h5>

                        <div class="table-responsive">
                            <table class="table table-bordered align-middle">
                                <thead class="table-light">
                                    <tr class="text-center">
                                        <th style="width:25%">Module</th>
                                        <th>All</th>
                                        <th>Create</th>
                                        <th>Edit</th>
                                        <th>View</th>
                                        <th>Delete</th>
                                        <th>Print</th>
                                    </tr>
                                </thead>
                                <tbody id="permissionsContainer">
                                    <tr>
                                        <td colspan="5" class="text-center">
                                            <div class="spinner-border text-primary"></div>
                                            <p class="mt-2">Loading permissions...</p>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <div class="mt-4 d-flex justify-content-between">
                            <button type="button" class="btn btn-secondary prev-step" data-prev="1">
                                Back
                            </button>
                            <button type="submit" class="btn btn-primary">
                                Create Role
                            </button>
                        </div>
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

        let formsData = null;

        /* NEXT STEP */
        $('.next-step').click(function() {

            let roleName = $('input[name="role_name"]').val().trim();
            if (!roleName) {
                $('#roleNameError').text('Role name is required');
                return;
            }

            $.post('{{ route("roles.check-role-name") }}', {
                role_name: roleName,
                _token: '{{ csrf_token() }}'
            }, function(res) {

                if (res.exists) {
                    $('#roleNameError').text('Role already exists');
                    return;
                }

                let priority = $('input[name="priority_order"]').val();
                if (!priority || priority < 1 || priority > 999) {
                    $('#priorityError').text('Invalid priority');
                    return;
                }

                $.post('{{ route("roles.check-priority") }}', {
                    priority_order: priority,
                    _token: '{{ csrf_token() }}'
                }, function(res) {

                    if (res.exists) {
                        $('#priorityError').text('Priority already exists');
                        return;
                    }

                    loadPermissions();
                    moveStep(1, 2);
                });
            });
        });

        /* PREV STEP */
        $('.prev-step').click(function() {
            moveStep(2, 1);
        });

        /* STEP MOVE */
        function moveStep(from, to) {
            $(`.step[data-step="${from}"]`).removeClass('active').addClass('completed');
            $(`.step[data-step="${to}"]`).addClass('active');

            $('#step' + from).removeClass('active');
            $('#step' + to).addClass('active');
        }

        /* LOAD PERMISSIONS */
        function loadPermissions() {
            if (formsData) {
                renderPermissions(formsData);
                return;
            }

            $.get('{{ route("forms.get") }}', function(res) {
                formsData = res;
                renderPermissions(res);
            });
        }

        function renderPermissions(data) {
            let html = '';

            data.forms.forEach(form => {
                html += `
        <tr>
            <td>${form.form_name}</td>

            <td class="text-center">
                <input type="checkbox" class="check-all" name="permissions[${form.id}][]" value="full" data-module="${form.id}" data-permission="Full">
            </td>
            <td class="text-center">
                <input type="checkbox" class="perm" name="permissions[${form.id}][]" value="create" data-module="${form.id}" data-permission="Create">
            </td>
            <td class="text-center">
                <input type="checkbox" class="perm" name="permissions[${form.id}][]" value="edit" data-module="${form.id}" data-permission="Edit">
            </td>
            <td class="text-center">
                <input type="checkbox" class="perm" name="permissions[${form.id}][]" value="view" data-module="${form.id}" data-permission="View">
            </td>
            <td class="text-center">
                <input type="checkbox" class="perm" name="permissions[${form.id}][]" value="delete" data-module="${form.id}" data-permission="Delete">
            </td>
            <td class="text-center">
                <input type="checkbox" class="perm" name="permissions[${form.id}][]" value="print" data-module="${form.id}" data-permission="Print">
            </td>
        </tr>
        `;
            });
        


        $('#permissionsContainer').html(html);
        // // Check/Uncheck all functionality
        $('.check-all').on('change', function() {
            let row = $(this).closest('tr');
            let checkboxes = row.find('input[type="checkbox"]');

            if ($(this).prop('checked')) {
                checkboxes.prop('checked', true); // Check all checkboxes in the row
            } else {
                checkboxes.prop('checked', false); // Uncheck all checkboxes in the row
            }
        });

        $('#permissionsContainer').on('change', '.perm', function() {
            const module = $(this).data('module');
            const permission = $(this).data('permission');
            const isChecked = $(this).is(':checked');

            // ===== When FULL is checked/unchecked =====
            if (permission === 'Full') {
                $(`#permissionsContainer [data-module="${module}"]`)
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
                $(`#permissionsContainer [data-module="${module}"]`)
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



    }

    /* SUBMIT FORM */
    $('#createRoleForm').submit(function(e) {
        e.preventDefault();

        Swal.fire({
            title: 'Creating Role...',
            allowOutsideClick: false,
            didOpen: () => Swal.showLoading()
        });

        $.post($(this).attr('action'), $(this).serialize())
            .done(() => {
                Swal.fire('Success', 'Role created successfully', 'success')
                    .then(() => window.location.href = '{{ route("roles.index") }}');
            })
            .fail(() => {
                Swal.fire('Error', 'At least one permission must be selected.', 'error');
            });
    });

    });
</script>
@endsection