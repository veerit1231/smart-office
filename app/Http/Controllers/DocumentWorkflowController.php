<?php

namespace App\Http\Controllers;

use App\Constants\DocumentStatus;
use App\Models\Document;
use App\Models\DocumentCounter;
use App\Models\DocumentDistribution;
use App\Models\DocumentLog;
use App\Models\User;
use App\Notifications\DocumentApprovedNotification;
use App\Notifications\DocumentDistributedNotification;
use App\Notifications\DocumentWorkflowNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DocumentWorkflowController extends Controller
{
    private const STEP_CLERK    = 'clerk';
    private const STEP_DIRECTOR = 'director';

    public function submitFromUser(Request $request, Document $document)
    {
        $this->authorize('submit', $document);

        $request->validate([
            'remark' => ['nullable', 'string', 'max:255'],
        ]);

        $isResubmit = $document->status === DocumentStatus::REJECTED;

        DB::transaction(function () use ($document, $request, $isResubmit) {
            $document->refresh();

            abort_unless(
                in_array($document->status, [DocumentStatus::DRAFT, DocumentStatus::REJECTED], true),
                403,
                'ไม่สามารถส่งเอกสารได้ในสถานะปัจจุบัน'
            );

            $this->transition(
                document: $document,
                action: $isResubmit ? 'resubmit_user' : 'submit_user',
                toStatus: DocumentStatus::RECEIVED,
                remark: $request->remark ?: ($isResubmit ? 'แก้ไขและส่งเอกสารใหม่' : 'ผู้ใช้ส่งเอกสาร'),
                nextStep: self::STEP_CLERK,
                extraFields: ['submitted_at' => now()]
            );

            $urgentPrefix = ! empty($document->meta['urgent']) ? '[ด่วน] ' : '';
            $title = $isResubmit ? 'มีเอกสารแก้ไขส่งใหม่ถึงธุรการ' : 'มีเอกสารใหม่ส่งถึงธุรการ';
            User::where('role', 'clerk')->where('status', 'active')->each(fn ($clerk) =>
                $clerk->notify(new DocumentWorkflowNotification(
                    $document,
                    $title,
                    "{$urgentPrefix}เรื่อง: {$document->title}"
                ))
            );
        });

        return back()->with('success', $isResubmit ? 'ส่งเอกสารใหม่ถึงธุรการเรียบร้อยแล้ว' : 'ส่งเอกสารถึงธุรการเรียบร้อยแล้ว');
    }

    public function submit(Request $request, Document $document)
    {
        $this->authorize('sendToDirector', $document);

        $request->validate([
            'remark' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($document, $request) {
            $document->refresh();

            abort_unless(
                in_array($document->status, [DocumentStatus::RECEIVED, DocumentStatus::REJECTED], true),
                403,
                "ไม่สามารถทำรายการนี้ได้ในสถานะ {$document->status}"
            );

            if (is_null($document->doc_no)) {
                $generated = DocumentCounter::nextNumber($document->type === 'incoming' ? 'incoming' : 'internal');
                $document->doc_no   = $generated['formatted'];
                $document->doc_year = $generated['year'];
                $document->save();
            }

            $this->transition(
                document: $document,
                action: 'submit_clerk',
                toStatus: DocumentStatus::WAITING_DIRECTOR,
                remark: $request->remark ?: 'เสนอผู้บริหาร',
                nextStep: self::STEP_DIRECTOR,
                extraFields: ['submitted_at' => $document->submitted_at ?? now()]
            );

            $urgentPrefix = ! empty($document->meta['urgent']) ? '[ด่วน] ' : '';
            User::where('role', 'director')->where('status', 'active')->each(fn ($director) =>
                $director->notify(new DocumentWorkflowNotification(
                    $document,
                    'มีเอกสารรอพิจารณาอนุมัติ',
                    "{$urgentPrefix}เลขที่ {$document->doc_no} เรื่อง: {$document->title}"
                ))
            );
        });

        return back()->with('success', 'เสนอผู้บริหารเรียบร้อยแล้ว');
    }

    public function approve(Request $request, Document $document)
    {
        $this->authorize('approve', $document);

        $data = $request->validate([
            'remark'      => ['nullable', 'string', 'max:1000'],
            'signed_file' => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
        ]);

        DB::transaction(function () use ($request, $document, $data) {
            $document->refresh();

            $this->ensureStatus($document, DocumentStatus::WAITING_DIRECTOR);

            if ($request->hasFile('signed_file')) {
                $file = $request->file('signed_file');
                $path = $file->store('documents/attachments', 'local');
                $document->attachments()->create([
                    'file_name'   => '[ฉบับลงนาม] ' . $file->getClientOriginalName(),
                    'file_path'   => $path,
                    'uploaded_by' => Auth::id(),
                ]);
            }

            $endorsement = trim((string) ($data['remark'] ?? ''));
            $meta = $document->meta ?? [];
            $meta['approved_by'] = Auth::user()->name;
            $meta['approved_at'] = now()->toDateTimeString();
            if ($endorsement !== '') {
                $meta['approved_remark'] = $endorsement;
            }

            $this->transition(
                document: $document,
                action: 'approve',
                toStatus: DocumentStatus::APPROVED,
                remark: $endorsement !== '' ? $endorsement : 'ผู้อำนวยการอนุมัติ',
                nextStep: self::STEP_CLERK,
                extraFields: [
                    'meta'        => $meta,
                    'approved_at' => now(),
                ]
            );

            $document->load('creator');
            if ($document->creator) {
                $document->creator->notify(
                    new DocumentApprovedNotification($document)
                );
            }

            User::where('role', 'clerk')->where('status', 'active')->each(fn ($user) =>
                $user->notify(new DocumentApprovedNotification($document))
            );
        });

        return back()->with('success', 'อนุมัติเอกสารเรียบร้อยแล้ว');
    }

    public function reject(Request $request, Document $document)
    {
        $this->authorize('reject', $document);

        $request->validate([
            'remark' => ['required', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($document, $request) {
            $document->refresh();

            $this->ensureStatus($document, DocumentStatus::WAITING_DIRECTOR);

            $this->transition(
                document: $document,
                action: 'reject',
                toStatus: DocumentStatus::REJECTED,
                remark: $request->remark,
                nextStep: self::STEP_CLERK,
                extraFields: ['rejected_at' => now()]
            );

            $docLabel = $document->doc_no ? "เลขที่ {$document->doc_no}" : $document->title;
            $rejectMsg = "เอกสาร {$docLabel} ถูกตีกลับ: {$request->remark}";

            $document->load('creator');
            if ($document->creator) {
                $document->creator->notify(new DocumentWorkflowNotification(
                    $document,
                    'เอกสารถูกตีกลับ',
                    $rejectMsg
                ));
            }

            User::where('role', 'clerk')->where('status', 'active')->each(fn ($clerk) =>
                $clerk->notify(new DocumentWorkflowNotification(
                    $document,
                    'เอกสารถูกตีกลับ',
                    $rejectMsg
                ))
            );
        });

        return back()->with('success', 'ตีกลับเอกสารแล้ว');
    }

    public function distribute(Request $request, Document $document)
    {
        $this->authorize('distribute', $document);

        $data = $request->validate([
            'user_ids'   => ['required', 'array', 'min:1'],
            'user_ids.*' => ['exists:users,id'],
            'remark'     => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($document, $data) {
            $document->refresh();

            abort_unless(
                in_array($document->status, [DocumentStatus::APPROVED, DocumentStatus::DISTRIBUTED], true),
                403,
                "ไม่สามารถแจกจ่ายได้ในสถานะ {$document->status}"
            );

            $isAdditional = $document->status === DocumentStatus::DISTRIBUTED;
            $newDistributions = [];

            foreach (array_unique($data['user_ids']) as $userId) {
                $dist = DocumentDistribution::firstOrCreate([
                    'document_id' => $document->id,
                    'user_id'     => $userId,
                ]);
                if ($dist->wasRecentlyCreated) {
                    $newDistributions[] = $dist;
                }
            }

            if ($isAdditional) {
                if (count($newDistributions) > 0) {
                    DocumentLog::create([
                        'document_id' => $document->id,
                        'user_id'     => Auth::id(),
                        'action'      => 'distribute_add',
                        'from_status' => DocumentStatus::DISTRIBUTED,
                        'to_status'   => DocumentStatus::DISTRIBUTED,
                        'remark'      => ($data['remark'] ?? '') !== '' ? $data['remark'] : ('แจกจ่ายเพิ่มเติม ' . count($newDistributions) . ' คน'),
                    ]);
                }
            } else {
                $this->transition(
                    document: $document,
                    action: 'distribute',
                    toStatus: DocumentStatus::DISTRIBUTED,
                    remark: ($data['remark'] ?? '') !== '' ? $data['remark'] : 'แจกจ่ายเอกสาร',
                    nextStep: null,
                    extraFields: ['distributed_at' => now()]
                );
            }

            foreach ($newDistributions as $dist) {
                $dist->load('user');
                $dist->user?->notify(
                    new DocumentDistributedNotification($document)
                );
            }
        });

        return back()->with('success', 'แจกจ่ายเอกสารเรียบร้อยแล้ว');
    }

    /**
     * 🚫 ยกเลิกเอกสาร / ยกเลิกเลขหนังสือ (เฉพาะ admin ทำได้ทุกสถานะที่ยังไม่ถูกยกเลิก)
     */
    public function cancel(Request $request, Document $document)
    {
        $this->authorize('view', $document);
        $this->authorize('cancel', $document);

        $data = $request->validate([
            'remark' => ['required', 'string', 'max:255'],
        ]);

        $user = Auth::user();
        $voidedDocNo = $document->doc_no;

        DB::transaction(function () use ($document, $data, $user, $voidedDocNo) {
            $document->refresh();

            abort_unless($document->canBeCancelled(), 403, 'เอกสารฉบับนี้ถูกยกเลิกไปแล้ว');

            $fromStatus = $document->status;
            $meta = $document->meta ?? [];

            if ($voidedDocNo) {
                $meta['voided_doc_no'] = $voidedDocNo;
                $meta['voided_at']     = now()->toDateTimeString();
                $meta['voided_by']     = $user->name;
            }

            $document->update([
                'status'       => DocumentStatus::CANCELLED,
                'current_step' => null,
                'meta'         => $meta,
            ]);

            $logRemark = $voidedDocNo
                ? "ยกเลิกเลข {$voidedDocNo} ({$data['remark']})"
                : $data['remark'];

            DocumentLog::create([
                'document_id' => $document->id,
                'user_id'     => $user->id,
                'action'      => 'cancel',
                'from_status' => $fromStatus,
                'to_status'   => DocumentStatus::CANCELLED,
                'remark'      => $logRemark,
            ]);

            // แจ้งเตือนผู้สร้างเอกสาร (หากไม่ได้เป็นผู้ยกเลิกเอง) และธุรการเมื่อยกเลิกเอกสารที่เข้าสู่ระบบแล้ว
            $docLabel = $voidedDocNo ? "เลขที่ {$voidedDocNo}" : $document->title;
            $cancelMsg = "เอกสาร {$docLabel} ถูกยกเลิกโดย {$user->name}: {$data['remark']}";

            $notifyIds = collect();
            $document->load('creator');
            if ($document->creator && $document->creator->id !== $user->id) {
                $document->creator->notify(new DocumentWorkflowNotification($document, 'เอกสารถูกยกเลิก', $cancelMsg));
                $notifyIds->push($document->creator->id);
            }

            if ($fromStatus !== DocumentStatus::DRAFT) {
                User::where('role', 'clerk')
                    ->where('status', 'active')
                    ->where('id', '!=', $user->id)
                    ->whereNotIn('id', $notifyIds)
                    ->each(fn ($clerk) =>
                        $clerk->notify(new DocumentWorkflowNotification($document, 'เอกสารถูกยกเลิก', $cancelMsg))
                    );
            }
        });

        $msg = $voidedDocNo
            ? "ยกเลิกเลข {$voidedDocNo} เรียบร้อยแล้ว (เอกสารฉบับถัดไปจะข้ามไปเลขต่อไป)"
            : 'ยกเลิกเอกสารเรียบร้อยแล้ว';

        return back()->with('success', $msg);
    }

    /**
     * ✅ ผู้รับแจกจ่ายกดรับทราบเอกสาร
     */
    public function acknowledge(Document $document)
    {
        $this->authorize('view', $document);

        $dist = $document->distributions()
            ->where('user_id', Auth::id())
            ->firstOrFail();

        if (! $dist->is_read) {
            $dist->update([
                'is_read' => true,
                'read_at' => now(),
            ]);

            DocumentLog::create([
                'document_id' => $document->id,
                'user_id'     => Auth::id(),
                'action'      => 'acknowledge',
                'from_status' => $document->status,
                'to_status'   => $document->status,
                'remark'      => 'รับทราบเอกสารแล้ว',
            ]);
        }

        return back()->with('success', 'บันทึกการรับทราบเอกสารเรียบร้อยแล้ว');
    }

    private function ensureStatus(Document $document, string $expected): void
    {
        abort_unless(
            $document->status === $expected,
            403,
            "ไม่สามารถทำรายการนี้ได้ในสถานะ {$document->status}"
        );
    }

    private function transition(
        Document $document,
        string $action,
        string $toStatus,
        string $remark,
        ?string $nextStep,
        array $extraFields = []
    ): void {
        $fromStatus = $document->status;

        $document->update(array_merge([
            'status'       => $toStatus,
            'current_step' => $nextStep,
        ], $extraFields));

        DocumentLog::create([
            'document_id' => $document->id,
            'user_id'     => Auth::id(),
            'action'      => $action,
            'from_status' => $fromStatus,
            'to_status'   => $toStatus,
            'remark'      => $remark,
        ]);
    }
}
