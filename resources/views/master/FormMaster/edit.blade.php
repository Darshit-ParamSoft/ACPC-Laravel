@extends('layouts.master')

@section('title', 'Edit Form')
@section('css')
<link href="{{ URL::asset('/assets/libs/select2/select2.min.css') }}" rel="stylesheet" />
@endsection

@section('content')
@component('common-components.breadcrumb')
@slot('pagetitle') Masters @endslot
@slot('title') Edit Form @endslot
@endcomponent

<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-body">
                <h4 class="card-title mb-4"># Edit Form</h4>

                @if(session('warning'))
                <div class="alert alert-warning alert-dismissible fade show" role="alert">
                    <i class="mdi mdi-alert-outline me-2"></i>
                    {{ session('warning') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
                @endif

                <form action="{{ route('forms.update', encrypt($form->id)) }}" method="POST">
                    @csrf
                    @method('PUT')

                    {{-- FORM NAME & CODE --}}
                    <div class="row mb-3">
                        <div class="col-md-3">
                            <label class="form-label"><strong>Form Name</strong></label>
                            <input type="text"
                                name="form_name"
                                class="form-control @error('form_name') is-invalid @enderror"
                                value="{{ old('form_name', $form->form_name) }}"
                                placeholder="Enter form name">

                            @error('form_name')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-3">
                            <label class="form-label"><strong>Form Code</strong></label>
                            <input type="text"
                                name="form_code"
                                class="form-control @error('form_code') is-invalid @enderror"
                                value="{{ old('form_code', $form->form_code) }}"
                                placeholder="Enter form code"
                                pattern="^\S*$"
                                disabled>
                            <strong>Note: No spaces allowed in form code</strong>
                            @error('form_code')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-3">
                            <label class="form-label"><strong>Form Icon</strong></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-icons"></i></span>
                                <input type="text"
                                    name="form_icon"
                                    id="iconInput"
                                    class="form-control @error('form_icon') is-invalid @enderror"
                                    value="{{ old('form_icon', $form->form_icon) }}"
                                    placeholder="fas fa-home">
                                @error('form_icon')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="mt-2">
                                <strong>Preview:</strong> <i id="iconPreview" class="{{ old('form_icon', $form->form_icon) }} ms-2"></i>
                            </div>
                        </div>
                    </div>

                    {{-- MENU TYPE --}}
                    <div class="row mb-3">
                        <div class="col-xl-6">
                            <label class="form-label d-block"><strong>Menu Type</strong></label>
                            <input type="hidden" name="menu_type" id="menu_type" value="{{ old('menu_type', $form->menu_type) }}">

                            <div class="btn-group w-100" role="group">
                                <input type="radio" class="btn-check" name="menu_type_radio" id="parentRadio" value="parent" {{ old('menu_type', $form->menu_type) == 'parent' ? 'checked' : '' }}>
                                <label class="btn btn-outline-primary" for="parentRadio">Parent Menu</label>

                                <input type="radio" class="btn-check" name="menu_type_radio" id="nosubRadio" value="nosub" {{ old('menu_type', $form->menu_type) == 'nosub' ? 'checked' : '' }}>
                                <label class="btn btn-outline-success" for="nosubRadio">Parent Menu No Sub</label>

                                <input type="radio" class="btn-check" name="menu_type_radio" id="subRadio" value="sub" {{ old('menu_type', $form->menu_type) == 'sub' ? 'checked' : '' }}>
                                <label class="btn btn-outline-warning" for="subRadio">Sub Menu</label>
                            </div>
                            @error('menu_type')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-xl-6">
                            <div class="col-md-8">
                                <label class="form-label"><strong>Select Module</strong> <span class="text-danger">*</span></label>
                                <select name="module" class="form-select @error('module') is-invalid @enderror" disabled>
                                    <option value="">-- Select Module --</option>
                                    @foreach($modules as $module)
                                    <option value="{{ $module->id }}" {{ old('module', $form->module_id) == $module->id ? 'selected' : '' }}>
                                        {{ $module->name }}
                                    </option>
                                    @endforeach
                                </select>
                                @error('module')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    {{-- CONTROLLER / ACTION / PARENT --}}
                    <div class="row mb-3">
                        <div class="col-md-4 d-none" id="controllerDiv">
                            <label class="form-label"><strong>Controller Name</strong></label>
                            <input type="text"
                                name="controller_name"
                                class="form-control @error('controller_name') is-invalid @enderror"
                                value="{{ old('controller_name', $form->controller_name) }}"
                                placeholder="Enter controller name">
                            @error('controller_name')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-4 d-none" id="actionDiv">
                            <label class="form-label"><strong>Action Name</strong></label>
                            <input type="text"
                                name="action_name"
                                class="form-control @error('action_name') is-invalid @enderror"
                                value="{{ old('action_name', $form->action_name) }}"
                                placeholder="Enter action name">
                            @error('action_name')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-4 d-none" id="parentModuleDiv">
                            <label class="form-label"><strong>Parent Form</strong></label>
                            <select name="parent_id" class="form-select @error('parent_id') is-invalid @enderror">
                                <option value="">-- None --</option>
                                @foreach($parents as $parent)
                                <option value="{{ $parent->id }}" {{ old('parent_id', $form->parent_id) == $parent->id ? 'selected' : '' }}>
                                    {{ $parent->form_name }}
                                </option>
                                @endforeach
                            </select>
                            @error('parent_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-3 d-none" id="multipleSelectField">
                            <label class="form-label"><strong>Select Or Insert Action</strong></label>
                            <select id="actionSelect" class="form-control" name="action_id[]" multiple="multiple">
                                @foreach($selectedActions as $value)
                                    <option value="{{ $value }}" selected>{{ strtoupper($value) }}</option>
                                @endforeach

                                @foreach($actions as $action)
                                    @if(!in_array($action->name, $selectedActions))
                                        <option value="{{ $action->name }}">{{ strtoupper($action->name) }}</option>
                                    @endif
                                @endforeach
                            </select>
                        </div>
                    </div>

                    {{-- ACTIONS --}}
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">Save</button>
                        <a href="{{ route('forms.index') }}" class="btn btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@section('script')
<script src="{{ URL::asset('/assets/libs/select2/select2.min.js') }}"></script>
<script>
    let actionSelectInitialized = false;

    function initActionSelect() {
        if (!actionSelectInitialized) {
            $('#actionSelect').select2({
                tags: true,
                placeholder: "Select or insert action",
                width: '100%',
                tokenSeparators: [',', ' '],
                createTag: function(params) {
                    let term = $.trim(params.term);
                    if (term === '') return null;

                    return {
                        id: term.toLowerCase(),
                        text: term.toUpperCase(),
                        newTag: true
                    };
                }
            });

            actionSelectInitialized = true;
        }
    }

    function toggleFields(type) {
        $('#controllerDiv,#actionDiv,#parentModuleDiv,#multipleSelectField').addClass('d-none');

        if (type === 'sub') {
            $('#controllerDiv,#actionDiv,#parentModuleDiv,#multipleSelectField').removeClass('d-none');
            initActionSelect();
        }

        if (type === 'nosub') {
            $('#controllerDiv,#actionDiv,#multipleSelectField').removeClass('d-none');
            initActionSelect();
        }
    }

    $('input[name="menu_type_radio"]').on('change', function() {
        let type = $(this).val();
        $('#menu_type').val(type);
        toggleFields(type);
    });

    $(document).ready(function() {
        toggleFields($('#menu_type').val());
    });
</script>
@endsection
 