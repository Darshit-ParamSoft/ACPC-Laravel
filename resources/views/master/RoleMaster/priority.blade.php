@extends('layouts.master')

@section('content')
<div class="row">
    <div class="col-12">
        <div class="card p-3">

            {{-- Tabs --}}
            <ul class="nav nav-tabs mb-4">

                <li class="nav-item">
                    <a href="{{ route('roles.index') }}"
                       class="nav-link {{ request()->routeIs('roles.index') ? 'active' : '' }}">
                        <i class="fas fa-shield-alt me-1"></i> Role List
                    </a>
                </li>

                <li class="nav-item">
                    <a href="{{ route('roles.priority') }}"
                       class="nav-link {{ request()->routeIs('roles.priority') ? 'active' : '' }}">
                        <i class="fas fa-key me-1"></i> Role Priority
                    </a>
                </li>

            </ul>

            {{-- Priority Content --}}
            <h4 class="card-title">Role Priority Management</h4>

            {{-- your priority table / UI here --}}
            <div class="alert alert-info mt-3">
                Priority page loaded successfully 🚀
            </div>

        </div>
    </div>
</div>
@endsection
