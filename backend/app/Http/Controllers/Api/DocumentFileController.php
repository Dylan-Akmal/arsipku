<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Document\StoreDocumentFileRequest;
use App\Http\Resources\DocumentFileResource;
use App\Models\Document;
use App\Models\DocumentFile;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentFileController extends Controller
{
    private const MAX_FILES_PER_DOCUMENT = 10;

    /**
     * Unggah satu berkas ke dokumen. Untuk beberapa halaman, panggil berulang kali.
     */
    public function store(StoreDocumentFileRequest $request, Document $document): JsonResponse
    {
        $existing = DocumentFile::where('document_id', $document->id);

        if ($existing->count() >= self::MAX_FILES_PER_DOCUMENT) {
            return response()->json([
                'message' => 'Satu dokumen maksimal memiliki '.self::MAX_FILES_PER_DOCUMENT.' berkas.',
            ], 422);
        }

        $uploaded = $request->file('file');

        // Ambil info berkas sebelum disimpan
        $originalName = Str::limit($uploaded->getClientOriginalName(), 250, '');
        $mimeType = $uploaded->getMimeType();
        $size = $uploaded->getSize();

        // Disimpan di disk privat (storage/app/private), tidak bisa diakses lewat URL publik
        $path = $uploaded->store("documents/{$document->user_id}/{$document->id}");

        $file = DocumentFile::create([
            'document_id' => $document->id,
            'storage_path' => $path,
            'original_name' => $originalName,
            'mime_type' => $mimeType,
            'size_bytes' => $size,
            'sort_order' => ((int) $existing->max('sort_order')) + 1,
        ]);

        return response()->json([
            'message' => 'Berkas berhasil diunggah.',
            'data' => new DocumentFileResource($file),
        ], 201);
    }

    /**
     * Unduh atau tampilkan berkas milik dokumen, hanya untuk pemiliknya.
     */
    public function show(Document $document, DocumentFile $file): StreamedResponse
    {
        Gate::authorize('view', $document);

        abort_unless(Storage::exists($file->storage_path), 404, 'Berkas tidak ditemukan di penyimpanan.');

        return Storage::response($file->storage_path, $file->original_name, [
            'Content-Type' => $file->mime_type,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function destroy(Document $document, DocumentFile $file): JsonResponse
    {
        Gate::authorize('update', $document);

        Storage::delete($file->storage_path);
        $file->delete();

        return response()->json([
            'message' => 'Berkas berhasil dihapus.',
        ]);
    }
}