<?php

namespace App\Http\Controllers\Backend\UserRole;

use App\Http\Controllers\Controller;
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use App\Models\User;
use App\Helpers\CurrentUser;
use Auth;
use DB;

class RoleController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        //To check user permission...
        if (!auth()->user()->can('role-list', 'web')) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Oops! Access Denied.',
                    'status_code' => 403
                ], 403);
            }

            return redirect()->route('error.accessDenied');
        }

        $userId = CurrentUser::getUserIdFCU();
        if(Auth::user()->role == 'superadmin'){
            $roles = Role::whereNotIn('name', ['superadmin'])->where('admin_id', $userId)->get();
        }elseif(Auth::user()->role == 'admin'){
            $roles = Role::whereNotIn('name', ['superadmin','admin_admin1'])->where('admin_id', $userId)->get();
        }else{
            $userOwnerId = CurrentUser::getOwnerId();
            $userRoleName = Auth::user()->role;
            $roles = Role::whereNotIn('name', ['superadmin','admin_admin1',$userRoleName])->where('admin_id', $userOwnerId)->get();
        }
        // dd($roles);
        //To API response...
        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Successfully loaded data.',
                'status_code' => 200,
                'roleData'   =>  $roles,
            ], 200);
        }

        return view('backend.userRole.roles.index',compact('roles'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create(Request $request)
    {
        //To check user permission...
        if (!auth()->user()->can('role-create', 'web')) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Oops! Access Denied.',
                    'status_code' => 403
                ], 403);
            }

            return redirect()->route('error.accessDenied');
        }

        if (auth()->user()->hasRole('superadmin')) {
            $permissions = Permission::all();
        } else {
            $permissions = auth()->user()->getAllPermissions();
        }
        $permissionGroups = User::getpermissionGroups();
    
        //To API response...
        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Successfully loaded data.',
                'status_code' => 200,
                'permissionData'   =>  $permissions,
                'permissionGroupData'   =>  $permissionGroups,
            ], 200);
        }

        return view('backend.userRole.roles.create',compact('permissions','permissionGroups'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {  
        //To check user permission...
        if (!auth()->user()->can('role-create', 'web')) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Oops! Access Denied.',
                    'status_code' => 403
                ], 403);
            }

            return redirect()->route('error.accessDenied');
        }

        $userOwnerId = CurrentUser::getOwnerId();

        $validated = $request->validate([
            'name' => [
                'required',
                \Illuminate\Validation\Rule::unique('roles')->where(function ($q) use ($userOwnerId) {
                    return $q->where('admin_id', $userOwnerId);
                })
            ],
            'permissions' => 'nullable',
            'role_type' => auth()->user()->hasRole('superadmin') ? 'required' : 'nullable',
        ]);

        
        $roleName = strtolower($request->input('name'));
        $requestedPermissions = $request->input('permissions', []);

        $spatieRoleName = $roleName . '_admin' . $userOwnerId;
        if (Role::where('name', $spatieRoleName)->where('guard_name', 'web')->exists()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'A role with this name already exists.',
                    'status_code' => 409,
                ], 409);
            }

            Toastr::error('A role with this name already exists.', 'Error', ["progressbar" => true]);
            return back();
        }

        if (auth()->user()->hasRole('superadmin') && $request->role_type == 'primary') {
            $allAdmins = User::where('role', 'admin')->get();
            foreach ($allAdmins as $admin) {
                $adminSpecificRoleName = $roleName . '_admin' . $admin->id;
                
                if (!Role::where('name', $adminSpecificRoleName)->exists()) {
                    $newRole = Role::firstOrCreate(
                        ['name' => $adminSpecificRoleName],
                        [
                            'display_name' => $roleName,
                            'admin_id'     => $admin->id,
                            'guard_name'   => 'web',
                            'role_type'    => 'primary'
                        ]
                    );
                    $newRole->syncPermissions($requestedPermissions);
                }
            }
        }

        $role = Role::create([
            'name'         => $spatieRoleName, 
            'display_name' => $roleName, 
            'admin_id'     => $userOwnerId, 
            'guard_name'   => 'web',
            'role_type'    => auth()->user()->hasRole('superadmin') ? $request->role_type : ''
        ]);
        $role->syncPermissions($requestedPermissions);

        //To API response...
        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Role created successfully.',
                'status_code' => 200,
            ], 200);
        }

        Toastr::success('Role created Successfully.', 'Success', ["progressbar" => true]);
        return redirect()->route('roles.index');
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show(Request $request, $id)
    {
        //To check user permission...
        if (!auth()->user()->can('role-edit', 'web')) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Oops! Access Denied.',
                    'status_code' => 403
                ], 403);
            }

            return redirect()->route('error.accessDenied');
        }

       $singleRoleData = Role::where('id', $id)->first();

        if(isset($singleRoleData) && $singleRoleData != null){
            //To API response...
            if ($request->expectsJson()) {
                return response()->json([
                    'message'   =>  'Role loaded successfully.',
                    'singleRoleData'   => $singleRoleData,
                    'status_code' => 200,
                ], 200);
            }
        }else{
            //To API response...
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Sorry!! Role not found.',
                    'status_code' => 500,
                ], 500);
            }
        }
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit(Request $request, $id)
    {
        //To check user permission...
        if (!auth()->user()->can('role-edit', 'web')) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Oops! Access Denied.',
                    'status_code' => 403
                ], 403);
            }

            return redirect()->route('error.accessDenied');
        }

        $role = Role::find($id);
        $permissionGroups = User::getpermissionGroups();

        //To API response...
        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Successfully loaded data.',
                'status_code' => 200,
                'singleRoleData'   =>  $role,
                'permissionGroupData'   =>  $permissionGroups,
            ], 200);
        }

        return view('backend.userRole.roles.edit',compact('role','permissionGroups'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        if (!auth()->user()->can('role-edit', 'web')) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Oops! Access Denied.',
                    'status_code' => 403
                ], 403);
            }
            return redirect()->route('error.accessDenied');
        }

        $userOwnerId = CurrentUser::getOwnerId();
        $role = Role::where('id', $id)->where('admin_id', $userOwnerId)->firstOrFail();
        
        $validated = $request->validate([
            'name' => [
                'required',
                \Illuminate\Validation\Rule::unique('roles', 'display_name')
                    ->ignore($id)
                    ->where(fn($q) => $q->where('admin_id', $userOwnerId))
            ],
            'permissions' => 'nullable',
            'role_type' => auth()->user()->hasRole('superadmin') ? 'required' : 'nullable',
        ]);

        $roleName = strtolower($validated['name']);
        $spatieRoleName = $roleName . '_admin' . $userOwnerId;
        $requestedPermissions = $request->input('permissions', []);
        $oldDisplayName = $role->getOriginal('display_name');
        
        if (Role::where('name', $spatieRoleName)->where('guard_name', 'web')->where('id', '!=', $id)->exists()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'A role with this name already exists.',
                    'status_code' => 409,
                ], 409);
            }
            Toastr::error('A role with this name already exists.', 'Error');
            return back();
        }
        
        if (auth()->user()->hasRole('superadmin') && $request->role_type == 'primary') {
            $allAdmins = User::where('role', 'admin')->get();
            
            foreach ($allAdmins as $admin) {
                if ($admin->id == $userOwnerId) continue;
                
                $oldSpatieName = $oldDisplayName . '_admin' . $admin->id;
                $newSpatieName = $roleName . '_admin' . $admin->id;

                $targetRole = Role::where('role_type', 'primary')
                          ->where('guard_name', 'web')
                          ->where('name', $oldSpatieName)
                          ->first();
                dd($oldSpatieName);
                if ($targetRole) {
                    $targetRole->update([
                        'name'         => $newSpatieName,
                        'display_name' => $roleName,
                    ]);
                    $targetRole->syncPermissions($requestedPermissions);
                } else {
                    $newRole = Role::firstOrCreate(
                        ['name' => $newSpatieName],
                        [
                            'display_name' => $roleName,
                            'admin_id'     => $admin->id,
                            'role_type'    => 'primary',
                            'guard_name'   => 'web'
                        ]
                    );
                    $newRole->syncPermissions($requestedPermissions);
                }
            }
        }
        
        $role->update([
            'display_name' => $roleName,
            'name'         => $spatieRoleName,
            'role_type'    => auth()->user()->hasRole('superadmin') ? $request->role_type : $role->role_type
        ]);
        $role->syncPermissions($requestedPermissions);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Role updated successfully.',
                'status_code' => 200,
            ], 200);
        }

        Toastr::success('Role updated successfully.', 'Success');
        return redirect()->route('roles.index');
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy(Request $request, $id)
    {
        //To check user permission...
        if (!auth()->user()->can('role-delete', 'web')) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Oops! Access Denied.',
                    'status_code' => 403
                ], 403);
            }

            return redirect()->route('error.accessDenied');
        }

        $role = Role::find($id);
        if (in_array($role->name, ['superadmin','admin'])) {
            Toastr::error('Sorry!! This role you can not be delete.', 'Error', ["progressbar" => true]);
            return redirect()->back();
        }

        if($role->delete()){
            //To API response...
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Role deleted successfully.',
                    'status_code' => 200,
                ], 200);
            }

            Toastr::success('Role deleted successfully.', 'Success', ["progressbar" => true]);
            return redirect()->route('roles.index');
        }else{
            //To API response...
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Sorry!! Something is wrong.',
                    'status_code' => 500,
                ], 500);
            }

            Toastr::error('Sorry!! Something is wrong.', 'Error', ["progressbar" => true]);
            return redirect()->back();
        }
        
    }
}
