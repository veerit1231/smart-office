<?php

namespace App\Http\Controllers;

use App\Constants\DocumentStatus;
use App\Models\Department;
use App\Models\Document;
use App\Models\User;
use App\Notifications\DocumentWorkflowNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class DocumentController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();

        $baseScope = Document::query();

        if ($user->role === 'user') {
            $baseScope->where(function ($q) use ($user) {
                $q->where('created_by', $user->id)
                  ->orWhereHas('distributions', fn ($d) => $d->where('user_id', $user->id));
            });
        } elseif ($user->role === 'clerk') {
            $baseScope->whereIn('status', [
                DocumentStatus::RECEIVED,
                DocumentStatus::WAITING_DIRECTOR,
                DocumentStatus::APPROVED,
                DocumentStatus::REJECTED,
                DocumentStatus::DISTRIBUTED,
                DocumentStatus::CANCELLED,
            ]);
        } elseif ($user->role === 'director') {
            $baseScope->whereIn('status', [
                DocumentStatus::WAITING_DIRECTOR,
                DocumentStatus::APPROVED,
                DocumentStatus::REJECTED,
                DocumentStatus::DISTRIBUTED,
            ]);
        }

        $query = (clone $baseScope)
            ->with([
                'department',
                'creator:id,name',
            ])
            ->withCount('attachments');

        if ($user->role === 'user' && $request->boolean('mine')) {
            $query->where('created_by', $user->id);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('doc_no', 'like', "%{$search}%");
            });
        }

        if ($request->filled('type') && in_array($request->type, ['internal', 'incoming'], true)) {
            $query->where('type', $request->type);
        }

        if ($request->filled('status')) {
            if ($request->status === 'pending') {
                $query->whereIn('status', [
                    DocumentStatus::DRAFT,
                    DocumentStatus::RECEIVED,
                    DocumentStatus::WAITING_DIRECTOR,
                ]);
            } else {
                $query->where('status', $request->status);
            }
        }

        if ($request->filled('department')) {
            $query->where('department_id', $request->department);
        }

        if ($request->filled('year')) {
            $buddhistYear = (int) $request->year;
            $christianYear = $buddhistYear - 543;
            $query->where(function ($q) use ($buddhistYear, $christianYear) {
                $q->where('doc_year', $buddhistYear)
                  ->orWhereYear('document_date', $christianYear)
                  ->orWhere(function ($sub) use ($christianYear) {
                      $sub->whereNull('document_date')->whereYear('created_at', $christianYear);
                  });
            });
        }

        if ($request->boolean('urgent')) {
            $query->where('meta->urgent', true);
        }

        if ($request->filled('creator')) {
            $query->where('created_by', $request->creator);
        }

        $sort = in_array($request->sort, ['created_at', 'document_date', 'doc_no'], true)
            ? $request->sort
            : 'created_at';
        $direction = $request->direction === 'asc' ? 'asc' : 'desc';
        $perPage = in_array((int) $request->per_page, [10, 15, 30, 50], true)
            ? (int) $request->per_page
            : 15;

        $documents = $query
            ->orderBy($sort, $direction)
            ->orderBy('id', 'desc')
            ->paginate($perPage)
            ->withQueryString();

        // สรุปตัวเลขตามขอบเขตเอกสารที่ผู้ใช้แต่ละ role มองเห็นจริง
        if ($user->role === 'user') {
            $summary = [
                'my_documents' => (clone $baseScope)->count(),
                'pending'      => (clone $baseScope)->whereIn('status', [
                    DocumentStatus::DRAFT,
                    DocumentStatus::RECEIVED,
                    DocumentStatus::WAITING_DIRECTOR,
                ])->count(),
                'approved'     => (clone $baseScope)->where('status', DocumentStatus::APPROVED)->count(),
                'rejected'     => (clone $baseScope)->where('status', DocumentStatus::REJECTED)->count(),
            ];
        } else {
            $pendingStatuses = $user->role === 'director'
                ? [DocumentStatus::WAITING_DIRECTOR]
                : [DocumentStatus::RECEIVED, DocumentStatus::WAITING_DIRECTOR];

            $summary = [
                'my_documents' => (clone $baseScope)->count(),
                'pending'      => (clone $baseScope)->whereIn('status', $pendingStatuses)->count(),
                'approved'     => (clone $baseScope)->where('status', DocumentStatus::APPROVED)->count(),
                'rejected'     => (clone $baseScope)->where('status', DocumentStatus::REJECTED)->count(),
                'cancelled'    => (clone $baseScope)->where('status', DocumentStatus::CANCELLED)->count(),
            ];
        }

        $currentThaiYear = now()->year + 543;
        $docYears = Document::whereNotNull('doc_year')
            ->distinct()
            ->pluck('doc_year')
            ->map(fn ($y) => (int) $y);
        $dateYears = Document::whereNotNull('document_date')
            ->pluck('document_date')
            ->map(fn ($d) => $d->year + 543);
        $years = collect([$currentThaiYear])
            ->merge($docYears)
            ->merge($dateYears)
            ->filter(fn ($y) => $y > 2500)
            ->unique()
            ->sortDesc()
            ->values();

        $creatorName = null;
        if ($request->filled('creator')) {
            $creatorName = User::where('id', $request->creator)->value('name');
        }

        return Inertia::render('Documents/Index', [
            'documents'         => $documents,
            'summary'           => $summary,
            'statuses'          => Document::STATUS_LABELS,
            'departments'       => Department::orderBy('name')->get(['id', 'name']),
            'activeDepartments' => Department::active()->orderBy('name')->get(['id', 'name']),
            'years'             => $years,
            'today'             => now()->toDateString(),
            'creatorName'       => $creatorName,
            'filters'           => [
                'search'     => $request->input('search', ''),
                'type'       => $request->input('type', ''),
                'status'     => $request->input('status', ''),
                'department' => $request->input('department', ''),
                'year'       => $request->input('year', ''),
                'urgent'     => $request->boolean('urgent'),
                'mine'       => $request->boolean('mine'),
                'creator'    => $request->input('creator', ''),
                'sort'       => $sort,
                'direction'  => $direction,
                'per_page'   => $perPage,
            ],
        ]);
    }

    public function create()
    {
        return Inertia::render('Documents/Create', [
            'departments' => Department::active()->orderBy('name')->get(['id', 'name']),
            'today'       => now()->toDateString(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title'         => ['required', 'string', 'max:2000'],
            'department_id' => ['required', 'exists:departments,id'],
            'document_date' => ['nullable', 'date'],
            'file'          => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx', 'max:10240'],
            'urgent'        => ['nullable', 'boolean'],
            'remark'        => ['nullable', 'string', 'max:255'],
            'submit_now'    => ['nullable', 'boolean'],
        ]);

        $submitNow = $request->boolean('submit_now');
        $status = $submitNow ? DocumentStatus::RECEIVED : DocumentStatus::DRAFT;

        $document = Document::create([
            'title'         => $data['title'],
            'type'          => 'internal',
            'department_id' => $data['department_id'],
            'document_date' => $data['document_date'] ?? now()->toDateString(),
            'created_by'    => Auth::id(),
            'status'        => $status,
            'current_step'  => $submitNow ? 'clerk' : null,
            'submitted_at'  => $submitNow ? now() : null,
            'meta'          => [
                'urgent' => $request->boolean('urgent'),
            ],
        ]);

        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $path = $file->store('documents/attachments', 'local');
            $document->attachments()->create([
                'file_name'   => $file->getClientOriginalName(),
                'file_path'   => $path,
                'uploaded_by' => Auth::id(),
            ]);
        }

        $document->logs()->create([
            'user_id'     => Auth::id(),
            'action'      => 'created',
            'from_status' => null,
            'to_status'   => DocumentStatus::DRAFT,
            'remark'      => $data['remark'] ?? 'สร้างเอกสาร',
        ]);

        if ($submitNow) {
            $document->logs()->create([
                'user_id'     => Auth::id(),
                'action'      => 'submit_user',
                'from_status' => DocumentStatus::DRAFT,
                'to_status'   => DocumentStatus::RECEIVED,
                'remark'      => $data['remark'] ?? 'ผู้ใช้ส่งเอกสารถึงธุรการ',
            ]);

            $urgentPrefix = $request->boolean('urgent') ? '[ด่วน] ' : '';
            User::where('role', 'clerk')->where('status', 'active')->each(fn ($clerk) =>
                $clerk->notify(new DocumentWorkflowNotification(
                    $document,
                    'มีเอกสารใหม่ส่งถึงธุรการ',
                    "{$urgentPrefix}เรื่อง: {$document->title}"
                ))
            );
        }

        return redirect()
            ->route('documents.index')
            ->with('success', $submitNow ? 'สร้างและส่งเอกสารถึงธุรการเรียบร้อยแล้ว' : 'บันทึกร่างเอกสารเรียบร้อยแล้ว');
    }

    public function edit(Document $document)
    {
        $this->authorize('update', $document);

        $departments = Department::where('is_active', true)
            ->orWhere('id', $document->department_id)
            ->orderBy('name')
            ->get(['id', 'name']);

        return Inertia::render('Documents/Edit', [
            'document'    => $document,
            'departments' => $departments,
        ]);
    }

    public function update(Request $request, Document $document)
    {
        $this->authorize('update', $document);

        $data = $request->validate([
            'title'         => ['required', 'string', 'max:2000'],
            'department_id' => ['required', 'exists:departments,id'],
            'document_date' => ['nullable', 'date'],
            'file'          => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
            'urgent'        => ['nullable', 'boolean'],
            'remark'        => ['nullable', 'string', 'max:255'],
        ]);

        $meta = $document->meta ?? [];
        if ($request->has('urgent')) {
            $meta['urgent'] = $request->boolean('urgent');
        }

        $updateData = [
            'title'         => $data['title'],
            'department_id' => $data['department_id'],
            'document_date' => $data['document_date'] ?? $document->document_date,
            'meta'          => $meta,
        ];

        if ($request->hasFile('file')) {
            if ($document->file_path) {
                Storage::disk('local')->delete($document->file_path);
                Storage::disk('public')->delete($document->file_path);
            }
            $updateData['file_path'] = $request->file('file')->store('documents/incoming', 'local');
        }

        $document->update($updateData);

        $document->logs()->create([
            'user_id'     => Auth::id(),
            'action'      => 'updated',
            'from_status' => $document->status,
            'to_status'   => $document->status,
            'remark'      => $data['remark'] ?? 'แก้ไขรายละเอียดเอกสาร',
        ]);

        return redirect()
            ->route('documents.show', $document)
            ->with('success', 'บันทึกการแก้ไขเอกสารเรียบร้อยแล้ว');
    }

    public function updateTitle(Request $request, Document $document)
    {
        $this->authorize('updateTitle', $document);

        $data = $request->validate([
            'title'  => ['required', 'string', 'max:2000'],
            'remark' => ['nullable', 'string', 'max:255'],
        ]);

        $oldTitle = $document->title;
        $newTitle = trim($data['title']);

        if ($oldTitle === $newTitle) {
            return back()->with('success', 'ชื่อเรื่องไม่มีการเปลี่ยนแปลง');
        }

        $document->update([
            'title' => $newTitle,
        ]);

        $remarkText = trim((string) ($data['remark'] ?? ''));
        $logRemark = $remarkText !== ''
            ? "เปลี่ยนชื่อเรื่องจาก \"{$oldTitle}\" เป็น \"{$newTitle}\" (เหตุผล: {$remarkText})"
            : "เปลี่ยนชื่อเรื่องจาก \"{$oldTitle}\" เป็น \"{$newTitle}\"";

        $document->logs()->create([
            'user_id'     => Auth::id(),
            'action'      => 'title_updated',
            'from_status' => $document->status,
            'to_status'   => $document->status,
            'remark'      => $logRemark,
        ]);

        return back()->with('success', 'แก้ไขชื่อเรื่องเอกสารเรียบร้อยแล้ว');
    }

    public function show(Document $document)
    {
        $this->authorize('view', $document);

        $document->load([
            'logs.user',
            'attachments',
            'department',
            'creator:id,name',
            'distributions.user:id,name',
        ]);

        $users = in_array(auth()->user()->role, ['clerk', 'admin'], true)
            ? User::where('status', 'active')
                ->with('department:id,name')
                ->orderBy('name')
                ->get(['id', 'name', 'role', 'department_id'])
            : [];

        return Inertia::render('Documents/Show', [
            'document'            => $document,
            'canCancel'           => auth()->user()->can('cancel', $document),
            'canDelete'           => auth()->user()->can('delete', $document),
            'canEdit'             => auth()->user()->can('update', $document),
            'canEditTitle'        => auth()->user()->can('updateTitle', $document),
            'canUploadAttachment' => auth()->user()->can('uploadAttachment', $document),
            'users'               => $users,
        ]);
    }

    public function destroy(Document $document)
    {
        $this->authorize('delete', $document);

        foreach ($document->attachments as $att) {
            Storage::disk('local')->delete($att->file_path);
            Storage::disk('public')->delete($att->file_path);
        }

        if ($document->file_path) {
            Storage::disk('local')->delete($document->file_path);
            Storage::disk('public')->delete($document->file_path);
        }

        $document->attachments()->delete();
        $document->logs()->delete();
        $document->forceDelete();

        return redirect()
            ->route('documents.index')
            ->with('success', 'ลบเอกสารร่างเรียบร้อยแล้ว');
    }
}
