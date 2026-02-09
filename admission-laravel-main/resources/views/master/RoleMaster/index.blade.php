@extends('layouts.master')
@section('css')
<style>
    .compact-list {
        width: 30%;
        /* small width */
        max-height: 260px;
        /* visible height */
        overflow-y: auto;
        /* scroll if many roles */
    }

    #rolePriorityList li {
        display: flex;
        align-items: center;
        padding: 12px;
        margin-bottom: 6px;
        background: #f1f3f5;
        border-radius: 6px;
        cursor: move;
        font-weight: 600;
        font-size: 18px;
        height: 36px;
        /* small height */
    }

    .priority-badge {
        width: 28px;
        height: 28px;
        background: #0d6efd;
        color: #fff;
        border-radius: 50%;
        text-align: center;
        line-height: 28px;
        margin-right: 10px;
        font-size: 18px;
    }

    .drag-handle {
        margin-right: 10px;
        font-size: 18px;
        color: #6c757d;
        cursor: grab;
    }
</style>
@endsection
@section('content')
<div class="row">
    <div class="col-12">
        <div class="card">

            <div class="d-flex justify-content-between align-items-center mb-3 p-3">

                <ul class="nav nav-tabs mb-4" id="roleTabs">
                    <!-- Role List Tab -->
                    <li class="nav-item">
                        <a href="#roleListTab" class="nav-link {{ request()->routeIs('roles.index') ? 'active' : '' }}" data-bs-toggle="tab">
                            <i class="fas fa-shield-alt me-1"></i> Role List
                        </a>
                    </li>

                    <!-- Role Priority Tab -->
                    @if($permissions?->can_full)
                    <li class="nav-item">
                        <a href="#rolePriorityTab" class="nav-link {{ request()->routeIs('roles.priority') ? 'active' : '' }}" data-bs-toggle="tab">
                            <i class="fas fa-key me-1"></i> Role Priority
                        </a>
                    </li>
                    @endif
                </ul>
                @if($permissions?->can_add)
                <a href="{{ route('roles.create') }}" class="btn btn-primary">
                    <i class="uil uil-plus"></i> Create New Role
                </a>
                @endif
            </div>

            <div class="card-body">
                <!-- Tab Content -->
                <div class="tab-content">
                    <!-- Role List Tab Content -->
                    <div class="tab-pane {{ request()->routeIs('roles.index') ? 'active show' : '' }}" id="roleListTab">
                        <table id="rolesTable" class="table table-bordered dt-responsive nowrap w-100">
                            <thead>
                                <tr>
                                    <th width="5%">#</th>
                                    <th>Role Name</th>
                                    <th>Priority</th>
                                    <th>Status</th>
                                    <th class="text-center" width="15%">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($roles as $key => $role)
                                <tr>
                                    <td>{{ $key + 1 }}</td>
                                    <td>{{ $role->role_name }}</td>
                                    <td>{{ $role->priority_order }}</td>
                                    <td>
                                        @if($role->is_active == 1)
                                        <span class="badge bg-success">Active</span>
                                        @else
                                        <span class="badge bg-danger">Inactive</span>
                                        @endif
                                    </td>
                                  <td class="text-center">
    <div class="dropdown">
        <button class="btn btn-sm btn-light"
                type="button"
                data-bs-toggle="dropdown"
                aria-expanded="false">
            <i class="uil uil-ellipsis-h"></i>
        </button>

        <ul class="dropdown-menu dropdown-menu-end">

            {{-- VIEW --}}
            @if($permissions?->can_view)
            <li>
                <a class="dropdown-item viewRoleBtn"
                   href="javascript:void(0);"
                   data-id="{{ $role->id }}"
                   data-name="{{ $role->role_name }}"
                   data-priority="{{ $role->priority_order }}"
                   data-status="{{ $role->is_active ? 'Active' : 'Inactive' }}">
                    <i class="uil uil-eye me-1 text-info"></i> View
                </a>
            </li>
            @endif

            {{-- EDIT PERMISSIONS --}}
            @if($permissions?->can_edit)
            <li>
                <a class="dropdown-item"
                   href="{{ route('roles.edit-permissions', encrypt($role->id)) }}">
                    <i class="uil uil-key-skeleton me-1 text-warning"></i>
                    Edit Permissions
                </a>
            </li>
            @endif

            {{-- EDIT ROLE --}}
            @if($permissions?->can_edit)
            <li>
                <a class="dropdown-item"
                   href="{{ route('roles.edit', encrypt($role->id)) }}">
                    <i class="uil uil-edit me-1 text-primary"></i> Edit
                </a>
            </li>
            @endif

            {{-- DELETE --}}
            @if($permissions?->can_delete)
            <li>
                <form action="{{ route('roles.destroy', $role->id) }}"
                      method="POST"
                      class="delete-form">
                    @csrf
                    @method('DELETE')

                    <button type="button"
                            class="dropdown-item text-danger delete-btn">
                        <i class="uil uil-trash-alt me-1"></i> Delete
                    </button>
                </form>
            </li>
            @endif

        </ul>
    </div>
