<?php

namespace App\Constants;

class DocumentStatus
{
    public const DRAFT            = 'draft';
    public const RECEIVED         = 'received';
    public const WAITING_DIRECTOR = 'waiting_director';
    public const APPROVED         = 'approved';
    public const REJECTED         = 'rejected';
    public const DISTRIBUTED      = 'distributed';
    public const CANCELLED        = 'cancelled';

    public const LABELS = [
        self::DRAFT            => 'ร่าง',
        self::RECEIVED         => 'รับเรื่องแล้ว',
        self::WAITING_DIRECTOR => 'รอผู้อำนวยการ',
        self::APPROVED         => 'อนุมัติ',
        self::REJECTED         => 'ไม่อนุมัติ',
        self::DISTRIBUTED      => 'แจกจ่ายแล้ว',
        self::CANCELLED        => 'ยกเลิก',
    ];
}
