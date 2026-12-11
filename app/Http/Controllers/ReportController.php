<?php

namespace App\Http\Controllers;

use App\Constants\DocumentStatus;
use App\Models\Document;
use App\Models\Department;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ReportController extends Controller
{
    /**
     * รายงานเอกสาร (แยกตามประเภท)
     */
    public function documents(Request $request)
    {
        $filters = [
            'type'       => $request->input('type'),        // incoming | internal
            'department' => $request->input('department'),  // department_id
            'status'     => $request->input('status'),
            'from'       => $request->input('from'),
            'to'         => $request->input('to'),
        ];

        $query = Document::query()
            ->with('department');

        if ($filters['type']) {
            $query->where('type', $filters['type']);
        }

        if ($filters['department']) {
            $query->where('department_id', $filters['department']);
        }

        if ($filters['status']) {
            $query->where('status', $filters['status']);
        }

        if ($filters['from'] && $filters['to']) {
            $query->whereBetween('created_at', [
                $filters['from'] . ' 00:00:00',
                $filters['to'] . ' 23:59:59',
            ]);
        }

        $documents = $query
            ->latest()
            ->get();

        $summary = [
            'total'     => $documents->count(),
            'incoming'  => $documents->where('type', 'incoming')->count(),
            'internal'  => $documents->where('type', 'internal')->count(),
            'approved'  => $documents->where('status', DocumentStatus::APPROVED)->count(),
            'rejected'  => $documents->where('status', DocumentStatus::REJECTED)->count(),
            'waiting'   => $documents->whereIn('status', [
                DocumentStatus::WAITING_DIRECTOR,
                DocumentStatus::RECEIVED,
            ])->count(),
        ];

        return Inertia::render('Documents/Reports/DocumentsReport', [
            'documents'   => $documents,
            'summary'     => $summary,
            'filters'     => $filters,
            'departments' => Department::select('id', 'name')->get(),
        ]);
    }
}
