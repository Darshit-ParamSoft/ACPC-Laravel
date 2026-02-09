<?php

namespace App\Services;

use App\Models\FormMaster;
use App\Models\RoleFormPermission;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

// class MenuService
// {
//     public static function getRoleMenus()
//     {
//         $roleId = Auth::user()->Role_id;

//         Log::info('Sidebar Debug: Role Check', [
//             'Role_id_raw' => Auth::user()->Role_id,
//             'role_id_accessor' => Auth::user()->role_id,
//         ]);

//         /**
//          * 1️⃣ Allowed Forms (can_view = 1)
//          */
//         $allowedForms = RoleFormPermission::with('form')
//             ->where('role_id', $roleId)
//             ->where('can_view', 1)
//             ->whereHas('form', function ($q) {
//                 $q->where('is_active', 1);
//             })
//             ->get()
//             ->map(function ($perm) {
//                 return array_merge(
//                     $perm->form->toArray(),
//                     [
//                         'can_view'   => $perm->can_view,
//                         'can_add'    => $perm->can_add,
//                         'can_edit'   => $perm->can_edit,
//                         'can_delete' => $perm->can_delete,
//                     ]
//                 );
//             });

//         Log::info('Sidebar Debug: Raw RoleFormPermission', [
//             'count' => RoleFormPermission::where('role_id', $roleId)->count(),
//             'can_view_count' => RoleFormPermission::where('role_id', $roleId)
//                 ->where('can_view', 1)
//                 ->count(),
//         ]);
//         Log::info('Sidebar Debug: Allowed Forms', [
//             'allowedForms' => $allowedForms->toArray()
//         ]);


//         /**
//          * 2️⃣ Find Parent IDs used by submenus
//          */
//         $parentIds = $allowedForms
//             ->where('menu_type', 'sub')
//             ->pluck('parent_id')
//             ->filter()
//             ->unique();

//         /**
//          * 3️⃣ Fetch Parent Menus
//          */
//         $parentMenus = FormMaster::whereIn('id', $parentIds)
//             ->where('menu_type', 'parent')
//             ->where('is_active', 1)
//             ->get()
//             ->map(function ($menu) {
//                 return array_merge(
//                     $menu->toArray(),
//                     [
//                         'can_view'   => 1,
//                         'can_add'    => 0,
//                         'can_edit'   => 0,
//                         'can_delete' => 0,
//                     ]
//                 );
//             });
//         Log::info('Sidebar Debug: Parent Menus', [
//             'parentMenus' => $parentMenus->toArray()
//         ]);


//         /**
//          * 4️⃣ Merge + Sort
//          */
//         $menus = collect($allowedForms)
//             ->merge($parentMenus)
//             ->sortBy([
//                 ['parent_id', 'asc'],
//                 ['menu_order', 'asc'],
//             ])
//             ->values();

//         /**
//          * 5️⃣ Group by Parent
//          */
//         Log::info('Sidebar Debug: Final Sidebar Menus', [
//             'menus' => $menus->toArray(),
//             'grouped' => $menus->groupBy('parent_id')->toArray(),
//         ]);

//         return $menus->groupBy('parent_id');
//     }
// }

class MenuService
{
    public static function getRoleMenus()
    {
        $roleId = Auth::user()->role_id;

        // 1️⃣ All forms user can view
        $allowedForms = FormMaster::query()
            ->join('role_form_permissions as rfp', 'rfp.form_id', '=', 'form_master.id')
            ->where('rfp.role_id', $roleId)
            ->where('rfp.can_view', 1)
            ->where('form_master.is_active', 1)
            ->whereNull('form_master.deleted_at')
            ->whereNull('rfp.deleted_at')
            ->select([
                'form_master.id as menu_id',
                'form_master.parent_id',
                'form_master.menu_type',
                'form_master.form_name',
                'form_master.form_code',
                'form_master.form_icon',
                'form_master.menu_order',
                'form_master.controller_name',
                'form_master.action_name',
                'rfp.can_view',
                'rfp.can_add',
                'rfp.can_edit',
                'rfp.can_delete',
            ])
            ->get();



        // 2️⃣ Get parent menus of allowed submenus
        $parentIds = $allowedForms
            ->where('menu_type', 'sub')
            ->pluck('parent_id')
            ->unique()
            ->toArray();



        $parentMenus = FormMaster::query()
            ->whereIn('id', $parentIds)
            ->where('is_active', 1)
            ->whereNull('deleted_at')
            ->select([
                'id as menu_id',
                'parent_id',
                'menu_type',
                'form_name',
                'form_code',
                'form_icon',
                'menu_order',
                'controller_name',
                'action_name',
            ])
            ->get();


        $allowedForms = $allowedForms
            ->groupBy('menu_id')
            ->map(function ($rows) {
                return (object) [
                    'menu_id'    => $rows->first()->menu_id,
                    'parent_id'  => $rows->first()->parent_id,
                    'menu_type'  => $rows->first()->menu_type,
                    'form_name'  => $rows->first()->form_name,
                    'form_code'  => $rows->first()->form_code,
                    'form_icon'  => $rows->first()->form_icon,
                    'menu_order' => $rows->first()->menu_order,
                    'controller_name' => $rows->first()->controller_name,
                    'action_name'     => $rows->first()->action_name,

                    // 🔥 merge permissions correctly
                    'can_view'   => $rows->max('can_view'),
                    'can_add'    => $rows->max('can_add'),
                    'can_edit'   => $rows->max('can_edit'),
                    'can_delete' => $rows->max('can_delete'),
                ];
            })
            ->values();


        $allMenus = $allowedForms->merge($parentMenus)
            ->unique('menu_id') // remove duplicates
            ->sortBy('menu_order')
            ->values();
        // reindex keys

        // dd($allMenus->toArray());

        // 4️⃣ Build submenu lookup
        $submenuLookup = $allMenus
            ->where('menu_type', 'sub')
            ->groupBy('parent_id');

        // 5️⃣ Attach children to parents
        $sideMenus = $allMenus
            ->whereIn('menu_type', ['parent', 'nosub'])
            ->map(function ($parent) use ($submenuLookup) {
                return [
                    'menu_id'    => $parent->menu_id,
                    'form_name'  => $parent->form_name,
                    'form_code'  => $parent->form_code,
                    'form_icon'  => $parent->form_icon,
                    'controller' => $parent->controller_name,
                    'action'     => $parent->action_name,
                    'menu_type'  => $parent->menu_type,
                    'parent_id'  => $parent->parent_id,
                    'menu_order' => $parent->menu_order,
                    'can_view'   => $parent->can_view ?? 1, // parent without explicit permission
                    'can_add'    => $parent->can_add ?? 0,
                    'can_edit'   => $parent->can_edit ?? 0,
                    'can_delete' => $parent->can_delete ?? 0,
                    'children'   => isset($submenuLookup[$parent->menu_id])
                        ? $submenuLookup[$parent->menu_id]->sortBy('menu_order')->values()->toArray()
                        : [],
                ];
            })->values();
        // dd($sideMenus->toArray());

        return $sideMenus;
    }
}
