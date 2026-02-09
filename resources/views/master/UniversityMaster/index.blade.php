@extends('layouts.master')
@section('title')
@lang('translation.UniversityMaster')
@endsection
@section('css')

@endsection

@section('content')
@component('common-components.breadcrumb')
@slot('pagetitle')
Masters
@endslot
@slot('title')
University
@endslot
@endcomponent

<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="d-flex justify-content-between align-items-center mb-3 p-3">
                <h4 class="card-title mb-0">University List</h4>
                @if($permissions?->can_add)
                <a href="{{ route('universities.create') }}" class="btn btn-primary">
                    <i class="uil uil-plus"></i> Create University
                </a>
                @endif
            </div>

            <div class="card-body">


                <table id="datatable" class="table table-bordered dt-responsive nowrap"
                    style="border-collapse: collapse; border-spacing: 0; width: 100%;">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>University Name</th>
                            <th>Code</th>
                            <th>State</th>
                            <th>Email</th>
                            <th>Mobile</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($universities as $key => $university)
                        <tr>
                            <td>{{ $key + 1 }}</td>
                            <td>{{ $university->uni_name }}</td>
                            <td>{{ $university->code }}</td>
                            <td>{{ $university->state_name }}</td>
                            <td>{{ $university->email }}</td>
                            <td>{{ $university->mobile }}</td>
                            <td>
                                @if($university->status == 1)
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
                                            <a class="dropdown-item viewUniversityBtn"
                                                href="javascript:void(0);"
                                                data-id="{{ $university->id }}"
                                                data-name="{{ $university->uni_name }}"
                                                data-code="{{ $university->code }}"
                                                data-state="{{ $university->state_name }}"
                                                data-email="{{ $university->email }}"
                                                data-mobile="{{ $university->mobile }}"
                                                data-status="{{ $university->status == 1 ? 'Active' : 'Inactive' }}">
                                                <i class="uil uil-eye me-1 text-info"></i> View
                                            </a>
                                        </li>
                                        @endif

                                        {{-- EDIT --}}
                                        @if($permissions?->can_edit)
                                        <li>
                                            <a class="dropdown-item"
                                                href="{{ route('universities.edit', encrypt($university->id)) }}">
                                                <i class="uil uil-edit me-1 text-warning"></i> Edit
                                            </a>
                                        </li>
                                        @endif

                                        {{-- DELETE --}}
                                        @if($permissions?->can_delete)
                                        <li>
                                            <form action="{{ route('universities.destroy', $university->id) }}"
                                                method="POST"
                                                class="delete-university-form">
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
    </div>
</div>

<!-- View University Modal -->
<div class="modal fade" id="viewUniversityModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">University Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <table class="table table-bordered mb-0">
                    <tr>
                        <th width="30%">University Name</th>
                        <td id="v_name"></td>
                    </tr>
                    <tr>
                        <th>Code</th>
                        <td id="v_code"></td>
                    </tr>
                    <tr>
                        <th>State</th>
                        <td id="v_state"></td>
                    </tr>
                    <tr>
                        <th>Email</th>
                        <td id="v_email"></td>
                    </tr>
                    <tr>
                        <th>Mobile</th>
                        <td id="v_mobile"></td>
                    </tr>
                    <tr>
                        <th>Status</th>
                        <td id="v_status"></td>
                    </tr>
                </table>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    Close
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@section('script')

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const modal = new bootstrap.Modal(document.getElementById('viewUniversityModal'));

        document.querySelectorAll('.viewUniversityBtn').forEach(btn => {
            btn.addEventListener('click', function() {
                document.getElementById('v_name').innerText = this.dataset.name;
                document.getElementById('v_code').innerText = this.dataset.code;
                document.getElementById('v_state').innerText = this.dataset.state;
                document.getElementById('v_email').innerText = this.dataset.email;
                document.getElementById('v_mobile').innerText = this.dataset.mobile;
                document.getElementById('v_status').innerText = this.dataset.status;

                modal.show();
            });
        });
    });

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