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

    public function test_only_admin_can_update_document_title_across_all_workflow_statuses(): void
    {
        $dept = Department::create(['name' => 'ฝ่ายสารบรรณ', 'code' => 'SAR', 'is_active' => true]);
        $admin = User::factory()->admin()->create();
        $clerk = User::factory()->clerk()->create();
        $director = User::factory()->director()->create();
        $user = User::factory()->create();

        $allStatuses = [
            DocumentStatus::DRAFT,
            DocumentStatus::RECEIVED,
            DocumentStatus::WAITING_DIRECTOR,
            DocumentStatus::APPROVED,
            DocumentStatus::REJECTED,
            DocumentStatus::DISTRIBUTED,
            DocumentStatus::CANCELLED,
        ];

        foreach ($allStatuses as $index => $status) {
            $doc = Document::create([
                'title'         => "ชื่อเรื่องเดิม {$status}",
                'type'          => 'internal',
                'status'        => $status,
                'doc_no'        => str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT),
                'doc_year'      => 2569,
                'department_id' => $dept->id,
                'created_by'    => $user->id,
            ]);

            // ผู้ใช้ทั่วไป, ธุรการ, ผู้อำนวยการ ต้องถูกปฏิเสธ (403)
            foreach ([$user, $clerk, $director] as $nonAdmin) {
                $this->actingAs($nonAdmin)
                    ->patch(route('documents.update-title', $doc), [
                        'title' => 'พยายามเปลี่ยนชื่อเรื่อง',
                    ])
                    ->assertForbidden();
            }

            // เฉพาะ admin แก้ได้ทุกสถานะพร้อมบันทึก log
            $newTitle = "ชื่อเรื่องใหม่ {$status}";
            $this->actingAs($admin)
                ->patch(route('documents.update-title', $doc), [
                    'title'  => $newTitle,
                    'remark' => 'ปรับคำให้ถูกต้อง',
                ])
                ->assertSessionHasNoErrors()
                ->assertRedirect();

            $this->assertSame($newTitle, $doc->fresh()->title);
            $this->assertDatabaseHas('document_logs', [
                'document_id' => $doc->id,
                'user_id'     => $admin->id,
                'action'      => 'title_updated',
            ]);
        }
    }

    public function test_only_admin_can_cancel_document_across_all_workflow_statuses(): void
    {
        $dept = Department::create(['name' => 'ฝ่ายบริหาร', 'code' => 'ADM', 'is_active' => true]);
        $admin = User::factory()->admin()->create();
        $clerk = User::factory()->clerk()->create();
        $director = User::factory()->director()->create();
        $user = User::factory()->create();

        $cancellableStatuses = [
            DocumentStatus::DRAFT,
            DocumentStatus::RECEIVED,
            DocumentStatus::WAITING_DIRECTOR,
            DocumentStatus::APPROVED,
            DocumentStatus::REJECTED,
            DocumentStatus::DISTRIBUTED,
        ];

        foreach ($cancellableStatuses as $index => $status) {
            $docNo = str_pad((string) ($index + 10), 3, '0', STR_PAD_LEFT);
            $doc = Document::create([
                'title'         => "ทดสอบยกเลิก {$status}",
                'type'          => 'internal',
                'status'        => $status,
                'doc_no'        => $docNo,
                'doc_year'      => 2569,
                'department_id' => $dept->id,
                'created_by'    => $user->id,
            ]);

            // ผู้ใช้ทั่วไป, ธุรการ, ผู้อำนวยการ ต้องถูกปฏิเสธ (403)
            foreach ([$user, $clerk, $director] as $nonAdmin) {
                $this->actingAs($nonAdmin)
                    ->post(route('documents.cancel', $doc), [
                        'remark' => 'ลองยกเลิกโดยไม่มีสิทธิ์',
                    ])
                    ->assertForbidden();
            }

            // เฉพาะ admin ยกเลิกได้ทุกสถานะ (รวม approved และ distributed)
            $this->actingAs($admin)
                ->post(route('documents.cancel', $doc), [
                    'remark' => "ยกเลิกในสถานะ {$status}",
                ])
                ->assertSessionHasNoErrors()
                ->assertRedirect();

            $fresh = $doc->fresh();
            $this->assertSame(DocumentStatus::CANCELLED, $fresh->status);
            $this->assertSame($docNo, $fresh->meta['voided_doc_no']);
            $this->assertDatabaseHas('document_logs', [
                'document_id' => $doc->id,
                'user_id'     => $admin->id,
                'action'      => 'cancel',
            ]);

            // เอกสารที่ยกเลิกไปแล้ว ยกเลิกซ้ำไม่ได้แม้เป็น admin
            $this->actingAs($admin)
                ->post(route('documents.cancel', $fresh), [
                    'remark' => 'ยกเลิกซ้ำ',
                ])
                ->assertForbidden();
        }
    }
}
