<?php

namespace App\Http\Controllers;

use App\Constants\DocumentStatus;
use App\Models\Department;
use App\Models\Document;
use App\Models\DocumentLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class ExternalDocumentController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(in_array(Auth::user()->role, ['clerk', 'admin'], true), 403);

        $query = Document::where('type', 'incoming')
            ->with(['department:id,name', 'creator:id,name']);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('doc_no', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('department')) {
            $query->where('department_id', $request->department);
        }

        $documents = $query
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Documents/Incoming/Index', [
            'documents'   => $documents,
            'departments' => Department::orderBy('name')->get(['id', 'name']),
            'statuses'    => Document::STATUS_LABELS,
            'filters'     => [
                'search'     => $request->input('search', ''),
                'status'     => $request->input('status', ''),
                'department' => $request->input('department', ''),
            ],
        ]);
    }

    public function create()
    {
        abort_unless(in_array(Auth::user()->role, ['clerk', 'admin'], true), 403);

        return Inertia::render('Documents/ExternalCreate', [
            'departments' => Department::active()->orderBy('name')->get(['id', 'name']),
            'today'       => now()->toDateString(),
        ]);
    }

    public function store(Request $request)
    {
        abort_unless(in_array(Auth::user()->role, ['clerk', 'admin'], true), 403);

        $data = $request->validate([
            'file'          => 'required|file|mimes:pdf|max:10240',
            'department_id' => 'required|exists:departments,id',
            'title'         => 'required|string|max:2000',
            'doc_no'        => 'nullable|string|max:100',
            'doc_date'      => 'required|date',
            'received_date' => 'required|date',
            'purpose'       => 'required|in:inform,consider,notify',
            'notify_to'     => 'nullable|string|max:255',
            'remark'        => 'nullable|string|max:500',
            'urgent'        => 'boolean',
        ]);

        $path = $request->file('file')->store(
            'documents/incoming',
            'local'
        );

        $docNo = $data['doc_no'] ?: Document::generateIncomingNumber();

        $document = Document::create([
            'doc_no'        => $docNo,
            'doc_year'      => now()->year + 543,
            'title'         => $data['title'],
            'type'          => 'incoming',
            'status'        => DocumentStatus::RECEIVED,
            'current_step'  => 'clerk',
            'created_by'    => Auth::id(),
            'department_id' => $data['department_id'],
            'document_date' => $data['doc_date'],
            'submitted_at'  => now(),
            'file_path'     => $path,
            'meta'          => [
                'doc_date'      => $data['doc_date'],
                'received_date' => $data['received_date'],
                'purpose'       => $data['purpose'],
                'notify_to'     => $data['notify_to'] ?? null,
                'remark'        => $data['remark'] ?? null,
                'urgent'        => $request->boolean('urgent'),
            ],
        ]);

        DocumentLog::create([
            'document_id' => $document->id,
            'user_id'     => Auth::id(),
            'action'      => 'received',
            'from_status' => null,
            'to_status'   => DocumentStatus::RECEIVED,
            'remark'      => $data['remark'] ?? 'รับเอกสารภายนอกเข้าระบบ',
        ]);

        return redirect()
            ->route('documents.incoming.index')
            ->with('success', 'รับเอกสารภายนอกเรียบร้อยแล้ว');
    }
}
