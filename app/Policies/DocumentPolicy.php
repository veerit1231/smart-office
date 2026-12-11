<?php

namespace App\Policies;

use App\Constants\DocumentStatus;
use App\Models\Document;
use App\Models\User;

class DocumentPolicy
{
    /**
     * Admin ทำได้ทุกอย่าง
     */
    public function before(User $user)
    {
        if ($user->role === 'admin') {
            return true;
        }
    }

    /**
     * สิทธิ์ดูเอกสาร:
     * - clerk / director ดูได้ทุกฉบับที่ไม่ใช่ draft ของคนอื่น
     * - user ดูได้เฉพาะเอกสารที่ตนเองสร้าง หรือได้รับแจกจ่าย
     */
    public function view(User $user, Document $document): bool
    {
        if (in_array($user->role, ['clerk', 'director'])) {
            return $document->status !== DocumentStatus::DRAFT
                || $user->id === $document->created_by;
        }

        return $user->id === $document->created_by
            || $document->distributions()->where('user_id', $user->id)->exists();
    }

    /**
     * ผู้สร้างแก้ไขได้เมื่อเป็น draft หรือ rejected (และ clerk แก้ไขเอกสารรับนอกที่ถูกตีกลับได้)
     */
    public function update(User $user, Document $document): bool
    {
        $editableStatuses = [DocumentStatus::DRAFT, DocumentStatus::REJECTED];

        if ($user->id === $document->created_by && in_array($document->status, $editableStatuses)) {
            return true;
        }

        return $user->role === 'clerk'
            && $document->type === 'incoming'
            && in_array($document->status, [DocumentStatus::RECEIVED, DocumentStatus::REJECTED]);
    }

    public function delete(User $user, Document $document): bool
    {
        return $user->id === $document->created_by
            && $document->status === DocumentStatus::DRAFT;
    }

    /**
     * อัปโหลดไฟล์แนบได้เฉพาะผู้มีสิทธิ์แก้ไข หรือธุรการในขั้นรับเรื่อง
     */
    public function uploadAttachment(User $user, Document $document): bool
    {
        if ($this->update($user, $document)) {
            return true;
        }

        return $user->role === 'clerk'
            && $document->status === DocumentStatus::RECEIVED;
    }

    /**
     * ผู้สร้าง submit / resubmit เอกสาร (draft หรือ rejected → received)
     */
    public function submit(User $user, Document $document): bool
    {
        return $user->id === $document->created_by
            && in_array($document->status, [DocumentStatus::DRAFT, DocumentStatus::REJECTED]);
    }

    /**
     * Clerk ส่งให้ผอ.
     */
    public function sendToDirector(User $user, Document $document): bool
    {
        return $user->role === 'clerk'
            && $document->status === DocumentStatus::RECEIVED;
    }

    /**
     * Director อนุมัติ
     */
    public function approve(User $user, Document $document): bool
    {
        return $user->role === 'director'
            && $document->status === DocumentStatus::WAITING_DIRECTOR;
    }

    /**
     * Director ตีกลับ
     */
    public function reject(User $user, Document $document): bool
    {
        return $user->role === 'director'
            && $document->status === DocumentStatus::WAITING_DIRECTOR;
    }

    /**
     * Clerk แจกจ่าย
     */
    public function distribute(User $user, Document $document): bool
    {
        return $user->role === 'clerk'
            && $document->status === DocumentStatus::APPROVED;
    }
}
