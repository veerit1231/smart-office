<?php

namespace App\Models;

use App\Constants\DocumentStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class Document extends Model
{
    use HasFactory, SoftDeletes;

    /*
    |--------------------------------------------------------------------------
    | Constants
    |--------------------------------------------------------------------------
    */

    /**
     * Status labels (ภาษาไทย) – ใช้เป็นศูนย์กลางทั้งระบบ
     */
    public const STATUS_LABELS = DocumentStatus::LABELS;

    /*
    |--------------------------------------------------------------------------
    | Mass Assignment
    |--------------------------------------------------------------------------
    */

    protected $fillable = [
        'doc_no',
        'doc_year',
        'title',
        'type',           // internal | incoming
        'status',         // draft | received | waiting_director | approved | rejected | distributed | cancelled
        'current_step',   // clerk | director | null
        'created_by',
        'department_id',
        'file_path',
        'meta',
        'document_date',
    ];

    /*
    |--------------------------------------------------------------------------
    | Casts
    |--------------------------------------------------------------------------
    */

    protected $casts = [
        'meta'          => 'array',
        'document_date' => 'date',
    ];

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    // หน่วยงานเจ้าของเรื่อง
    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    // Workflow history
    public function workflows()
    {
        return $this->hasMany(DocumentWorkflow::class);
    }

    // ไฟล์แนบ
    public function attachments()
    {
        return $this->hasMany(DocumentAttachment::class);
    }

    // Timeline / logs
    public function logs()
    {
        return $this->hasMany(DocumentLog::class)->latest();
    }

    // ผู้สร้างเอกสาร
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // การแจกจ่ายเอกสาร
    public function distributions()
    {
        return $this->hasMany(DocumentDistribution::class);
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */

    /**
     * Inbox สำหรับ clerk / director
     */
    public function scopeInbox($query)
    {
        return $query->whereIn('status', [
            DocumentStatus::RECEIVED,          // user → clerk
            DocumentStatus::WAITING_DIRECTOR,  // clerk → director
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Helpers / Business Logic
    |--------------------------------------------------------------------------
    */

    // สร้างเลขรับเอกสารภายนอกอัตโนมัติ (ใช้ร่วมกับ DocumentCounter)
    public static function generateIncomingNumber(): string
    {
        return DB::transaction(function () {
            $counter = DocumentCounter::lockForUpdate()->first();

            if (! $counter) {
                $counter = DocumentCounter::create([
                    'last_number' => 0,
                ]);
            }

            $counter->increment('last_number');

            return 'IN-' . str_pad($counter->last_number, 3, '0', STR_PAD_LEFT);
        });
    }

    // เป็นเอกสารรับนอก
    public function isIncoming(): bool
    {
        return $this->type === 'incoming';
    }

    // เป็น draft
    public function isDraft(): bool
    {
        return $this->status === DocumentStatus::DRAFT;
    }

    // ถึงขั้น clerk
    public function isAtClerk(): bool
    {
        return $this->current_step === 'clerk';
    }

    // ถึงขั้น director
    public function isAtDirector(): bool
    {
        return $this->current_step === 'director';
    }

    // สามารถยกเลิกเอกสารได้หรือไม่
    public function canBeCancelled(): bool
    {
        return ! in_array($this->status, [
            DocumentStatus::APPROVED,
            DocumentStatus::DISTRIBUTED,
            DocumentStatus::CANCELLED,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Accessors
    |--------------------------------------------------------------------------
    */

    /**
     * label สถานะภาษาไทย (ใช้แสดงผล)
     */
    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }
}
