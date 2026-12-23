<?php

namespace App\Http\Controllers;

use App\Constants\DocumentStatus;
use App\Models\Document;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $christianYear = now()->year;
        $thaiYear = $christianYear + 543;

        // Base query scoped by role
        $baseQuery = Document::query();
        if ($user->role === 'user') {
            $baseQuery->where(function ($q) use ($user) {
                $q->where('created_by', $user->id)
                  ->orWhereHas('distributions', fn ($d) => $d->where('user_id', $user->id));
            });
        } elseif (in_array($user->role, ['clerk', 'director'], true)) {
            $baseQuery->where('status', '!=', DocumentStatus::DRAFT);
        }
// Year filter query (current Buddhist year)
        $yearQuery = (clone $baseQuery)->where(function ($q) use ($thaiYear, $christianYear) {
            $q->where('documents.doc_year', $thaiYear)
              ->orWhereYear('documents.document_date', $christianYear)
              ->orWhere(function ($sub) use ($christianYear) {
                  $sub->whereNull('documents.document_date')->whereYear('documents.created_at', $christianYear);
              });
        });

        // Role-specific pending count
        $pendingCount = match ($user->role) {
            'director' => (clone $baseQuery)->where('status', DocumentStatus::WAITING_DIRECTOR)->count(),
            'clerk'    => (clone $baseQuery)->whereIn('status', [DocumentStatus::RECEIVED, DocumentStatus::APPROVED])->count(),
            'user'     => (clone $baseQuery)->where(function ($q) use ($user) {
                $q->where(fn ($sub) => $sub->where('created_by', $user->id)->whereIn('status', [DocumentStatus::DRAFT, DocumentStatus::REJECTED]))
                  ->orWhereHas('distributions', fn ($d) => $d->where('user_id', $user->id)->where('is_read', false));
            })->count(),
            default    => (clone $baseQuery)->whereIn('status', [DocumentStatus::RECEIVED, DocumentStatus::WAITING_DIRECTOR])->count(),
        };

        $stats = [
            'total_year' => (clone $yearQuery)->count(),
            'pending'    => $pendingCount,
            'completed'  => (clone $yearQuery)->whereIn('status', [DocumentStatus::APPROVED, DocumentStatus::DISTRIBUTED])->count(),
            'urgent'     => (clone $baseQuery)
                ->where('meta->urgent', true)
                ->whereNotIn('status', [DocumentStatus::APPROVED, DocumentStatus::DISTRIBUTED, DocumentStatus::CANCELLED])
                ->count(),
        ];

        // Monthly stats for current year (1..12)
        $monthExpr = DB::getDriverName() === 'sqlite'
            ? "CAST(strftime('%m', COALESCE(document_date, created_at)) AS INTEGER)"
            : 'MONTH(COALESCE(document_date, created_at))';

        $monthlyRaw = (clone $yearQuery)
            ->selectRaw("{$monthExpr} as month_num, type, COUNT(*) as total")
            ->groupBy('month_num', 'type')
            ->get();

        $thaiMonths = ['ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];
        $monthlyStats = [];
        for ($m = 1; $m <= 12; $m++) {
            $internal = (int) ($monthlyRaw->first(fn ($r) => (int) $r->month_num === $m && $r->type === 'internal')->total ?? 0);
            $incoming = (int) ($monthlyRaw->first(fn ($r) => (int) $r->month_num === $m && $r->type === 'incoming')->total ?? 0);
            $monthlyStats[] = [
                'month'    => $thaiMonths[$m - 1],
                'internal' => $internal,
                'incoming' => $incoming,
                'total'    => $internal + $incoming,
            ];
        }

        // Top 5 departments in current year
        $departmentStats = (clone $yearQuery)
            ->join('departments', 'documents.department_id', '=', 'departments.id')
            ->select('departments.name', DB::raw('COUNT(documents.id) as total'))
            ->groupBy('departments.id', 'departments.name')
            ->orderByDesc('total')
            ->limit(5)
            ->get();

        // Action items waiting for current user
        $actionQuery = (clone $baseQuery)->with(['department:id,name', 'creator:id,name']);
        if ($user->role === 'director') {
            $actionQuery->where('status', DocumentStatus::WAITING_DIRECTOR);
        } elseif ($user->role === 'clerk') {
            $actionQuery->whereIn('status', [DocumentStatus::RECEIVED, DocumentStatus::APPROVED]);
        } elseif ($user->role === 'user') {
            $actionQuery->where(function ($q) use ($user) {
                $q->where(fn ($sub) => $sub->where('created_by', $user->id)->whereIn('status', [DocumentStatus::DRAFT, DocumentStatus::REJECTED]))
                  ->orWhereHas('distributions', fn ($d) => $d->where('user_id', $user->id)->where('is_read', false));
            });
        } else {
            $actionQuery->whereIn('status', [DocumentStatus::RECEIVED, DocumentStatus::WAITING_DIRECTOR, DocumentStatus::APPROVED]);
        }

        $actionItems = $actionQuery
            ->orderByDesc('updated_at')
            ->limit(6)
            ->get();

        $recentDocuments = (clone $baseQuery)
            ->with(['department:id,name', 'creator:id,name'])
            ->latest()
            ->limit(5)
            ->get();

        return Inertia::render('Dashboard', [
            'thaiYear'        => $thaiYear,
            'stats'           => $stats,
            'monthlyStats'    => $monthlyStats,
            'departmentStats' => $departmentStats,
            'actionItems'     => $actionItems,
            'recentDocuments' => $recentDocuments,
        ]);
    }
}