</td>

                                </tr>
                                @empty
                                <tr>
                                    <td colspan="5" class="text-center">
                                        <div class="text-muted py-3">
                                            <i class="uil uil-database-alt display-4"></i>
                                            <h5 class="mt-2">No data available in table</h5>
                                        </div>
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>

                        @if($roles->count() > 0)
                        <div class="d-flex justify-content-between align-items-center mt-3">
                            <div class="text-muted">
                                Showing {{ $roles->firstItem() }} to {{ $roles->lastItem() }} of {{ $roles->total() }} entries
                            </div>
                            {{ $roles->links() }}
                        </div>
                        @else
                        <div class="text-center text-muted py-3">
                            Showing 0 to 0 of 0 entries
                        </div>
                        @endif
                    </div>

                    <!-- Role Priority Tab Content -->
                    <div class="tab-pane {{ request()->routeIs('roles.priority') ? 'active show' : '' }}" id="rolePriorityTab">
                        {{-- Priority Content --}}
                        <h4 class="card-title">Role Priority Management</h4>

                        <div class="card">


                            <div class="card-header card-priority-header">
                                <i class="fas fa-sort"></i> Role Priority
                            </div>

                            <div class="card-body text-center">
                                <p class="text-muted mb-2">Drag & drop roles to set priority</p>

                                <div class="d-flex justify-content-center">
                                    <ul id="rolePriorityList" class="list-group compact-list"></ul>
                                </div>

                                <button class="btn btn-primary btn-sm mt-2" id="btnSavePriority">
                                    Save Priority
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
</div>

<!-- View Role Modal -->
<div class="modal fade" id="viewRoleModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Role Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <table class="table table-bordered mb-0">
                    <tr>
                        <th width="35%">Role Name</th>
                        <td id="modalRoleName"></td>
                    </tr>
                    <tr>
                        <th>Priority Order</th>
                        <td id="modalPriority"></td>
                    </tr>
                    <tr>
                        <th>Status</th>
                        <td id="modalStatus"></td>
                    </tr>
                </table>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

@endsection

@section('script')

<script>
    $(document).ready(function() {
        loadRolePriority(); // Load roles on page load 

        // View Role Modal
        $('.viewRoleBtn').click(function() {
            $('#modalRoleName').text($(this).data('name'));
            $('#modalPriority').text($(this).data('priority'));
            $('#modalStatus').text($(this).data('status'));
            $('#viewRoleModal').modal('show');
        });

        // Delete confirmation
        $('.delete-btn').click(function(e) {
            e.preventDefault();
            var form = $(this).closest('form');

            Swal.fire({
                title: 'Are you sure?',
                text: "This role will be deleted!",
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

        // Search functionality
        $('#searchRoles').on('keyup', function() {
            var value = $(this).val().toLowerCase();
            $('#rolesTable tbody tr').filter(function() {
                $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1);
            });
        });

        // Show entries
        $('#showEntries').change(function() {
            var url = new URL(window.location.href);
            url.searchParams.set('per_page', $(this).val());
            window.location.href = url.toString();
        });

        // Save Role Priority
        $("#btnSavePriority").click(function() {
            let data = [];
            $("#rolePriorityList li").each(function(i) {
                data.push({
                    id: parseInt($(this).data("id")) || 0,
                    rolePriority: i + 1,
                    isActive: true,
                    roleName: '',
                });
            });

            $.ajax({
                url: '/roleMaster/SavePriority',
                type: 'POST',
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                contentType: 'application/json',
                data: JSON.stringify(data),
                success: function(response) {
                    if (response.success) {
                        notificationToastCustom('success', response.message, 'Success');
                        loadRolePriority();
                    } else {
                        notificationToastCustom('error', response.message, 'Error');
                    }
                }
            });

        });

        // Enable sorting functionality
        function enableSorting() {

            $("#rolePriorityList").sortable({
                // handle: ".drag-handle",
                update: function() {
                    updateNumbers();
                }
            });

        }

        function updateNumbers() {
            $("#rolePriorityList li").each(function(i) {
                $(this).find(".priority-badge").text(i + 1);
            });
        }
        // Load roles for priority management
        function loadRolePriority() {
            $.ajax({
                url: '/roleMaster/GetRolePriority',
                type: 'GET',
                dataType: 'json',
                success: function(roles) {
                    console.log(roles);
                    $("#rolePriorityList").empty();
                    $.each(roles, function(i, role) {
                        $("#rolePriorityList").append(`
                            <li class="list-group-item" data-id="${role.id}">
                                <span class="priority-badge">${role.priority_order}</span>
                                <span class="drag-handle">☰</span>
                                ${role.role_name}
                            </li>
                        `);
                    });

                    enableSorting();
                },
                error: function() {
                    alert('Failed to load roles!');
                }
            });
        }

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