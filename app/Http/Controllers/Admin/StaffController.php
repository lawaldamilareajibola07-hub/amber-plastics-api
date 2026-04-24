<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\ActivityLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Spatie\Permission\Models\Role;

class StaffController extends Controller
{
    // Get all staff
    public function index(Request $request)
    {
        $query = User::with('roles')
            ->where('account_type', 'staff')
            ->orderBy('created_at', 'desc');

        // Filter by role
        if ($request->role) {
            $query->whereHas('roles', function ($q) use ($request) {
                $q->where('name', $request->role);
            });
        }

        // Filter by status
        if ($request->status) {
            $query->where('status', $request->status);
        }

        // Search
        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('first_name', 'like', '%' . $request->search . '%')
                  ->orWhere('last_name', 'like', '%' . $request->search . '%')
                  ->orWhere('email', 'like', '%' . $request->search . '%')
                  ->orWhere('phone', 'like', '%' . $request->search . '%');
            });
        }

        $staff = $query->paginate(20);

        return response()->json([
            'success' => true,
            'data'    => $staff,
        ]);
    }

    // Get single staff member
    public function show($id)
    {
        $staff = User::with('roles')
            ->where('account_type', 'staff')
            ->find($id);

        if (!$staff) {
            return response()->json([
                'success' => false,
                'message' => 'Staff member not found.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data'    => $staff,
        ]);
    }

    // Create staff account
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'first_name' => 'required|string|max:100',
            'last_name'  => 'required|string|max:100',
            'email'      => 'required|email|unique:users,email',
            'phone'      => 'required|string|unique:users,phone',
            'password'   => 'required|string|min:8',
            'role'       => 'required|in:sales_manager,inventory_manager,accountant,logistics_officer,customer_support,production_manager,factory_floor_supervisor,procurement_officer',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $staff = User::create([
            'first_name'   => $request->first_name,
            'last_name'    => $request->last_name,
            'email'        => $request->email,
            'phone'        => $request->phone,
            'password'     => Hash::make($request->password),
            'account_type' => 'staff',
            'status'       => 'active',
        ]);

        // Assign role
        $staff->assignRole($request->role);

        // Log activity
        ActivityLogService::log(
            $request,
            'create',
            'staff',
            "Created {$request->role} account for {$staff->full_name}",
            'user',
            $staff->id
        );

        return response()->json([
            'success' => true,
            'message' => ucfirst(str_replace('_', ' ', $request->role)) . ' account created successfully.',
            'data'    => [
                'id'        => $staff->id,
                'full_name' => $staff->full_name,
                'email'     => $staff->email,
                'phone'     => $staff->phone,
                'role'      => $request->role,
                'status'    => $staff->status,
            ],
        ], 201);
    }

    // Update staff account
    public function update(Request $request, $id)
    {
        $staff = User::where('account_type', 'staff')->find($id);

        if (!$staff) {
            return response()->json([
                'success' => false,
                'message' => 'Staff member not found.',
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'first_name' => 'sometimes|string|max:100',
            'last_name'  => 'sometimes|string|max:100',
            'email'      => 'sometimes|email|unique:users,email,' . $id,
            'phone'      => 'sometimes|string|unique:users,phone,' . $id,
            'password'   => 'sometimes|string|min:8',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $data = $request->only(['first_name', 'last_name', 'email', 'phone']);

        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        $staff->update($data);

        return response()->json([
            'success' => true,
            'message' => 'Staff account updated successfully.',
            'data'    => $staff->fresh()->load('roles'),
        ]);
    }

    // Change staff role
    public function changeRole(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'role' => 'required|in:super_admin,sales_manager,inventory_manager,accountant,logistics_officer,customer_support,production_manager,factory_floor_supervisor,procurement_officer',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $staff = User::where('account_type', 'staff')->find($id);

        if (!$staff) {
            return response()->json([
                'success' => false,
                'message' => 'Staff member not found.',
            ], 404);
        }

        $staff->syncRoles([$request->role]);

        ActivityLogService::log(
            $request,
            'change_role',
            'staff',
            "Changed {$staff->full_name}'s role to {$request->role}",
            'user',
            $id
        );

        return response()->json([
            'success' => true,
            'message' => $staff->full_name . '\'s role changed to ' . ucfirst(str_replace('_', ' ', $request->role)) . ' successfully.',
            'data'    => [
                'id'       => $staff->id,
                'fullname' => $staff->full_name,
                'role'     => $request->role,
            ],
        ]);
    }

    // Suspend staff
    public function suspend(Request $request, $id)
    {
        $staff = User::where('account_type', 'staff')->find($id);

        if (!$staff) {
            return response()->json([
                'success' => false,
                'message' => 'Staff member not found.',
            ], 404);
        }

        $staff->update(['status' => 'suspended']);

        // Revoke all tokens
        $staff->tokens()->delete();

        ActivityLogService::log(
            $request,
            'suspend',
            'staff',
            "Suspended staff account: {$staff->full_name}",
            'user',
            $id
        );

        return response()->json([
            'success' => true,
            'message' => $staff->full_name . '\'s account has been suspended.',
        ]);
    }

    // Reactivate staff
    public function reactivate($id)
    {
        $staff = User::where('account_type', 'staff')->find($id);

        if (!$staff) {
            return response()->json([
                'success' => false,
                'message' => 'Staff member not found.',
            ], 404);
        }

        $staff->update(['status' => 'active']);

        return response()->json([
            'success' => true,
            'message' => $staff->full_name . '\'s account has been reactivated.',
        ]);
    }

    // Delete staff
    public function destroy($id)
    {
        $staff = User::where('account_type', 'staff')->find($id);

        if (!$staff) {
            return response()->json([
                'success' => false,
                'message' => 'Staff member not found.',
            ], 404);
        }

        // Revoke all tokens before deleting
        $staff->tokens()->delete();
        $staff->delete();

        return response()->json([
            'success' => true,
            'message' => 'Staff account deleted successfully.',
        ]);
    }

    // Get all roles
    public function getRoles()
    {
        $roles = Role::whereNotIn('name', ['distributor'])
            ->get(['id', 'name']);

        return response()->json([
            'success' => true,
            'data'    => $roles,
        ]);
    }

    // Staff stats
    public function stats()
    {
        $stats = [
            'total_staff'          => User::where('account_type', 'staff')->count(),
            'active_staff'         => User::where('account_type', 'staff')->where('status', 'active')->count(),
            'suspended_staff'      => User::where('account_type', 'staff')->where('status', 'suspended')->count(),
            'total_distributors'   => User::where('account_type', 'distributor')->count(),
            'active_distributors'  => User::where('account_type', 'distributor')->where('status', 'active')->count(),
            'pending_distributors' => User::where('account_type', 'distributor')->where('status', 'pending')->count(),
            'by_role'              => [],
        ];

        $roles = [
            'sales_manager',
            'inventory_manager',
            'accountant',
            'logistics_officer',
            'customer_support',
            'production_manager',
            'factory_floor_supervisor',
            'procurement_officer',
        ];

        foreach ($roles as $role) {
            $stats['by_role'][$role] = User::role($role)->count();
        }

        return response()->json([
            'success' => true,
            'data'    => $stats,
        ]);
    }

    // Update own profile
    public function updateProfile(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'first_name' => 'required|string|max:100',
            'last_name'  => 'required|string|max:100',
            'email'      => 'required|email|unique:users,email,' . $request->user()->id,
            'phone'      => 'nullable|string|max:20',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $request->user()->update([
            'first_name' => $request->first_name,
            'last_name'  => $request->last_name,
            'email'      => $request->email,
            'phone'      => $request->phone,
        ]);

        ActivityLogService::log($request, 'update_profile', 'profile', 'Updated their profile information');

        return response()->json([
            'success' => true,
            'message' => 'Profile updated successfully.',
            'data'    => $request->user()->fresh(),
        ]);
    }

    // Change own password
    public function changePassword(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'current_password'          => 'required',
            'new_password'              => 'required|min:8',
            'new_password_confirmation' => 'required|same:new_password',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422);
        }

        if (!Hash::check($request->current_password, $request->user()->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Current password is incorrect.',
                'errors'  => ['current_password' => ['Current password is incorrect']],
            ], 422);
        }

        $request->user()->update([
            'password' => Hash::make($request->new_password),
        ]);

        ActivityLogService::log($request, 'change_password', 'security', 'Changed their password');

        return response()->json([
            'success' => true,
            'message' => 'Password changed successfully.',
        ]);
    }

    // Get own activity logs
    public function myActivity(Request $request)
    {
        $logs = \App\Models\ActivityLog::where('user_id', $request->user()->id)
            ->orderBy('created_at', 'desc')
            ->paginate($request->per_page ?? 20);

        return response()->json([
            'success' => true,
            'data'    => $logs,
        ]);
    }
}
