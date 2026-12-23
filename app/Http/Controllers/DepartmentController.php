<?php

namespace App\Http\Controllers;

use App\Models\Department;
use Illuminate\Http\Request;
use Inertia\Inertia;

class DepartmentController extends Controller
{
    public function index()
    {
        return Inertia::render('Departments/Index', [
            'departments' => Department::withCount(['documents', 'users'])
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'      => 'required|string|max:255|unique:departments,name',
            'code'      => 'nullable|string|max:50',
            'is_active' => 'boolean',
        ]);

        $data['is_active'] = $request->boolean('is_active', true);

        Department::create($data);

        return redirect()->back()->with('success', 'เพิ่มหน่วยงานเรียบร้อย');
    }

    public function update(Request $request, Department $department)
    {
        $data = $request->validate([
            'name'      => 'required|string|max:255|unique:departments,name,' . $department->id,
            'code'      => 'nullable|string|max:50',
            'is_active' => 'boolean',
        ]);

        $data['is_active'] = $request->boolean('is_active', true);

        $department->update($data);

        return redirect()->back()->with('success', 'แก้ไขหน่วยงานเรียบร้อย');
    }

    public function destroy(Department $department)
    {
        $docCount = $department->documents()->withTrashed()->count();
        $userCount = $department->users()->count();

        if ($docCount > 0 || $userCount > 0) {
            return redirect()->back()->with(
                'error',
                "ไม่สามารถลบหน่วยงาน \"{$department->name}\" ได้ เนื่องจากมีเอกสาร {$docCount} ฉบับ และบุคลากร {$userCount} คนผูกอยู่ (แนะนำให้ปิดการใช้งานแทน)"
            );
        }

        $department->delete();

        return redirect()->back()->with('success', 'ลบหน่วยงานเรียบร้อย');
    }
}
