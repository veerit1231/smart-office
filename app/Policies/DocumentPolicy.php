<?php

namespace App\Policies;

use App\Constants\DocumentStatus;
use App\Models\Document;
use App\Models\User;

class DocumentPolicy
{
    /**
     * สิทธิ์ดูเอกสาร:
     * - admin ดูได้ทุกฉบับ
     * - clerk / director ดูได้ทุกฉบับที่ไม่ใช่ draft ของคนอื่น
     * - user ดูได้เฉพาะเอกสารที่ตนเองสร้าง หรือได้รับแจกจ่าย
     */
    public function view(User $user, Document $document): bool
    {
        if ($user->role === 'admin') {
            return true;
        }

        if (in_array($user->role, ['clerk', 'director'], true)) {
            return $document->status !== DocumentStatus::DRAFT
                || $user->id === $document->created_by;
        }

        return $user->id === $document->created_by
            || $document->distributions()->where('user_id', $user->id)->exists();
    }

    /**
     * ผู้สร้าง (หรือ admin) แก้ไขได้เมื่อเป็น draft หรือ rejected
     * และ clerk/admin แก้ไขเอกสารรับนอกที่อยู่ในสถานะ received หรือ rejected ได้
     */
    public function update(User $user, Document $document): bool
    {
        $editableStatuses = [DocumentStatus::DRAFT, DocumentStatus::REJECTED];

        if (($user->id === $document->created_by || $user->role === 'admin') && in_array($document->status, $editableStatuses, true)) {
            return true;
        }

        return in_array($user->role, ['clerk', 'admin'], true)
            && $document->type === 'incoming'
            && in_array($document->status, [DocumentStatus::RECEIVED, DocumentStatus::REJECTED], true);
    }

    /**
     * ลบเอกสารร่างได้เฉพาะสถานะ DRAFT เท่านั้น (ป้องกันลบเอกสารที่มีเลขหนังสือหรือผ่านอนุมัติแล้ว แม้เป็น admin)
     */
    public function delete(User $user, Document $document): bool
    {
        if ($document->status !== DocumentStatus::DRAFT) {
            return false;
        }

        return $user->id === $document->created_by || $user->role === 'admin';
    }

    /**
     * ยกเลิกเอกสาร / ยกเลิกเลขหนังสือ (กรณียังไม่อนุมัติหรือแจกจ่าย)
     */
    public function cancel(User $user, Document $document): bool
    {
        if (! $document->canBeCancelled()) {
            return false;
        }

        if (in_array($user->role, ['admin', 'clerk', 'director'], true)) {
            return true;
        }

        return $document->created_by === $user->id
            && in_array($document->status, [DocumentStatus::DRAFT, DocumentStatus::REJECTED], true);
    }

    /**
     * อัปโหลด/ลบไฟล์แนบได้เฉพาะผู้มีสิทธิ์แก้ไข หรือธุรการ/admin ในขั้นรับเรื่อง
     */
    public function uploadAttachment(User $user, Document $document): bool
    {
        if ($this->update($user, $document)) {
            return true;
        }

        return in_array($user->role, ['clerk', 'admin'], true)
            && $document->status === DocumentStatus::RECEIVED;
    }

    /**
     * ผู้สร้าง (หรือ admin) submit / resubmit เอกสาร (draft หรือ rejected → received)
     */
    public function submit(User $user, Document $document): bool
    {
        if (! in_array($document->status, [DocumentStatus::DRAFT, DocumentStatus::REJECTED], true)) {
            return false;
        }

        return $user->id === $document->created_by || $user->role === 'admin';
    }

    /**
     * Clerk / Admin ส่งให้ผอ.
     */
    public function sendToDirector(User $user, Document $document): bool
    {
        return in_array($user->role, ['clerk', 'admin'], true)
            && in_array($document->status, [DocumentStatus::RECEIVED, DocumentStatus::REJECTED], true);
    }

    /**
     * Director / Admin อนุมัติ
     */
    public function approve(User $user, Document $document): bool
    {
        return in_array($user->role, ['director', 'admin'], true)
            && $document->status === DocumentStatus::WAITING_DIRECTOR;
    }

    /**
     * Director / Admin ตีกลับ
     */
    public function reject(User $user, Document $document): bool
    {
        return in_array($user->role, ['director', 'admin'], true)
            && $document->status === DocumentStatus::WAITING_DIRECTOR;
    }

    /**
     * Clerk / Admin แจกจ่าย
     */
    public function distribute(User $user, Document $document): bool
    {
        return in_array($user->role, ['clerk', 'admin'], true)
            && in_array($document->status, [DocumentStatus::APPROVED, DocumentStatus::DISTRIBUTED], true);
    }
}
