<?php

namespace App\Http\Controllers;

use App\Models\RoleFormPermission;
use App\Models\UniversityMaster;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class UniversityMasterController extends Controller
{
    /* ===============================
     |  PERMISSION CHECK (ADDED)
     ===============================*/
    private function checkPermission($action = 'view')
    {
        $permission = RoleFormPermission::where('role_id', auth()->user()->role_id)
            ->whereHas('form', function ($q) {
                $q->where('form_code', 'UMASTER');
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

    /* ===============================
     |  INDEX
     ===============================*/
    public function index()
    {
        $permissions = $this->checkPermission('view');

        $title = 'University-Master';

        $universities = UniversityMaster::where('is_active', 1)
            ->orderBy('id', 'desc')
            ->get();

        return view(
            'master.UniversityMaster.index',
            compact('title', 'universities', 'permissions')
        );
    }

    /* ===============================
     |  CREATE
     ===============================*/
    public function create()
    {
        $this->checkPermission('add');
        $permissions = $this->checkPermission('view');

        $title = 'Create University';

        $states = DB::table('university_master')
            ->where('status', 1)
            ->orderBy('uni_name')
            ->get();

        return view('master.UniversityMaster.create', compact('title', 'states'));
    }

    /* ===============================
     |  STORE
     ===============================*/
    public function store(Request $request)
    {
        $this->checkPermission('add');

        $validator = Validator::make($request->all(), [
            'uni_name'   => 'required|string|max:255|unique:university_master,uni_name,NULL,id,deleted_date,NULL',
            'state_name' => 'required|string|max:255',
            'code'       => 'required|string|max:50|unique:university_master,code',
            'email'      => 'required|email|max:255|unique:university_master,email',
            'mobile'     => 'required|regex:/^[0-9]{10}$/',
        ], [
            'mobile.regex' => 'Mobile number must be 10 digits.',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput()
                ->with('error', 'Validation failed! Please check the form.');
        }

        $deletedUniversity = UniversityMaster::where('uni_name', $request->uni_name)
            ->whereNotNull('deleted_date')
            ->first();

        if ($deletedUniversity) {
            DB::beginTransaction();
            try {
                $deletedUniversity->update([
                    'state_name'   => $request->state_name,
                    'code'         => $request->code,
                    'email'        => $request->email,
                    'mobile'       => $request->mobile,
                    'status'       => (int) $request->status,
                    'deleted_date' => null,
                    'is_active'    => 1,
                    'last_modify'  => now(),
                    'created_by'   => auth()->id(),
                ]);

                DB::commit();

                return redirect()->route('universities.index')
                    ->with('success', 'University restored and updated successfully!');
            } catch (\Exception $e) {
                DB::rollBack();
                return back()->with('error', $e->getMessage())->withInput();
            }
        }

        DB::beginTransaction();
        try {
            UniversityMaster::create([
                'uni_name'     => $request->uni_name,
                'state_name'   => $request->state_name,
                'code'         => $request->code,
                'email'        => $request->email,
                'mobile'       => $request->mobile,
                'status'       => (int) $request->status,
                'created_by'   => auth()->id(),
                'created_date' => now(),
                'is_active'    => 1,
            ]);

            DB::commit();

            return redirect()->route('universities.index')
                ->with('success', 'University created successfully!');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', $e->getMessage())->withInput();
        }
    }

    /* ===============================
     |  SHOW
     ===============================*/
    public function show($id)
    {
        $this->checkPermission('view');

        $university = UniversityMaster::findOrFail($id);
        return view('master.UniversityMaster.show', compact('university'));
    }

    /* ===============================
     |  EDIT
     ===============================*/
    public function edit($id)
    {
        $this->checkPermission('edit');

        try {
            $id = Crypt::decrypt($id);
        } catch (\Exception $e) {
            abort(404);
        }

        $title = 'Edit University';
        $university = UniversityMaster::findOrFail($id);

        $states = DB::table('university_master')
            ->where('status', 1)
            ->orderBy('uni_name')
            ->get();

        return view('master.UniversityMaster.edit', compact('title', 'university', 'states'));
    }

    /* ===============================
     |  UPDATE
     ===============================*/
    public function update(Request $request, $id)
    {
        $this->checkPermission('edit');

        try {
            $id = Crypt::decrypt($id);
        } catch (\Exception $e) {
            abort(404);
        }

        $university = UniversityMaster::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'uni_name'   => 'required|string|max:255|unique:university_master,uni_name,' . $id,
            'state_name' => 'required|string|max:255',
            'code'       => 'required|string|max:50|unique:university_master,code,' . $id,
            'email'      => 'required|email|max:255|unique:university_master,email,' . $id,
            'mobile'     => 'required|regex:/^[0-9]{10}$/',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $university->update([
            'uni_name'    => $request->uni_name,
            'state_name'  => $request->state_name,
            'code'        => $request->code,
            'email'       => $request->email,
            'mobile'      => $request->mobile,
            'status'      => (int) $request->status,
            'last_modify' => now(),
            'update_date' => now(),
        ]);

        return redirect()->route('universities.index')
            ->with('success', 'University updated successfully!');
    }

    /* ===============================
     |  DELETE
     ===============================*/
    public function destroy($id)
    {
        $this->checkPermission('delete');

        DB::beginTransaction();
        try {
            $university = UniversityMaster::findOrFail($id);
            $university->update([
                'is_active'    => 0,
                'deleted_date' => now(),
                'last_modify' => now(),
            ]);

            DB::commit();

            return redirect()->route('universities.index')
                ->with('success', 'University deleted successfully!');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', $e->getMessage());
        }
    }

    /* ===============================
     |  STATUS TOGGLE
     ===============================*/
    public function toggleStatus(Request $request, $id)
    {
        $this->checkPermission('edit');

        $university = UniversityMaster::findOrFail($id);

        DB::beginTransaction();
        try {
            $newStatus = $university->status == 1 ? 0 : 1;

            $university->update([
                'status'      => $newStatus,
                'last_modify' => now(),
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'status' => $newStatus,
                'status_text' => $newStatus ? 'Active' : 'Inactive',
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }
}
