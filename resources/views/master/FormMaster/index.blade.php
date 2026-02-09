@extends('layouts.master')
@section('title')
Form Master

@endsection

@section('content')
@component('common-components.breadcrumb')
@slot('pagetitle')
Masters
@endslot
@slot('title')
Form
@endslot
@endcomponent
<style>
    .focus-btn-group .btn {
        display: none;
    }

    .priority-container {
        max-width: 600px;
        margin: 40px auto;
    }

    .hint {
        font-size: 13px;
        color: #6c757d;
        margin-bottom: 10px;
    }

    .menu-list,
    .submenu-list {
        list-style: none;
        padding: 0;
        cursor: move;
        margin: 0;
    }

    .menu-item,
    .submenu-item {
        background: #f8f9fa;
        border-radius: 6px;
        margin-bottom: 8px;
    }

    .menu-row,
    .submenu-item {
        display: flex;
        align-items: center;
        padding: 10px;
    }

    .submenu-list {
        margin: 8px 0 8px 40px;
    }

    .priority {
        background: #0d6efd;
        color: #fff;
        width: 26px;
        height: 26px;
        text-align: center;
        line-height: 26px;
        border-radius: 50%;
        font-size: 18px;
        margin-right: 10px;
    }

    .handle {
        cursor: grab;
        margin-right: 10px;
        color: #6c757d;
    }


    .save-btn {
        background: #6f7ef6;
        border: none;
        color: #fff;
        padding: 8px 18px;
        border-radius: 6px;
        cursor: pointer;
        margin-top: 10px;
    }


    .submenu-list {
        margin-left: 30px;
    }

    .submenu-list.collapsed {
        display: none;
    }

    .toggle i {
        transition: transform 0.3s ease;
    }

    .toggle.collapsed i {
        transform: rotate(-90deg);
    }


    .menu-row {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .title {
        flex-grow: 1;
        /* pushes toggle to extreme right */
    }

    .toggle {
        cursor: pointer;
    }


    .compact-list {
        font-size: 18px;
        width: 40%;
        /* small width */
    }
</style>
<div class="row">
    <div class="col-12">
        <div class="card">


            <div class="d-flex justify-content-between align-items-center mb-3 p-3">

                <ul class="nav nav-tabs mb-4" id="roleTabs">
                    <!-- Form List Tab -->
                    <li class="nav-item">
                        <a href="#formListTab" class="nav-link {{ request()->routeIs('forms.index') ? 'active' : '' }}" data-bs-toggle="tab">
                            <i class="fas fa-shield-alt me-1"></i>Form List
                        </a>
                    </li>

                    <!-- Menu Priority Tab -->
                    @if($permissions?->can_full)
                    <li class="nav-item">
                        <a href="#menuPriorityTab" class="nav-link {{ request()->routeIs('forms.menu-priority') ? 'active' : '' }}" data-bs-toggle="tab">
                            <i class="fas fa-key me-1"></i> Menu Priority
                        </a>
                    </li>
                    @endif
                </ul>

                @if($permissions?->can_add)
                <a href="{{ route('forms.create') }}" class="btn btn-primary">
                    <i class="uil uil-plus"></i> Create Form
                </a>
                @endif
            </div>

            <div class="card-body">
                <!-- Tab Content -->
                <div class="tab-content">
                    <!-- Form List Tab Content -->
                    <div class="tab-pane {{ request()->routeIs('forms.index') ? 'active show' : '' }}" id="formListTab">
                        <div class="table-responsive mb-0" data-pattern="priority-columns">
                            <table id="tech-companies-1" class="table">
                                <thead>
                                    <tr>
                                        <th>Sr No</th>
                                        <th>Form Name</th>
                                        <th>Module Name</th>
                                        <th>Icon</th>
                                        <th>Controller</th>
                                        <th>Action Method</th>
                                        <th>Menu Type</th>
                                        <th>Menu Order</th>
                                        <th>Is Menu</th>
                                        <th>Parent Menu</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>

                                <tbody>
                                    @foreach ($forms as $key => $form)
                                    <tr>
                                        <td>{{ $key + 1 }}</td>

                                        <td>{{ $form->form_name }}</td>

                                        <td>{{ $form->module->name ?? '-' }}</td>

                                        <td>
                                            @if($form->form_icon)
                                            <i class="{{ $form->form_icon }} fs-4"></i>
                                            @else
                                            -
                                            @endif
                                        </td>

                                        <td>{{ $form->controller_name ?? '-' }}</td>

                                        <td>{{ $form->action_name ?? '-' }}</td>
                                        <td>
                                            @if($form->menu_type === 'parent')
                                            <span class="badge bg-primary">Parent (with submenu)</span>
                                            @elseif($form->menu_type === 'nosub')
                                            <span class="badge bg-info">Parent (no submenu)</span>
                                            @elseif($form->menu_type === 'sub')
                                            <span class="badge bg-warning">Submenu</span>
                                            @else
                                            -
                                            @endif
                                        </td>

                                        <td>{{ $form->menu_order }}</td>

                                        <td>
                                            @if ($form->is_menu)
                                            <span class="badge bg-success">Yes</span>
                                            @else
                                            <span class="badge bg-secondary">No</span>
                                            @endif
                                        </td>

                                        <td>{{ $form->parent?->form_name ?? '-' }}</td>

                                        <td class="text-center">
                                            <div class="dropdown">
                                                <button class="btn btn-sm btn-light"
                                                    type="button"
                                                    data-bs-toggle="dropdown"
                                                    aria-expanded="false">
                                                    <i class="uil uil-ellipsis-h"></i>
                                                </button>

                                                <ul class="dropdown-menu dropdown-menu-end">

                                                    {{-- EDIT --}}
                                                    @if($permissions?->can_edit)
                                                    <li>
                                                        <a class="dropdown-item"
                                                            href="{{ route('forms.edit', encrypt($form->id)) }}">
                                                            <i class="uil uil-edit me-1 text-warning"></i> Edit
                                                        </a>
                                                    </li>
                                                    @endif

                                                    {{-- VIEW --}}
                                                    @if($permissions?->can_view)
                                                    <li>
                                                        <a class="dropdown-item viewFormBtn"
                                                            href="javascript:void(0);"
                                                            data-form='@json($form)'>
                                                            <i class="uil uil-eye me-1 text-info"></i> View
                                                        </a>
                                                    </li>
                                                    @endif

                                                    {{-- DELETE --}}
                                                    @if($permissions?->can_delete)
                                                    <li>
                                                        <form action="{{ route('forms.destroy', $form->id) }}"
                                                            method="POST"
                                                            class="delete-form">
                                                            @csrf
                                                            @method('DELETE')

                                                            <button type="button"
                                                                class="dropdown-item text-danger deleteBtn">
                                                                <i class="uil uil-trash-alt me-1"></i> Delete
                                                            </button>
                                                        </form>
                                                    </li>
                                                    @endif

                                                </ul>
                                            </div>
                                        </td>

                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <!-- Menu Priority Tab Content -->
                    <div class="tab-pane {{ request()->routeIs('forms.menu-priority') ? 'active show' : '' }}" id="menuPriorityTab">
                        {{-- Priority Content --}}
                        <h4 class="card-title">Menu Priority Management</h4>

                        <div class="card">


                            <div class="card-header card-priority-header">
                                <i class="fas fa-sort"></i> Menu Priority
                            </div>

                            <div class="card-body text-center">
                                <p class="text-muted mb-2">Drag & drop Menu to set priority</p>
                                <div class="d-flex justify-content-center">
                                    <ul id="menuSortable" class="menu-list compact-list">
                                        <!-- The menu items will be dynamically loaded here -->
                                    </ul>
                                </div>
                                @if($permissions?->can_add || $permissions?->can_edit)
                                <button class="btn btn-primary btn-sm mt-2" id="btnSavePriority" onclick="saveMenuOrder()">Save Priority</button>
                                @endif
                            </div>

                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- View Form Modal -->
<div class="modal fade" id="viewFormModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">

            <div class="modal-header">
                <h5 class="modal-title">Form Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body">
                <table class="table table-bordered mb-0">
                    <tr>
                        <th>Form Name</th>
                        <td id="v_form_name"></td>
                    </tr>
                    <tr>
                        <th>Form Code</th>
                        <td id="v_form_code"></td>
                    </tr>
                    <tr>
                        <th>Icon</th>
                        <td id="v_form_icon"></td>
                    </tr>
                    <tr>
                        <th>Controller</th>
                        <td id="v_controller"></td>
                    </tr>
                    <tr>
                        <th>Action</th>
                        <td id="v_action"></td>
                    </tr>
                    <tr>
                        <th>Menu Type</th>
                        <td id="v_menu_type"></td>
                    </tr>
                    <tr>
                        <th>Menu Order</th>
                        <td id="v_menu_order"></td>
                    </tr>
                    <tr>
                        <th>Parent Form</th>
                        <td id="v_parent"></td>
                    </tr>
                    <tr>
                        <th>Is Menu</th>
                        <td id="v_is_menu"></td>
                    </tr>
                </table>
            </div>

            <div class="modal-footer">
                <button class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>

        </div>
    </div>
</div>

@endsection

@section('script')
<script>
    const viewModal = new bootstrap.Modal(
        document.getElementById('viewFormModal')
    );

    $(document).on('click', '.viewFormBtn', function(e) {
        e.preventDefault();

        let form = $(this).data('form');

        $('#v_form_name').text(form.form_name);
        $('#v_form_code').text(form.form_code);

        $('#v_form_icon').html(
            form.form_icon ?
            `<i class="${form.form_icon} me-2"></i> ${form.form_icon}` :
            '-'
        );

        $('#v_controller').text(form.controller_name ?? '-');
        $('#v_action').text(form.action_name ?? '-');
        $('#v_menu_order').text(form.menu_order ?? '-');

        $('#v_menu_type').html(() => {
            switch (form.menu_type) {
                case 'parent':
                    return '<span class="badge bg-primary">Parent (with submenu)</span>';
                case 'nosub':
                    return '<span class="badge bg-info">Parent (no submenu)</span>';
                case 'sub':
                    return '<span class="badge bg-warning">Submenu</span>';
                default:
                    return '-';
            }
        });

        $('#v_parent').text(form.parent ? form.parent.form_name : '-');
        $('#v_is_menu').html(
            form.is_menu ?
            '<span class="badge bg-success">Yes</span>' :
            '<span class="badge bg-secondary">No</span>'
        );

        viewModal.show();
    });

    // SweetAlert delete
    $(document).on('click', '.deleteBtn', function(e) {
        e.preventDefault();

        let form = $(this).closest('form');

        Swal.fire({
            title: 'Are you sure?',
            text: "This action cannot be undone!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Yes, delete it!',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (result.isConfirmed) {
                form.submit();
            }
        });
    });


    // Load the current menu priority order
    function loadMenuPriority() {
        $.ajax({
            url: '/form-master/get-menu-priority',
            type: 'GET',
            dataType: 'json',
            success: function(menus) {
                bindMenu(menus);
            },
            error: function() {
                alert('Failed to load menus!');
            }
        });
    }

    function bindMenu(menus) {
        let html = '';
        console.log("Menus:", menus); // Log the menus data for debugging

        menus.forEach(function(menu, index) {
            // Check if 'children' exists and is an array (even if empty)
            let hasChildren = Array.isArray(menu.children) && menu.children.length > 0;

            // alert("Has Children: " + hasChildren); // Check the result in the alert

            html += `
            <li class="menu-item" data-id="${menu.menu_id}" data-parentid="${menu.parent_id}">
                <div class="menu-row">
                    <span class="priority">${index + 1}</span>
                    <span class="handle">☰</span>
                    <span class="title">${menu.form_name}</span>
                    ${hasChildren ? `<span class="toggle"><i class="fas fa-chevron-down"></i></span>` : ''}
                </div>`;

            if (hasChildren) {
                html += `<ul class="submenu-list">`;

                menu.children.forEach(function(child, subIndex) {
                    html += `
                    <li class="submenu-item" data-id="${child.menu_id}">
                        <span class="priority">${subIndex + 1}</span>
                        <span class="handle">☰</span>
                        <span class="title">${child.form_name}</span>
                    </li>`;
                });

                html += `</ul>`;
            }

            html += `</li>`;
        });

        $('#menuSortable').html(html);
        initSortable();
    }


    // Initialize sorting
    function initSortable() {
        $("#menuSortable").sortable({
            items: "> li.menu-item",
            handle: ".handle", // Ensure the drag handle is correct
            cancel: ".toggle", // Prevent drag on toggle button
            tolerance: "pointer",
            update: updatePriority // Call function to save the new order after reordering
        });

        $(".submenu-list").sortable({
            items: "> li.submenu-item",
            tolerance: "pointer",
            update: updatePriority
        });
    }

    // Save the updated menu order
    // Save the updated menu order
    function saveMenuOrder() {

        let orderData = [];

        $('.menu-item').each(function(parentIndex) {

            let parentId = $(this).data('id');
            if (!parentId) return; // safety

            // Parent menu
            orderData.push({
                FormId: parentId,
                ParentId: 0,
                MenuOrder: parentIndex + 1
            });

            // Sub menus
            $(this).find('.submenu-item').each(function(childIndex) {

                let childId = $(this).data('id');
                if (!childId) return;

                orderData.push({
                    FormId: childId,
                    ParentId: parentId,
                    MenuOrder: childIndex + 1
                });
            });
        });

        console.log(orderData); // ✅ DEBUG FIRST

        $.ajax({
            url: '/form-master/save-menu-priority',
            type: 'POST',
            contentType: 'application/json',
            data: JSON.stringify(orderData),
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            success: function(res) {
                if (res.success) {
                    notificationToastCustom('success', res.message, 'Success');
                } else {
                    notificationToastCustom('error', res.message, 'Error');
                }
            },
            error: function() {
                alert('Something went wrong');
            }
        });
    }



    // Trigger the loading of the menu on page load
    $(document).ready(function() {
        loadMenuPriority();
    });

    function updatePriority() {
        $('#menuSortable > .menu-item').each(function(i) {
            $(this).find('.menu-row .priority').text(i + 1);

            $(this).find('.submenu-item').each(function(j) {
                $(this).find('.priority').text(j + 1);
            });
        });
    }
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

@if(session('warning'))
<script>
    notificationToastCustom(
        'warning',
        "{{ session('warning') }}",
        'Warning'
    );
</script>
@endif

@endsection