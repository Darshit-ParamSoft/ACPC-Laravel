@extends('layouts.master')

@section('title', 'Create Form')

@section('css')
<link href="{{ URL::asset('/assets/libs/select2/select2.min.css') }}" rel="stylesheet" />

@endsection

@section('content')

@component('common-components.breadcrumb')
@slot('pagetitle') Masters @endslot
@slot('title') Create Form @endslot
@endcomponent



<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-body">
                <!-- <h4 class="card-title mb-4"># Create Form</h4> -->


                <form action="{{ route('forms.store') }}" method="POST">
                    @csrf

                    <div class="row mb-3">
                        <div class="col-md-3">
                            <label class="form-label"><strong>Form Name</strong> <span class="text-danger">*</span></label>
                            <input type="text"
                                name="form_name"
                                class="form-control @error('form_name') is-invalid @enderror"
                                value="{{ old('form_name') }}"
                                placeholder="Enter form name">
                            @error('form_name')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-3">
                            <label class="form-label"><strong>Form Code</strong> <span class="text-danger">*</span></label>
                            <input type="text"
                                name="form_code"
                                class="form-control @error('form_code') is-invalid @enderror"
                                value="{{ old('form_code') }}"
                                placeholder="Enter form code"
                                pattern="^\S*$" <!-- This will match any string without spaces -->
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
                                    value="{{ old('form_icon', 'fas fa-home') }}"
                                    placeholder="fas fa-home">
                                @error('form_icon')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="mt-2">
                                <strong>Preview:</strong> <i id="iconPreview" class="{{ old('form_icon', 'fas fa-home') }} ms-2"></i>
                            </div>
                        </div>
                    </div>


                    <div class="row">
                        <div class="col-xl-6">
                            {{-- Menu Type --}}
                            <div class="mb-4">
                                <label class="form-label d-block"><strong>Menu Type</strong> <span class="text-danger">*</span></label>

                                <input type="hidden" name="menu_type" id="menu_type" value="{{ old('menu_type', 'parent') }}">

                                <div class="btn-group w-100" role="group">
                                    <input type="radio" class="btn-check" name="menu_type_radio" id="parentRadio"
                                        value="parent" {{ old('menu_type', 'parent') == 'parent' ? 'checked' : '' }}>
                                    <label class="btn btn-outline-primary" for="parentRadio">
                                        Parent Menu
                                    </label>

                                    <input type="radio" class="btn-check" name="menu_type_radio" id="nosubRadio"
                                        value="nosub" {{ old('menu_type') == 'nosub' ? 'checked' : '' }}>
                                    <label class="btn btn-outline-success" for="nosubRadio">
                                        Parent Menu No Sub
                                    </label>

                                    <input type="radio" class="btn-check" name="menu_type_radio" id="subRadio"
                                        value="sub" {{ old('menu_type') == 'sub' ? 'checked' : '' }}>
                                    <label class="btn btn-outline-warning" for="subRadio">
                                        Sub Menu
                                    </label>
                                </div>

                                @error('menu_type')
                                <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="col-xl-6">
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
                        </div>
                    </div>

                    {{-- Dynamic Fields --}}
                    <div class="row mb-3" id="dynamicFields">
                        {{-- Fields will be shown/hidden based on menu_type --}}
                    </div>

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
    // Controller Field
    const controllerField = `
        <div class="col-md-4" id="controllerField">
            <label class="form-label"><strong>Controller Name</strong> <span class="text-danger">*</span></label>
            <input type="text"
                name="controller_name"
                class="form-control @error('controller_name') is-invalid @enderror"
                value="{{ old('controller_name') }}"
                placeholder="Enter controller name">
            @error('controller_name')
            <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
    `;

    // Action Field
    const actionField = `
        <div class="col-md-4" id="actionField">
            <label class="form-label"><strong>Action Name</strong> <span class="text-danger">*</span></label>
            <input type="text"
                name="action_name"
                class="form-control @error('action_name') is-invalid @enderror"
                value="{{ old('action_name') }}"
                placeholder="Enter action name">
            @error('action_name')
            <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
    `;

    // Parent Field
    const parentField = `
        <div class="col-md-4" id="parentField">
            <label class="form-label"><strong>Parent Form</strong> <span class="text-danger">*</span></label>
            <select name="parent_id" class="form-select @error('parent_id') is-invalid @enderror">
                <option value="">-- Select Parent --</option>
                @foreach($parentForms as $parent)
                    <option value="{{ $parent->parent_id }}" {{ old('parent_id') == $parent->parent_id ? 'selected' : '' }}>
                        {{ $parent->form_name }}
                    </option>
                @endforeach
            </select>
            @error('parent_id')
            <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
    `;

    // Multiple Select Field (SEPARATED)
    const multipleSelectField = `
       
    <div class="col-md-3" id="multipleSelectField">
        <label class="form-label">Select Or Insert Action</label>
        <select class="select2 form-control select2-multiple" multiple="multiple" name="action_ids[]"
                data-placeholder="Choose ...">
            @foreach($actions as $action)
                <option value="{{ $action->name }}">{{ strtoupper($action->name) }}</option>
            @endforeach
        </select>
    </div>
    `;

    function updateFields(type) {
        const container = $('#dynamicFields');
        container.empty();

        if (type === 'nosub') {
            container.append(controllerField);
            container.append(actionField);
            container.append(multipleSelectField);
        }

        if (type === 'sub') {
            container.append(controllerField);
            container.append(actionField);
            container.append(parentField);
            container.append(multipleSelectField);
        }

        // Re-init Select2 ONLY when visible
        if (type === 'nosub' || type === 'sub') {
            $('.select2').select2({
                width: '100%',
                placeholder: "Choose...",
                tags: true,
                tokenSeparators: [',', ' ']
            });
        }
    }

    $(document).ready(function() {
        updateFields($('#menu_type').val());

        $('input[name="menu_type_radio"]').change(function() {
            $('#menu_type').val($(this).val());
            updateFields($(this).val());
        });

        $('#iconInput').on('input', function() {
            $('#iconPreview').removeClass().addClass($(this).val());
        });


        // Initialize the select2 with multiple selection and tag creation
        $('#stateSelect').select2({
            tags: true, // Enable the tagging feature
            placeholder: "Select or type", // Placeholder text when no option is selected
            width: '100%', // Ensure the dropdown takes the full width
            createTag: function(params) {
                let term = $.trim(params.term);

                // If no term is entered, do not create a tag
                if (term === '') return null;

                // Return a new tag with a custom ID, text, and isNew flag
                return {
                    id: `new:${term}`, // Custom ID format for new tags
                    text: term, // The text of the new tag
                    isNew: true // Flag to indicate it's a newly created tag
                };
            }
        });
    });
</script>
@endsection