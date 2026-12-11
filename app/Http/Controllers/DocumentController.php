<?php

namespace App\Http\Controllers;

use App\Constants\DocumentStatus;
use App\Models\Document;
use App\Models\Department;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class DocumentController extends Controller
{
    /**
     * 📥 Inbox / รายการเอกสาร
     */
    public function index(Request $request)
    {
        $user = auth()->user();

        /*
        |--------------------------------------------------------------------------
        | 1️⃣ Base Query + Relations
        |--------------------------------------------------------------------------
        */
        $query = Document::query()
            ->with([
                'department',
                'creator:id,name',
            ]);

        /*
        |--------------------------------------------------------------------------
        | 2️⃣ Role-based visibility
        |--------------------------------------------------------------------------
        */
        if ($user->role === 'user') {
            if ($request->boolean('mine')) {
                $query->where('created_by', $user->id);
            }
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
        // admin → เห็นทั้งหมด

        /*
        |--------------------------------------------------------------------------
        | 3️⃣ Search
        |--------------------------------------------------------------------------
        */
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('doc_no', 'like', "%{$search}%");
            });
        }

        /*
        |--------------------------------------------------------------------------
        | 4️⃣ Filters
        |--------------------------------------------------------------------------
        */
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('department')) {
            $query->where('department_id', $request->department);
        }

        if ($request->filled('creator')) {
            $query->where('created_by', $request->creator);
        }

        /*
        |--------------------------------------------------------------------------
        | 5️⃣ Pagination
        |--------------------------------------------------------------------------
        */
        $documents = $query
            ->latest()
            ->paginate(10)
            ->withQueryString();

        /*
        |--------------------------------------------------------------------------
        | 6️⃣ Summary
        |--------------------------------------------------------------------------
        */
        if ($user->role === 'user') {
            $summary = [
                'my_documents' => Document::where('created_by', $user->id)->count(),
                'pending' => Document::where('created_by', $user->id)
                    ->whereNotIn('status', [
                        DocumentStatus::APPROVED,
                        DocumentStatus::REJECTED,
                        DocumentStatus::DISTRIBUTED,
                    ])
                    ->count(),
                'approved' => Document::where('created_by', $user->id)
                    ->where('status', DocumentStatus::APPROVED)
                    ->count(),
                'rejected' => Document::where('created_by', $user->id)
                    ->where('status', DocumentStatus::REJECTED)
                    ->count(),
            ];
        } else {
            $summary = [
                'my_documents' => Document::count(),
                'pending' => Document::whereIn('status', [
                    DocumentStatus::RECEIVED,
                    DocumentStatus::WAITING_DIRECTOR,
                ])->count(),
                'approved'  => Document::where('status', DocumentStatus::APPROVED)->count(),
                'rejected'  => Document::where('status', DocumentStatus::REJECTED)->count(),
                'cancelled' => Document::where('status', DocumentStatus::CANCELLED)->count(),
            ];
        }

        /*
        |--------------------------------------------------------------------------
        | 7️⃣ Render
        |--------------------------------------------------------------------------
        */
        return Inertia::render('Documents/Index', [
            'documents'   => $documents,
            'summary'     => $summary,
            'statuses'    => Document::STATUS_LABELS,
            'departments' => Department::orderBy('name')->get(['id', 'name']),
            'filters'     => $request->only([
                'search',
                'status',
                'department',
                'mine',
                'creator',
            ]),
        ]);
    }

    /**
     * ➕ หน้า Create เอกสาร
     */
    public function create()
    {
        return Inertia::render('Documents/Create', [
            'departments' => Department::orderBy('name')->get(['id', 'name']),
            'today'       => now()->toDateString(),
        ]);
    }

    /**
     * 💾 สร้างเอกสาร (Draft)
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'title'         => ['required', 'string', 'max:255'],
            'department_id' => ['required', 'exists:departments,id'],
            'document_date' => ['nullable', 'date'],
        ]);

        $document = Document::create([
            'title'         => $data['title'],
            'department_id' => $data['department_id'],
            'document_date' => $data['document_date'] ?? now()->toDateString(),
            'created_by'    => Auth::id(),
            'status'        => DocumentStatus::DRAFT,
        ]);

        $document->logs()->create([
            'user_id'     => Auth::id(),
            'action'      => 'created',
            'from_status' => null,
            'to_status'   => DocumentStatus::DRAFT,
            'remark'      => 'สร้างเอกสาร',
        ]);

        return redirect()
            ->route('documents.index')
            ->with('success', 'สร้างเอกสารเรียบร้อยแล้ว');
    }

    /**
     * 👁 แสดงเอกสาร
     */
    public function show(Document $document)
    {
        $document->load([
            'logs.user',
            'attachments',
            'department',
            'creator:id,name',
            'distributions.user:id,name',
        ]);

        $users = in_array(auth()->user()->role, ['clerk', 'admin'])
            ? User::where('status', 'active')
                ->orderBy('name')
                ->get(['id', 'name', 'role'])
            : [];

        return Inertia::render('Documents/Show', [
            'document'  => $document,
            'canCancel' => $document->canBeCancelled(),
            'users'     => $users,
            'auth'      => [
                'user' => auth()->user(),
            ],
        ]);
    }
}
