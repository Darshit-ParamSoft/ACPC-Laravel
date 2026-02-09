<?php

namespace App\Http\Controllers;

use App\Models\ActionMaster;
use App\Models\FormMaster;
use App\Models\ModuleDetails;
use App\Models\RoleFormPermission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;

class FormMasterController extends Controller
{

    /* =========================
       PERMISSION CHECK (NO LOGIC CHANGE)
    ==========================*/
    private function checkPermission($action = 'view')
    {
        $permission = RoleFormPermission::where('role_id', auth()->user()->role_id)
            ->whereHas('form', function ($q) {
                $q->where('form_code', 'SSCREEN');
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


    /**
     * Display a listing of the resource.
     */
    public function index()
    {

        $title = 'Form Master';
        // Fetch permissions for ROLE MASTER screen
        $permissions = $this->checkPermission('view');
        $modules = ModuleDetails::all(); // Get all modules from the database or another source

    $forms = FormMaster::with(['parent', 'module'])
            ->orderBy('menu_order')
            ->get();
        return view('master.FormMaster.index', compact('title', 'forms', 'permissions', 'modules'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $this->checkPermission('add');
        $permissions = $this->checkPermission('view');
        $title = 'Create Form';
        $parentForms = FormMaster::where('menu_type', 'parent')
            // ->whereNull('parent_id')
            ->get();
        $actions = ActionMaster::where('is_active', 1)->get(); // Fetch actions
        $modules = ModuleDetails::all(); // Get all modules from the database or another source

        return view('master.FormMaster.create', compact('title', 'parentForms', 'actions', 'modules'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $rules = [
            'form_name'  => 'required|string|max:200',
            'form_code' => 'required|string|max:200|unique:form_master,form_code|regex:/^\S*$/',
            'form_icon'  => 'nullable|string|max:200',
            'menu_type'  => 'required|in:parent,nosub,sub',
            'module' => 'required|exists:module_details,id', // Validation for module_id

        ];

        // Additional validation based on menu_type
        if ($request->menu_type === 'sub') {
            $rules['parent_id'] = 'required|exists:form_master,parent_id';
        }

        if ($request->menu_type === 'nosub' || $request->menu_type === 'sub') {
            $rules['controller_name'] = 'required|string|max:200';
            $rules['action_name'] = 'required|string|max:200';
        }

        $validated = $request->validate($rules);

        // Calculate the `parent_id` for parent or parent-no-sub menus
        $parent_id = $this->handleParentIdLogic($request);

        // Calculate the `menu_order` for submenus
        $menu_order = $this->handleMenuOrderLogic($request);

        // Handle action_ids and store in form_master table
        $actionIds = [];
        if ($request->has('action_ids') && !empty($request->action_ids)) {
            foreach ($request->action_ids as $action) {
                $actionMaster = ActionMaster::firstOrCreate(
                    ['name' => strtoupper($action)], // Ensure action name is stored in uppercase
                    ['created_by' => auth()->id()]
                );
                $actionIds[] = $actionMaster->id; // Collect action IDs
            }
        }

        // Serialize action IDs into a comma-separated string
        $actionIdsSerialized = implode(',', $actionIds);

        // Debugging: Check if actionIdsSerialized is correct
        // dd($actionIdsSerialized);

        // Create new FormMaster entry
        $formMaster = FormMaster::create([
            'form_name'       => $validated['form_name'],
            'form_code'       => $validated['form_code'],
            'form_icon'       => $validated['form_icon'] ?? null,
            'menu_order'      => $menu_order,
            'controller_name' => $validated['controller_name'] ?? null,
            'action_name'     => $validated['action_name'] ?? null,
            'parent_id'       => $parent_id,
            'menu_type'       => $request->menu_type,
            'module_id'       => $validated['module'],  // Store module_id
            'is_menu'         => in_array($request->menu_type, ['parent', 'nosub']),
            'is_active'       => 1,
            'created_by'      => auth()->id(),
        ]);

        // Manually update the action_id column after creation (if necessary)
        $formMaster->update([
            'action_id' => $actionIdsSerialized,
        ]);

        return redirect()->route('forms.index')->with('success', 'Form created successfully');
    }


    /**
     * Handle Parent ID Logic (for parent and no-sub menus)
     */
    private function handleParentIdLogic(Request $request)
    {
        // If it's a parent or no-sub menu, calculate the next available parent_id
        if ($request->menu_type === 'parent' || $request->menu_type === 'nosub') {
            $maxParentId = FormMaster::whereIn('menu_type', ['parent', 'nosub'])->max('parent_id') ?? 0;
            return $maxParentId + 1; // Increment the max parent_id
        }

        // If it's a submenu, use the provided parent_id
        return $request->parent_id;
    }

    /**
     * Handle Menu Order Logic (for submenus)
     */
    private function handleMenuOrderLogic(Request $request)
    {
        // If it's a submenu, calculate the menu_order based on the parent_id
        if ($request->menu_type === 'sub' && $request->has('parent_id') && $request->parent_id !== null) {
            $maxMenuOrderSub = FormMaster::where('parent_id', $request->parent_id)->max('menu_order') ?? 0;
            return $maxMenuOrderSub + 1; // Increment the max menu_order
        }

        // For parent or no-sub menus, set the menu_order to 0
        return 0;
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    {
        $title = 'Edit Form';
        $permissions = $this->checkPermission('view');

        try {
            $id = Crypt::decrypt($id);
        } catch (\Exception $e) {
            abort(404);
        }

        $form = FormMaster::findOrFail($id);

        // Convert stored action IDs (comma-separated string) to an array of action NAMES for the edit form
        if (!empty($form->action_id)) {
            $actionIds = array_filter(explode(',', $form->action_id));
            $selectedActions = ActionMaster::whereIn('id', $actionIds)->pluck('name')->toArray();
        } else {
            $selectedActions = [];
        }

        $parents = FormMaster::where('menu_type', 'parent')
            ->where('id', '!=', $id)
            ->where('is_active', 1)
            ->orderBy('menu_order')
            ->get();

        $actions = ActionMaster::where('is_active', 1)->get();
        $modules = ModuleDetails::all(); // Get all modules from the database or another source

        return view(
            'master.FormMaster.edit',
            compact('title', 'form', 'parents', 'actions', 'selectedActions', 'modules')
        );
    }





    /**
     * Update the specified resource in storage.
     */
    // public function update(Request $request, $id)
    // {
    //     try {
    //         // Decrypt the ID
    //         $id = Crypt::decrypt($id);
    //     } catch (\Exception $e) {
    //         return redirect()->route('forms.index')
    //             ->with('error', 'Invalid request');
    //     }

    //     $form = FormMaster::findOrFail($id);

    //     // Common validation rules
    //     $rules = [
    //         'form_name'  => 'required|string|max:200',
    //         'form_code'  => 'required|string|max:200|unique:form_master,form_code|regex:/^\S*$/' . $id,
    //         'form_icon'  => 'nullable|string|max:200',
    //         'menu_type'  => 'required|in:parent,nosub,sub',
    //     ];

    //     // Additional validation for 'sub' and 'nosub' menu types
    //     if ($request->menu_type === 'sub') {
    //         $rules['parent_id'] = 'required|exists:form_master,id';
    //         $rules['controller_name'] = 'required|string|max:200';
    //         $rules['action_name'] = 'required|string|max:200';
    //     }

    //     if ($request->menu_type === 'nosub') {
    //         $rules['controller_name'] = 'required|string|max:200';
    //         $rules['action_name'] = 'required|string|max:200';
    //     }

    //     // Perform the validation
    //     $validated = $request->validate($rules);

    //     // ================= MENU TYPE CONVERSION RULES =================

    //     // Parent menu restrictions
    //     if ($form->menu_type === 'parent') {

    //         $hasSubmenus = FormMaster::where('parent_id', $form->id)->exists();

    //         if ($hasSubmenus && $request->menu_type !== 'parent') {
    //             return redirect()->back()
    //                 ->withInput()
    //                 ->with('warning', 'Parent menu with sub menus cannot be converted. Remove sub menus first.');
    //         }
    //     }

    //     // NoSub menu restrictions
    //     if ($form->menu_type === 'nosub') {

    //         if ($request->menu_type === 'parent') {
    //             return redirect()->back()
    //                 ->withInput()
    //                 ->with('warning', 'No Sub menu can only be converted to Sub menu.');
    //         }
    //     }

    //     // Sub menu restrictions
    //     if ($form->menu_type === 'sub') {

    //         if ($request->menu_type === 'parent') {
    //             return redirect()->back()
    //                 ->withInput()
    //                 ->with('warning', 'Sub menu cannot be converted to Parent menu.');
    //         }
    //     }


    //     // Calculate `parent_id` based on the selected menu type
    //     if ($request->menu_type === 'parent' || $request->menu_type === 'nosub') {
    //         $maxParentId = FormMaster::whereIn('menu_type', ['parent', 'nosub'])->max('parent_id') ?? 0;
    //         $parent_id = $maxParentId + 1;
    //     } else {
    //         // For submenus, use the provided parent_id
    //         $parent_id = $request->parent_id;
    //     }

    //     // Calculate `menu_order` based on the selected menu type
    //     if ($request->menu_type === 'sub' && $request->has('parent_id') && $request->parent_id !== null) {
    //         // Submenu: find the max menu_order for this parent_id and increment it
    //         $maxMenuOrderSub = FormMaster::where('parent_id', $parent_id)->max('menu_order') ?? 0;
    //         $menu_order = $maxMenuOrderSub + 1;
    //     } else {
    //         // Parent or no-sub: increment the general menu_order
    //         $menu_order = 0;
    //     }

    //     // Update the form record
    //     $form->update([
    //         'form_name'       => $validated['form_name'],
    //         'form_code'       => $validated['form_code'],
    //         'form_icon'       => $validated['form_icon'] ?? null,
    //         'controller_name' => $validated['controller_name'] ?? null,
    //         'action_name'     => $validated['action_name'] ?? null,
    //         'parent_id'       => $parent_id,
    //         'menu_order'      => $menu_order,
    //         'menu_type'       => $request->menu_type,
    //         'is_menu'         => in_array($request->menu_type, ['parent', 'nosub']),
    //         'is_active'       => 1,
    //         'update_date'     => now(),
    //     ]);

    //     return redirect()->route('forms.index')->with('success', 'Form updated successfully');
    // }

public function update(Request $request, $id)
{
    try {
        // Decrypt the ID
        $id = Crypt::decrypt($id);
    } catch (\Exception $e) {
        return redirect()->route('forms.index')
            ->with('error', 'Invalid request');
    }

    $formMaster = FormMaster::findOrFail($id);

    // Common validation rules
    $rules = [
        'form_name'  => 'required|string|max:200',
        'form_icon'  => 'nullable|string|max:200',
        'menu_type'  => 'required|in:parent,nosub,sub',
    ];

    // Additional validation for 'sub' and 'nosub' menu types
    if ($request->menu_type === 'sub') {
        $rules['parent_id'] = 'required|exists:form_master,id';
        $rules['controller_name'] = 'required|string|max:200';
        $rules['action_name'] = 'required|string|max:200';
    }

    if ($request->menu_type === 'nosub') {
        $rules['controller_name'] = 'required|string|max:200';
        $rules['action_name'] = 'required|string|max:200';
    }

    // Perform the validation
    $validated = $request->validate($rules);

    // ================= MENU TYPE CONVERSION RULES =================

    // Parent menu restrictions
    if ($formMaster->menu_type === 'parent') {
        $hasSubmenus = FormMaster::where('parent_id', $formMaster->id)->exists();

        if ($hasSubmenus && $request->menu_type !== 'parent') {
            return redirect()->back()
                ->withInput()
                ->with('warning', 'Parent menu with submenus cannot be converted. Remove submenus first.');
        }
    }

    // Handle action_ids and store them in form_master table
    $actionIds = [];

    if ($request->has('action_id') && !empty($request->action_id)) {
        // Iterate over each action and store them in ActionMaster if not present
        foreach ($request->action_id as $action) {
            // First, ensure the action exists or create it
            // We make sure the name is in uppercase and stored correctly
            $actionMaster = ActionMaster::firstOrCreate(
                ['name' => strtoupper($action)], // Ensure action name is stored in uppercase
                ['created_by' => auth()->id()]   // If the action doesn't exist, we create it
            );

            // Add the action ID to the actionIds array
            $actionIds[] = $actionMaster->id;
        }
    }

    // Debugging Step: Check the $actionIds array
    // dd($actionIds); // This should show you the correct action IDs being populated

    // Serialize the action IDs for storage (comma-separated string)
    $actionIdsSerialized = implode(',', $actionIds);

    // Now, update the form record with the action_id field included
    $formMaster->update([
        'form_name'       => $validated['form_name'],
        'form_icon'       => $validated['form_icon'] ?? null,
        'controller_name' => $validated['controller_name'] ?? null,
        'action_name'     => $validated['action_name'] ?? null,
        'parent_id'       => $request->parent_id ?? null,
        'menu_order'      => 0, // Set menu order as needed
        'menu_type'       => $request->menu_type,
        'is_menu'         => in_array($request->menu_type, ['parent', 'nosub']),
        'is_active'       => 1,
        'update_date'     => now(),
        'action_id'       => $actionIdsSerialized, // Store the serialized action IDs
    ]);

    // Success: Redirect with message
    return redirect()->route('forms.index')->with('success', 'Form updated successfully');
}






    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        try {
            $id = Crypt::decrypt($id);
        } catch (\Exception $e) {
            return redirect()->route('forms.index')
                ->with('error', 'Invalid request.');
        }

        $form = FormMaster::findOrFail($id);

        // Optional: prevent delete if child exists
        if (FormMaster::where('parent_id', $id)->exists()) {
            return redirect()->route('forms.index')
                ->with('error', 'Cannot delete. Child forms exist.');
        }

        $form->delete();

        return redirect()->route('forms.index')
            ->with('success', 'Form deleted successfully.');
    }

    // // Fetch the menu priority order
    // public function getMenuPriority()
    // {
    //     // Fetch all active menus
    //     $menus = FormMaster::where('is_active', 1)
    //         ->orderBy('menu_order')  // Order by MenuOrder
    //         ->get();

    //     // Separate parent menus (those that are either parent or nosub)
    //     $parentMenus = $menus->filter(function ($menu) {
    //         return $menu->menu_type == 'parent' || $menu->menu_type == 'nosub';
    //     });

    //     // Map parent menus with their children (submenus)
    //     $menuData = $parentMenus->map(function ($parent) use ($menus) {
    //         // Get children (submenus) of this parent menu
    //         $children = $menus->filter(function ($submenu) use ($parent) {
    //             return $submenu->menu_type == 'sub' && $submenu->parent_id == $parent->id;
    //         });

    //         // Format parent menu with its children
    //         return [
    //             'menu_id' => $parent->id,
    //             'form_name' => $parent->form_name,
    //             'form_code' => $parent->form_code,
    //             'form_icon' => $parent->form_icon,
    //             'menu_order' => $parent->menu_order,
    //             'controller_name' => $parent->controller_name,
    //             'action_name' => $parent->action_name,
    //             'menu_type' => $parent->menu_type,
    //             'parent_id' => $parent->parent_id,
    //             'children' => $children->map(function ($child) {
    //                 return [
    //                     'menu_id' => $child->id,
    //                     'form_name' => $child->form_name,
    //                     'controller_name' => $child->controller_name,
    //                     'action_name' => $child->action_name,
    //                     'menu_order' => $child->menu_order,
    //                     'parent_id' => $child->parent_id,
    //                 ];
    //             })->toArray(),
    //         ];
    //     });
    //     // echo '<pre>';
    //     // print_r($menuData);
    //     // exit;
    //     return response()->json($menuData);
    // }

    public function getMenuPriority()
    {
        // Fetch all active menus ordered by menu_order
        $menus = FormMaster::where('is_active', 1)
            ->orderBy('menu_order')
            ->get();

        // Separate parent menus (those that are either parent or nosub)
        $parentMenus = $menus->filter(function ($menu) {
            return $menu->menu_type == 'parent' || $menu->menu_type == 'nosub';
        });

        // Map parent menus with their children (submenus)
        $menuData = $parentMenus->map(function ($parent) use ($menus) {
            // Get children (submenus) of this parent menu
            $children = $menus->filter(function ($submenu) use ($parent) {
                return $submenu->menu_type == 'sub' && $submenu->parent_id == $parent->id;
            });

            // Convert the children from object to array (if it's an object)
            $childrenArray = $children->isEmpty() ? [] : $children->values()->toArray();

            // Format parent menu with its children
            return [
                'menu_id' => $parent->id,
                'form_name' => $parent->form_name,
                'form_code' => $parent->form_code,
                'form_icon' => $parent->form_icon,
                'menu_order' => $parent->menu_order,
                'controller_name' => $parent->controller_name,
                'action_name' => $parent->action_name,
                'menu_type' => $parent->menu_type,
                'parent_id' => $parent->parent_id,
                'children' => $childrenArray, // Ensure children is always an array
            ];
        });

        // Return the data as JSON response
        return response()->json($menuData);
    }


    // Save the menu priority
    public function saveMenuPriority(Request $request)
    {
        // dd($request->all());
        $data = $request->all();  // Get all the data sent from the front end

        try {
            foreach ($data as $item) {
                // Find the menu by its ID
                $menu = FormMaster::find($item['FormId']);
                if ($menu) {
                    // Update the menu order
                    $menu->menu_order = $item['MenuOrder'];

                    // Set the parent_id for submenus, otherwise leave as null for parent menus
                    if (isset($item['ParentId'])) {
                        $menu->parent_id = $item['ParentId'];  // Set parent_id for submenu
                    } else {
                        $menu->parent_id = null;  // Parent menus have no parent_id
                    }

                    // Save the updated menu
                    $menu->save();
                }
            }

            return response()->json(['success' => true, 'message' => 'Menu priority updated successfully']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Something went wrong: ' . $e->getMessage()]);
        }
    }
}
