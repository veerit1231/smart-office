<?php

namespace Tests\Feature;

use App\Constants\DocumentStatus;
use App\Models\Department;
use App\Models\Document;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DocumentAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_cannot_delete_non_draft_document(): void
    {
        $dept = Department::create(['name' => 'ฝ่ายบัญชี', 'code' => 'ACC', 'is_active' => true]);
        $admin = User::factory()->admin()->create();

        $approvedDoc = Document::create([
            'title'         => 'หนังสืออนุมัติแล้วห้ามลบ',
            'type'          => 'internal',
            'status'        => DocumentStatus::APPROVED,
            'doc_no'        => '001/2569',
            'doc_year'      => 2569,
            'department_id' => $dept->id,
            'created_by'    => $admin->id,
        ]);

        $this->actingAs($admin)
            ->delete(route('documents.destroy', $approvedDoc))
            ->assertForbidden();

        $this->assertDatabaseHas('documents', ['id' => $approvedDoc->id]);
    }

    public function test_regular_user_cannot_cancel_received_document(): void
    {
        $dept = Department::create(['name' => 'ฝ่ายธุรการ', 'code' => 'ADM', 'is_active' => true]);
        $user = User::factory()->create();

        $doc = Document::create([
            'title'         => 'เอกสารส่งถึงธุรการแล้ว',
            'type'          => 'internal',
            'status'        => DocumentStatus::RECEIVED,
            'current_step'  => 'clerk',
            'department_id' => $dept->id,
            'created_by'    => $user->id,
        ]);

        $this->actingAs($user)
            ->post(route('documents.cancel', $doc), ['remark' => 'ลองยกเลิก'])
            ->assertForbidden();
    }

    public function test_cannot_delete_department_with_documents(): void
    {
        $dept = Department::create(['name' => 'ฝ่ายที่มีเอกสาร', 'code' => 'DOC', 'is_active' => true]);
        $admin = User::factory()->admin()->create();

        Document::create([
            'title'         => 'เอกสารสำคัญ',
            'type'          => 'internal',
            'status'        => DocumentStatus::DRAFT,
            'department_id' => $dept->id,
            'created_by'    => $admin->id,
        ]);

        $this->actingAs($admin)
            ->delete(route('departments.destroy', $dept))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('departments', ['id' => $dept->id]);
    }

    public function test_regular_user_cannot_access_backup_routes(): void
    {
        $user = User::factory()->create();
        $director = User::factory()->director()->create();

        $this->actingAs($user)->get(route('admin.backup.index'))->assertForbidden();
        $this->actingAs($director)->get(route('admin.backup.index'))->assertForbidden();
    }

    public function test_admin_cannot_disable_or_demote_themselves(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->patch(route('admin.users.toggle-status', $admin))
            ->assertSessionHas('error');

        $this->assertSame('active', $admin->fresh()->status);

        $this->actingAs($admin)
            ->put(route('admin.users.update', $admin), [
                'name'   => $admin->name,
                'email'  => $admin->email,
                'role'   => 'user',
                'status' => 'active',
            ])
            ->assertSessionHas('error');

        $this->assertSame('admin', $admin->fresh()->role);
    }

    public function test_report_csv_export_sanitizes_formula_injection(): void
    {
        $dept = Department::create(['name' => 'ฝ่ายรายงาน', 'code' => 'RPT', 'is_active' => true]);
        $admin = User::factory()->admin()->create();

        Document::create([
            'title'         => '=SUM(A1:A10)',
            'type'          => 'internal',
            'status'        => DocumentStatus::APPROVED,
            'doc_no'        => '001/2569',
            'doc_year'      => 2569,
            'department_id' => $dept->id,
            'created_by'    => $admin->id,
        ]);

        $response = $this->actingAs($admin)->get(route('reports.documents.export'));
        $response->assertOk();

        $csv = $response->streamedContent();
        $this->assertStringContainsString("'=SUM(A1:A10)", $csv);
    }
}
