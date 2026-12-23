<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class UserController extends Controller
{
    public function index()
    {
        $users = User::query()
            ->with('department:id,name')
            ->select('id', 'name', 'email', 'role', 'department_id', 'status', 'created_at')
            ->orderBy('created_at', 'desc')
            ->get();

        return Inertia::render('Admin/Users/Index', [
            'users' => $users,
        ]);
    }

    public function toggleStatus(User $user)
    {
        if ($user->id === auth()->id()) {
            return back()->with('error', 'ไม่สามารถปิดการใช้งานบัญชีของตนเองได้');
        }

        if ($user->role === 'admin' && $user->status === 'active') {
            $activeAdminCount = User::where('role', 'admin')->where('status', 'active')->count();
            if ($activeAdminCount <= 1) {
                return back()->with('error', 'ไม่สามารถปิดการใช้งานผู้ดูแลระบบคนสุดท้ายของระบบได้');
            }
        }

        $newStatus = $user->status === 'active' ? 'inactive' : 'active';
        $user->update(['status' => $newStatus]);

        return back()->with(
            'success',
            $newStatus === 'active'
                ? "เปิดการใช้งานบัญชี {$user->name} เรียบร้อยแล้ว"
                : "ปิดการใช้งานบัญชี {$user->name} เรียบร้อยแล้ว"
        );
    }

    public function create()
    {
        return Inertia::render('Admin/Users/Create', [
            'roles'       => ['admin', 'user', 'clerk', 'director'],
            'departments' => Department::active()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'          => ['required', 'string', 'max:255'],
            'email'         => ['required', 'email', 'unique:users,email'],
            'password'      => ['required', 'confirmed', 'min:8'],
            'role'          => ['required', 'in:admin,user,clerk,director'],
            'department_id' => ['nullable', 'exists:departments,id'],
        ]);

        User::create([
            'name'          => $validated['name'],
            'email'         => $validated['email'],
            'password'      => $validated['password'], // hashed via User::$casts
            'role'          => $validated['role'],
            'department_id' => $validated['department_id'] ?? null,
            'status'        => 'active',
        ]);

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'เพิ่มผู้ใช้งานเรียบร้อยแล้ว');
    }

    public function edit(User $user)
    {
        return Inertia::render('Admin/Users/Edit', [
            'user' => $user->only([
                'id',
                'name',
                'email',
                'role',
                'department_id',
                'status',
            ]),
            'roles'       => ['admin', 'user', 'clerk', 'director'],
            'departments' => Department::where('is_active', true)
                ->orWhere('id', $user->department_id)
                ->orderBy('name')
                ->get(['id', 'name']),
        ]);
    }

    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'name'          => ['required', 'string', 'max:255'],
            'email'         => [
                'required',
                'email',
                Rule::unique('users')->ignore($user->id),
            ],
            'role'          => ['required', 'in:admin,user,clerk,director'],
            'department_id' => ['nullable', 'exists:departments,id'],
            'status'        => ['required', 'in:active,inactive'],
            'password'      => ['nullable', 'confirmed', 'min:8'],
        ]);

        // ป้องกัน Admin ปิดบัญชีตัวเองหรือลดสิทธิ์ตัวเอง
        if ($user->id === auth()->id()) {
            if ($validated['status'] !== 'active') {
                return back()->with('error', 'ไม่สามารถปิดการใช้งานบัญชีของตนเองได้');
            }
            if ($validated['role'] !== 'admin') {
                return back()->with('error', 'ไม่สามารถลดสิทธิ์ผู้ดูแลระบบของตนเองได้');
            }
        }

        // ป้องกันการทำให้ระบบไม่เหลือ Admin ที่ใช้งานอยู่
        if ($user->role === 'admin' && ($validated['role'] !== 'admin' || $validated['status'] !== 'active')) {
            $otherActiveAdmins = User::where('role', 'admin')
                ->where('status', 'active')
                ->where('id', '!=', $user->id)
                ->count();
            if ($otherActiveAdmins === 0) {
                return back()->with('error', 'ระบบต้องมีผู้ดูแลระบบที่เปิดใช้งานอยู่อย่างน้อย 1 บัญชี');
            }
        }

        if (empty($validated['password'])) {
            unset($validated['password']);
        }

        $user->update($validated);

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'บันทึกข้อมูลบุคลากรเรียบร้อยแล้ว');
    }
}
