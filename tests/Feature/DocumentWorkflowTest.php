<?php

namespace Tests\Feature;

use App\Constants\DocumentStatus;
use App\Models\Department;
use App\Models\Document;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DocumentWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_full_internal_document_lifecycle(): void
    {
        $dept = Department::create(['name' => 'กลุ่มงานบริหาร', 'code' => 'ADM', 'is_active' => true]);
        $creator = User::factory()->create(['department_id' => $dept->id]);
        $clerk = User::factory()->clerk()->create();
        $director = User::factory()->director()->create();
        $recipient = User::factory()->create();

        // 1. User สร้างร่างเอกสาร
        $this->actingAs($creator)->post(route('documents.store'), [
            'title'         => 'ขออนุมัติจัดซื้ออุปกรณ์สำนักงาน',
            'department_id' => $dept->id,
            'document_date' => '2026-12-23',
            'urgent'        => true,
            'submit_now'    => false,
        ])->assertRedirect(route('documents.index'));

        $doc = Document::firstOrFail();
        $this->assertSame(DocumentStatus::DRAFT, $doc->status);
        $this->assertNull($doc->doc_no);

        // 2. User ส่งเอกสารถึงธุรการ
        $this->actingAs($creator)->post(route('documents.submit-user', $doc))
            ->assertRedirect();
        $doc->refresh();
        $this->assertSame(DocumentStatus::RECEIVED, $doc->status);
        $this->assertNotNull($doc->submitted_at);

        // 3. Clerk เสนอผู้อำนวยการ -> ออกเลขหนังสืออัตโนมัติ
        $this->actingAs($clerk)->post(route('documents.submit', $doc), [
            'remark' => 'เสนอเพื่อพิจารณาอนุมัติ',
        ])->assertRedirect();
        $doc->refresh();
        $this->assertSame(DocumentStatus::WAITING_DIRECTOR, $doc->status);
        $this->assertNotNull($doc->doc_no);
        $this->assertSame('001', $doc->doc_no);

        // 4. Director อนุมัติพร้อมคำสั่งเกษียน
        $this->actingAs($director)->post(route('documents.approve', $doc), [
            'remark' => 'อนุมัติตามเสนอ',
        ])->assertRedirect();
        $doc->refresh();
        $this->assertSame(DocumentStatus::APPROVED, $doc->status);
        $this->assertNotNull($doc->approved_at);
        $this->assertSame('อนุมัติตามเสนอ', $doc->meta['approved_remark']);

        // 5. Clerk แจกจ่ายพร้อมหมายเหตุ (ทดสอบ bug validation remark)
        $this->actingAs($clerk)->post(route('documents.distribute', $doc), [
            'user_ids' => [$recipient->id],
            'remark'   => 'แจกจ่ายเพื่อดำเนินการต่อ',
        ])->assertSessionHasNoErrors()->assertRedirect();
        $doc->refresh();
        $this->assertSame(DocumentStatus::DISTRIBUTED, $doc->status);
        $this->assertNotNull($doc->distributed_at);

        // 6. Recipient กดรับทราบเอกสาร
        $this->actingAs($recipient)->post(route('documents.acknowledge', $doc))
            ->assertRedirect();
        $dist = $doc->distributions()->where('user_id', $recipient->id)->firstOrFail();
        $this->assertTrue($dist->is_read);
        $this->assertNotNull($dist->read_at);
    }

    public function test_reject_resubmit_and_cancel_workflow(): void
    {
        $dept = Department::create(['name' => 'ฝ่ายไอที', 'code' => 'IT', 'is_active' => true]);
        $creator = User::factory()->create();
        $clerk = User::factory()->clerk()->create();
        $director = User::factory()->director()->create();
        $admin = User::factory()->admin()->create();

        $doc = Document::create([
            'title'         => 'บันทึกข้อความทดสอบตีกลับ',
            'type'          => 'internal',
            'status'        => DocumentStatus::WAITING_DIRECTOR,
            'current_step'  => 'director',
            'doc_no'        => '005',
            'doc_year'      => 2569,
            'department_id' => $dept->id,
            'created_by'    => $creator->id,
        ]);

        // Director ตีกลับ
        $this->actingAs($director)->post(route('documents.reject', $doc), [
            'remark' => 'กรุณาแนบรายละเอียดงบประมาณเพิ่ม',
        ])->assertRedirect();
        $doc->refresh();
        $this->assertSame(DocumentStatus::REJECTED, $doc->status);
        $this->assertNotNull($doc->rejected_at);

        // Creator แก้ไขและส่งใหม่
        $this->actingAs($creator)->post(route('documents.submit-user', $doc))
            ->assertRedirect();
        $doc->refresh();
        $this->assertSame(DocumentStatus::RECEIVED, $doc->status);

        // Clerk ไม่สามารถยกเลิกเลขหนังสือได้ (เฉพาะ admin)
        $this->actingAs($clerk)->post(route('documents.cancel', $doc), [
            'remark' => 'ลองยกเลิกโดยธุรการ',
        ])->assertForbidden();

        // Admin ยกเลิกเลขหนังสือ + แจ้งเตือนผู้สร้าง
        $this->actingAs($admin)->post(route('documents.cancel', $doc), [
            'remark' => 'ยกเลิกเนื่องจากซ้ำซ้อน',
        ])->assertRedirect();
        $doc->refresh();
        $this->assertSame(DocumentStatus::CANCELLED, $doc->status);
        $this->assertSame('005', $doc->meta['voided_doc_no']);
        $this->assertGreaterThan(0, $creator->notifications()->count());
    }
}
