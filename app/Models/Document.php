<?php

namespace App\Models;

use App\Constants\DocumentStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Document extends Model
{
    use HasFactory, SoftDeletes;

    public const STATUS_LABELS = DocumentStatus::LABELS;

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
        'submitted_at',
        'approved_at',
        'rejected_at',
        'distributed_at',
    ];

    protected $casts = [
        'meta'           => 'array',
        'document_date'  => 'date',
        'submitted_at'   => 'datetime',
        'approved_at'    => 'datetime',
        'rejected_at'    => 'datetime',
        'distributed_at' => 'datetime',
    ];

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function attachments()
    {
        return $this->hasMany(DocumentAttachment::class);
    }

    public function logs()
    {
        return $this->hasMany(DocumentLog::class)->latest();
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function distributions()
    {
        return $this->hasMany(DocumentDistribution::class);
    }

    public function scopeInbox($query)
    {
        return $query->whereIn('status', [
            DocumentStatus::RECEIVED,
            DocumentStatus::WAITING_DIRECTOR,
        ]);
    }

    /**
     * สร้างเลขรับเอกสารภายนอกอัตโนมัติ (รีเซ็ตใหม่ทุกปีปฏิทิน พ.ศ.)
     */
    public static function generateIncomingNumber(): string
    {
        return DocumentCounter::nextNumber('incoming')['formatted'];
    }

    public function isIncoming(): bool
    {
        return $this->type === 'incoming';
    }

    public function isDraft(): bool
    {
        return $this->status === DocumentStatus::DRAFT;
    }

    public function isAtClerk(): bool
    {
        return $this->current_step === 'clerk';
    }

    public function isAtDirector(): bool
    {
        return $this->current_step === 'director';
    }

    public function canBeCancelled(): bool
    {
        return ! in_array($this->status, [
            DocumentStatus::APPROVED,
            DocumentStatus::DISTRIBUTED,
            DocumentStatus::CANCELLED,
        ], true);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }
}
