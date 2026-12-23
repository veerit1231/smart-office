<?php

namespace App\Http\Controllers;

use App\Constants\DocumentStatus;
use App\Models\Department;
use App\Models\Document;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function documents(Request $request)
    {
        $filters = $this->extractFilters($request);
        $baseQuery = $this->buildFilteredQuery($filters);

        // คำนวณยอดสรุประดับ SQL (ไม่ต้องดึงทุกแถวเข้าหน่วยความจำ)
        $summary = [
            'total'     => (clone $baseQuery)->count(),
            'incoming'  => (clone $baseQuery)->where('type', 'incoming')->count(),
            'internal'  => (clone $baseQuery)->where('type', 'internal')->count(),
            'approved'  => (clone $baseQuery)->whereIn('status', [
                DocumentStatus::APPROVED,
                DocumentStatus::DISTRIBUTED,
            ])->count(),
            'rejected'  => (clone $baseQuery)->where('status', DocumentStatus::REJECTED)->count(),
            'waiting'   => (clone $baseQuery)->whereIn('status', [
                DocumentStatus::WAITING_DIRECTOR,
                DocumentStatus::RECEIVED,
            ])->count(),
            'cancelled' => (clone $baseQuery)->where('status', DocumentStatus::CANCELLED)->count(),
        ];

        $documents = (clone $baseQuery)
            ->with(['department:id,name', 'creator:id,name'])
            ->latest()
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('Documents/Reports/DocumentsReport', [
            'documents'   => $documents,
            'summary'     => $summary,
            'filters'     => $filters,
            'statuses'    => Document::STATUS_LABELS,
            'departments' => Department::orderBy('name')->get(['id', 'name']),
        ]);
    }

    /**
     * ส่งออกรายงานเป็นไฟล์ CSV แบบ Streaming (รองรับข้อมูลจำนวนมาก + ป้องกัน Excel Formula Injection)
     */
    public function exportCsv(Request $request): StreamedResponse
    {
        $filters = $this->extractFilters($request);
        $query = $this->buildFilteredQuery($filters)
            ->with(['department:id,name', 'creator:id,name'])
            ->latest();

        $filename = 'ทะเบียนเอกสาร_' . now()->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($query) {
            $handle = fopen('php://output', 'w');
            // UTF-8 BOM สำหรับเปิดใน Microsoft Excel ภาษาไทยไม่เพี้ยน
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'เลขที่เอกสาร',
                'เรื่อง',
                'ประเภท',
                'กลุ่มงาน',
                'ผู้สร้าง',
                'สถานะ',
                'วันที่',
            ]);

            $query->chunk(500, function ($docs) use ($handle) {
                foreach ($docs as $doc) {
                    $date = $doc->document_date ?? $doc->created_at;
                    $thaiDate = $date
                        ? $date->format('d/m/') . ($date->year + 543)
                        : '-';

                    fputcsv($handle, [
                        $this->sanitizeCsvCell($doc->doc_no ?: 'รอออกเลข'),
                        $this->sanitizeCsvCell($doc->title ?? ''),
                        $doc->type === 'incoming' ? 'รับนอก' : 'ภายใน',
                        $this->sanitizeCsvCell($doc->department?->name ?? '-'),
                        $this->sanitizeCsvCell($doc->creator?->name ?? '-'),
                        Document::STATUS_LABELS[$doc->status] ?? $doc->status,
                        $thaiDate,
                    ]);
                }
            });

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function extractFilters(Request $request): array
    {
        return [
            'type'       => $request->input('type'),
            'department' => $request->input('department'),
            'status'     => $request->input('status'),
            'from'       => $request->input('from'),
            'to'         => $request->input('to'),
        ];
    }

    private function buildFilteredQuery(array $filters): Builder
    {
        $user = auth()->user();
        $query = Document::query();

        if ($user->role === 'user') {
            $query->where(function ($q) use ($user) {
                $q->where('created_by', $user->id)
                  ->orWhereHas('distributions', fn ($d) => $d->where('user_id', $user->id));
            });
        } elseif ($user->role === 'clerk') {
            $query->whereIn('status', [
                DocumentStatus::RECEIVED,
                DocumentStatus::WAITING_DIRECTOR,
                DocumentStatus::APPROVED,
                DocumentStatus::REJECTED,
                DocumentStatus::DISTRIBUTED,
                DocumentStatus::CANCELLED,
            ]);
        } elseif ($user->role === 'director') {
            $query->whereIn('status', [
                DocumentStatus::WAITING_DIRECTOR,
                DocumentStatus::APPROVED,
                DocumentStatus::REJECTED,
                DocumentStatus::DISTRIBUTED,
            ]);
        }

        if ($filters['type']) {
            $query->where('type', $filters['type']);
        }

        if ($filters['department']) {
            $query->where('department_id', $filters['department']);
        }

        if ($filters['status']) {
            $query->where('status', $filters['status']);
        }

        if ($filters['from']) {
            $query->whereRaw('DATE(COALESCE(document_date, created_at)) >= ?', [$filters['from']]);
        }

        if ($filters['to']) {
            $query->whereRaw('DATE(COALESCE(document_date, created_at)) <= ?', [$filters['to']]);
        }

        return $query;
    }

    /**
     * ป้องกัน CSV / Excel Formula Injection (อักขระนำหน้า = + - @ tab CR)
     */
    private function sanitizeCsvCell(string $value): string
    {
        if ($value !== '' && preg_match('/^[=+\-@\t\r]/', $value)) {
            return "'" . $value;
        }

        return $value;
    }
}
