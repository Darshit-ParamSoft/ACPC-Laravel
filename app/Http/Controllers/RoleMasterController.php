<?php

namespace App\Http\Controllers;

use App\Models\RoleMaster;
use App\Models\FormMaster;
use App\Models\ModuleDetails;
use App\Models\RoleFormPermission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class RoleMasterController extends Controller
{

    /* ===============================
     |  COMMON PERMISSION CHECK
     ===============================*/
    private function checkPermission($action = 'view')
    {
        $permission = RoleFormPermission::where('role_id', auth()->user()->role_id)
            ->whereHas('form', function ($q) {
                $q->where('form_code', 'RMASTER');
            })
            ->first();

        if (!$permission) {
            return redirect()->route('home')
                ->with('error', 'You do not have permission to access this page.')
                ->send();
        }

        if (
            ($action === 'view' && !$permission->can_view) ||
            ($action === 'add' && !$permission->can_add) ||
            ($action === 'edit' && !$permission->can_edit) ||
            ($action === 'delete' && !$permission->can_delete)
        ) {
            return redirect()->route('home')
                ->with('error', 'Unauthorized access.')
                ->send();
        }

        return $permission;
    }


    public function index()
    {
        $roles = RoleMaster::whereNull('deleted_date')
            ->orderBy('priority_order')
            ->paginate(10);

        // Fetch permissions for ROLE MASTER screen
        $permissions = $this->checkPermission('view');


        return view('master.RoleMaster.index', compact('roles', 'permissions'));
    }

    public function create()
    {
        $this->checkPermission('add');
        $permissions = $this->checkPermission('view');
        $title = 'Create New Role';
        return view('master.RoleMaster.create', compact('title'));
    }

    public function store(Request $request)
    {
        // Step 1: Validate role and permissions input
        $validator = Validator::make($request->all(), [
            'role_name'      => 'required|string|max:255|unique:role_master,role_name,NULL,id,deleted_date,NULL',
            'priority_order' => 'required|integer|min:1|max:999|unique:role_master,priority_order,NULL,id,deleted_date,NULL',
            'permissions'    => 'required|array',
        ], [
            'role_name.required' => 'Role name is required',
            'role_name.unique' => 'This role name already exists',
            'priority_order.required' => 'Priority order is required',
            'priority_order.unique' => 'This priority order is already assigned to another role',
            'priority_order.min' => 'Priority must be at least 1',
            'priority_order.max' => 'Priority cannot exceed 999',
            'permissions.required' => 'At least one permission must be selected',
            'permissions.array' => 'Permissions data is invalid',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'errors' => $validator->errors()
            ], 422);
        }

        DB::beginTransaction();
        try {
            // Step 2: Check if the role name already exists and is soft deleted
            $role = RoleMaster::where('role_name', $request->role_name)
                ->whereNotNull('deleted_date')  // Check if it's soft deleted
                ->first();

            if ($role) {
                // If soft-deleted role exists, update it
                $role->update([
                    'priority_order' => $request->priority_order,
                    'is_active'      => 1,
                    'deleted_date'   => null,  // Mark as active again
                    'last_modify'    => now(),
                ]);
            } else {
                // Step 3: Create the role if no soft-deleted record found
                $role = RoleMaster::create([
                    'role_name'      => $request->role_name,
                    'priority_order' => $request->priority_order,
                    'is_active'      => 1,
                    'created_by'     => auth()->id(),
                    'created_date'   => now(),
                    'last_modify'    => now(),
                ]);
            }

            // Step 4: Save permissions if the role creation or update is successful
            foreach ($request->permissions as $formId => $permissions) {
                if (is_array($permissions) && count($permissions) > 0) {
                    RoleFormPermission::create([
                        'role_id'    => $role->id,
                        'form_id'    => $formId,
                        'can_view'   => in_array('view', $permissions) ? 1 : 0,
                        'can_add'    => in_array('create', $permissions) ? 1 : 0,
                        'can_edit'   => in_array('edit', $permissions) ? 1 : 0,
                        'can_delete' => in_array('delete', $permissions) ? 1 : 0,
                        'can_print' => in_array('print', $permissions) ? 1 : 0,
                        'can_full' => in_array('full', $permissions) ? 1 : 0,
                        'created_by' => auth()->id(),
                    ]);
                }
            }

            DB::commit();

            // Return success response with a redirect to the permissions page
            return response()->json([
                'status' => 'success',
                'message' => 'Role created or updated and permissions saved successfully!',
                'redirect' => route('roles.permissions', encrypt($role->id))
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 'error',
                'message' => 'Error creating role and saving permissions: ' . $e->getMessage()
            ], 500);
        }
    }



    public function permissions($id)
    {
        try {
            $id = Crypt::decrypt($id);
        } catch (\Exception $e) {
            abort(404);
        }

        $role = RoleMaster::findOrFail($id);

        // Get all active forms excluding those with menu_type 'parent'
        $forms = FormMaster::where('is_active', 1)
            ->whereNull('deleted_at')
            ->whereIn('menu_type', ['sub', 'nosub'])  // Only 'sub' or 'nosub'
            ->orderBy('menu_order')
            ->get();

        // Group forms by their form_code
        $groupedForms = $forms->groupBy('form_code');

        return view('master.RoleMaster.permissions', compact('role', 'groupedForms'));
    }

    public function show($id)
    {
        $this->checkPermission('view');


        $role = RoleMaster::findOrFail($id);
        $permissions = RoleFormPermission::where('role_id', $id)
            ->with('form')
            ->get();

        return view('master.RoleMaster.show', compact('role', 'permissions'));
    }

    public function edit($id)
    {
        $this->checkPermission('edit');

        try {
            $id = Crypt::decrypt($id);
        } catch (\Exception $e) {
            abort(404);
        }

        $role = RoleMaster::findOrFail($id);
        $title = 'Edit Role';

        return view('master.RoleMaster.edit', compact('title', 'role'));
    }

    public function update(Request $request, $id)
    {
        try {
            $id = Crypt::decrypt($id);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid role ID'
            ], 400);
        }

        $role = RoleMaster::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'role_name'      => 'required|string|max:255|unique:role_master,role_name,' . $id . ',id,deleted_date,NULL',
            'priority_order' => 'required|integer|min:1|max:999|unique:role_master,priority_order,' . $id . ',id,deleted_date,NULL',
            'is_active'      => 'required|in:0,1',
        ], [
            'role_name.required' => 'Role name is required',
            'role_name.unique' => 'This role name already exists',
            'priority_order.required' => 'Priority order is required',
            'priority_order.unique' => 'This priority order is already assigned to another role',
            'priority_order.min' => 'Priority must be at least 1',
            'priority_order.max' => 'Priority cannot exceed 999',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'errors' => $validator->errors()
            ], 422);
        }

        DB::beginTransaction();
        try {
            $role->update([
                'role_name'      => $request->role_name,
                'priority_order' => $request->priority_order,
                'is_active'      => (int) $request->is_active,
                'last_modify'    => now(),
            ]);

            DB::commit();

            return response()->json([
                'status' => 'success',
                'message' => 'Role updated successfully!',
                'redirect' => route('roles.index')
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 'error',
                'message' => 'Error updating role: ' . $e->getMessage()
            ], 500);
        }
    }

    public function editPermissions($id)
    {
        try {
            $id = Crypt::decrypt($id);
        } catch (\Exception $e) {
            abort(404);
        }
        $modules = ModuleDetails::all(); // Get all modules from the database or another source

        $role = RoleMaster::findOrFail($id);

        // Get all active forms excluding those with menu_type 'parent'
        $forms = FormMaster::where('is_active', 1)
            ->whereNull('deleted_at')
            ->whereIn('menu_type', ['sub', 'nosub'])  // Only 'sub' or 'nosub'
            ->orderBy('menu_order')
            ->get();

        // Group forms by their form_code
        $groupedForms = $forms->groupBy('form_code');

        // Get existing permissions for the role
        $existingPermissions = RoleFormPermission::where('role_id', $id)
            ->get()
            ->keyBy('form_id');

        return view('master.RoleMaster.edit-permissions', compact('role', 'groupedForms', 'existingPermissions', 'modules'));
    }

    public function updatePermissions(Request $request, $id)
    {
        try {
            $roleId = Crypt::decrypt($id);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid role ID'
            ], 400);
        }

        $role = RoleMaster::findOrFail($roleId);

        // Validate at least one permission is selected
        $hasPermissions = false;
        if ($request->has('permissions')) {
            foreach ($request->permissions as $permissions) {
                if (is_array($permissions) && count($permissions) > 0) {
                    $hasPermissions = true;
                    break;
                }
            }
        }

        if (!$hasPermissions) {
            return response()->json([
                'status' => 'error',
                'message' => 'Please select at least one permission.'
            ], 422);
        }

        DB::beginTransaction();
        try {
            // Delete existing permissions
            RoleFormPermission::where('role_id', $roleId)->delete();

            // Insert updated permissions
            if ($request->has('permissions')) {
                foreach ($request->permissions as $formId => $permissions) {
                    if (is_array($permissions) && count($permissions) > 0) {
                        RoleFormPermission::create([
                            'role_id'    => $roleId,
                            'form_id'    => $formId,
                            'can_view'   => in_array('view', $permissions) ? 1 : 0,
                            'can_add'    => in_array('create', $permissions) ? 1 : 0,
                            'can_edit'   => in_array('edit', $permissions) ? 1 : 0,
                            'can_delete' => in_array('delete', $permissions) ? 1 : 0,
                            'can_print' => in_array('print', $permissions) ? 1 : 0,
                            'can_full' => in_array('full', $permissions) ? 1 : 0,
                            'created_by' => auth()->id(),
                        ]);
                    }
                }
            }

            DB::commit();

            // return response()->json([
            //     'status' => 'success',
            //     'message' => 'Permissions updated successfully!',
            //     'redirect' => route('roles.index')
            // ]);

            return redirect()->route('roles.index')
                ->with('success', 'Permissions updated successfully!');
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 'error',
                'message' => 'Error updating permissions: ' . $e->getMessage()
            ], 500);
        }
    }

    public function destroy($id)
    {
        DB::beginTransaction();
        try {
            $role = RoleMaster::findOrFail($id);

            $role->update([
                'is_active'     => 0,
                'deleted_date'  => now(),
                'last_modify'   => now(),
            ]);

            DB::commit();

            return redirect()->route('roles.index')
                ->with('success', 'Role deleted successfully!');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Error deleting role: ' . $e->getMessage());
        }
    }

    public function toggleStatus(Request $request, $id)
    {
        $role = RoleMaster::findOrFail($id);

        $role->update([
            'is_active'   => $role->is_active ? 0 : 1,
            'last_modify' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Status updated successfully',
            'new_status' => $role->is_active ? 'Active' : 'Inactive'
        ]);
    }

    public function getForms()
    {
        $forms = FormMaster::where('is_active', 1)
            ->whereNull('deleted_at')
            ->whereIn('menu_type', ['sub', 'nosub'])  // Only 'sub' or 'nosub'
            ->orderBy('menu_order')
            ->get();

        return response()->json([
            'status' => 'success',
            'forms' => $forms
        ]);
    }

    public function getFormsWithPermissions($id)
    {
        try {
            $roleId = Crypt::decrypt($id);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'error' => 'Invalid role ID'], 400);
        }

        $forms = FormMaster::where('is_active', 1)
            ->whereNull('deleted_at')
            ->whereIn('menu_type', ['sub', 'nosub'])  // Only 'sub' or 'nosub'
            ->orderBy('menu_order')
            ->get();

        $permissions = RoleFormPermission::where('role_id', $roleId)
            ->get()
            ->keyBy('form_id');

        return response()->json([
            'status' => 'success',
            'forms' => $forms,
            'permissions' => $permissions
        ]);
    }

    public function checkPriority(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'priority_order' => 'required|integer|min:1|max:999',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'exists' => false,
                'message' => 'Invalid priority value'
            ]);
        }

        // Check if priority already exists (excluding deleted roles)
        $exists = RoleMaster::where('priority_order', $request->priority_order)
            ->whereNull('deleted_date')
            ->exists();

        return response()->json([
            'status' => 'success',
            'exists' => $exists,
            'message' => $exists ? 'Priority already exists' : 'Priority available'
        ]);
    }

    public function storePermissions(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'role_id' => 'required',
            'permissions' => 'required|array',
        ], [
            'permissions.required' => 'Please select at least one permission.',
            'permissions.array' => 'Permissions data is invalid.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $roleId = Crypt::decrypt($request->role_id);
            $role = RoleMaster::findOrFail($roleId);

            // Validate at least one permission is selected
            $hasPermissions = false;
            foreach ($request->permissions as $permissions) {
                if (is_array($permissions) && count($permissions) > 0) {
                    $hasPermissions = true;
                    break;
                }
            }

            if (!$hasPermissions) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Please select at least one permission.'
                ], 422);
            }

            DB::beginTransaction();

            // Insert new permissions
            foreach ($request->permissions as $formId => $permissions) {
                if (is_array($permissions) && count($permissions) > 0) {
                    RoleFormPermission::create([
                        'role_id'    => $roleId,
                        'form_id'    => $formId,
                        'can_view'   => in_array('view', $permissions) ? 1 : 0,
                        'can_add'    => in_array('create', $permissions) ? 1 : 0,
                        'can_edit'   => in_array('edit', $permissions) ? 1 : 0,
                        'can_delete' => in_array('delete', $permissions) ? 1 : 0,
                        'can_print' => in_array('print', $permissions) ? 1 : 0,
                        'can_full' => in_array('full', $permissions) ? 1 : 0,
                        'created_by' => auth()->id(),
                    ]);
                }
            }

            DB::commit();

            return response()->json([
                'status' => 'success',
                'message' => 'Permissions saved successfully!',
                'redirect' => route('roles.index')
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 'error',
                'message' => 'Error saving permissions: ' . $e->getMessage()
            ], 500);
        }
    }

    // Fetch roles for the priority tab
    public function getRolePriority()
    {
        // Fetch roles ordered by their current priority, modify the query as necessary
        $roles = RoleMaster::orderBy('priority_order')->get();
        return response()->json($roles);
    }

    // Save the new role priorities after sorting
    public function saveRolePriority(Request $request)
    {
        $rolesData = $request->input(); // Get data from the AJAX request

        // Update each role priority
        foreach ($rolesData as $roleData) {
            $role = RoleMaster::find($roleData['id']);
            if ($role) {
                $role->priority_order = $roleData['rolePriority'];
                $role->save();
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Role priorities have been saved successfully.'
        ]);
    }
}
