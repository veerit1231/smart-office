<?php

namespace App\Http\Controllers;

use App\Constants\DocumentStatus;
use App\Models\Document;
use App\Models\Department;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ReportController extends Controller
{
    public function documents(Request $request)
    {
        $filters = [
            'type'       => $request->input('type'),
            'department' => $request->input('department'),
            'status'     => $request->input('status'),
            'from'       => $request->input('from'),
            'to'         => $request->input('to'),
        ];

        $user = auth()->user();

        $query = Document::query()
            ->with(['department', 'creator:id,name']);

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

        $documents = $query->latest()->get();

        $summary = [
            'total'       => $documents->count(),
            'incoming'    => $documents->where('type', 'incoming')->count(),
            'internal'    => $documents->where('type', 'internal')->count(),
            'approved'    => $documents->whereIn('status', [
                DocumentStatus::APPROVED,
                DocumentStatus::DISTRIBUTED,
            ])->count(),
            'rejected'    => $documents->where('status', DocumentStatus::REJECTED)->count(),
            'waiting'     => $documents->whereIn('status', [
                DocumentStatus::WAITING_DIRECTOR,
                DocumentStatus::RECEIVED,
            ])->count(),
            'cancelled'   => $documents->where('status', DocumentStatus::CANCELLED)->count(),
        ];

        return Inertia::render('Documents/Reports/DocumentsReport', [
            'documents'   => $documents,
            'summary'     => $summary,
            'filters'     => $filters,
            'statuses'    => Document::STATUS_LABELS,
            'departments' => Department::orderBy('name')->get(['id', 'name']),
        ]);
    }
}
