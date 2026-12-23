<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class DocumentCounter extends Model
{
    protected $fillable = [
        'year',
        'type',
        'last_number',
    ];

    /**
     * ออกเลขหนังสือถัดไป โดยแยกตามประเภท (internal | incoming) และปีปฏิทิน (พ.ศ.)
     * เมื่อขึ้นปีใหม่ ระบบจะสร้างแถวปีใหม่และเริ่มนับ 001 อัตโนมัติแบบปลอดภัยจาก Race Condition
     */
    public static function nextNumber(string $type = 'internal', ?int $thaiYear = null): array
    {
        $thaiYear ??= now()->year + 543;

        return DB::transaction(function () use ($thaiYear, $type) {
            // ใช้ insertOrIgnore เพื่อป้องกัน race condition กรณีสร้างแถวแรกของปีพร้อมกัน 2 request
            DB::table('document_counters')->insertOrIgnore([
                'year'        => $thaiYear,
                'type'        => $type,
                'last_number' => 0,
                'created_at'  => now(),
                'updated_at'  => now(),
            ]);

            $counter = self::where('year', $thaiYear)
                ->where('type', $type)
                ->lockForUpdate()
                ->firstOrFail();

            $counter->increment('last_number');
            $num = str_pad((string) $counter->last_number, 3, '0', STR_PAD_LEFT);

            $formatted = $type === 'incoming'
                ? "รับ {$num}/{$thaiYear}"
                : "{$num}/{$thaiYear}";

            return [
                'year'      => $thaiYear,
                'number'    => $counter->last_number,
                'formatted' => $formatted,
            ];
        });
    }
}
