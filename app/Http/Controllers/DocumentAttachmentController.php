<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\DocumentAttachment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class DocumentAttachmentController extends Controller
{
    /**
     * 📎 อัปโหลดไฟล์แนบ (เก็บใน local private disk + ตรวจสิทธิ์และชนิดไฟล์)
     */
    public function store(Request $request, Document $document)
    {
        $this->authorize('uploadAttachment', $document);

        $request->validate([
            'file' => 'required|file|mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx|max:10240',
        ]);

        $path = $request->file('file')->store('documents/attachments', 'local');

        $document->attachments()->create([
            'file_name' => $request->file('file')->getClientOriginalName(),
            'file_path' => $path,
            'uploaded_by' => auth()->id(),
        ]);

        return back()->with('success', 'อัปโหลดไฟล์แนบเรียบร้อยแล้ว');
    }

    /**
     * 🔒 เปิดดูไฟล์เอกสารหลัก (ต้องผ่าน Policy)
     */
    public function showMainFile(Document $document)
    {
        $this->authorize('view', $document);
        abort_unless($document->file_path, 404);

        return $this->serveFile($document->file_path, basename($document->file_path));
    }

    /**
     * 🔒 เปิดดูไฟล์แนบ (ต้องผ่าน Policy)
     */
    public function show(Document $document, DocumentAttachment $attachment)
    {
        $this->authorize('view', $document);
        abort_unless($attachment->document_id === $document->id, 404);

        return $this->serveFile($attachment->file_path, $attachment->file_name);
    }

    private function serveFile(string $path, string $filename)
    {
        // รองรับทั้งไฟล์ใหม่บน local disk และไฟล์เดิมที่เคยอยู่บน public disk
        foreach (['local', 'public'] as $disk) {
            if (Storage::disk($disk)->exists($path)) {
                return Storage::disk($disk)->response($path, $filename);
            }
        }

        abort(404, 'ไม่พบไฟล์เอกสาร');
    }
}
