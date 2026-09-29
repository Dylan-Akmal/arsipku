<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\DocumentResource;
use App\Models\Document;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class DocumentTrashController extends Controller
{
    /**
     * Daftar dokumen milik pengguna yang sudah dihapus (soft delete).
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $documents = $request->user()->documents()
            ->onlyTrashed()
            ->with('category')
            ->orderByDesc('deleted_at')
            ->paginate(15);

        return DocumentResource::collection($documents);
    }

    /**
     * Pulihkan dokumen yang sudah dihapus. Route model binding bawaan tidak
     * dipakai di sini karena secara default ia hanya menemukan dokumen yang
     * belum terhapus, jadi pencarian dilakukan manual dengan onlyTrashed().
     */
    public function restore(Request $request, int $document): JsonResponse
    {
        $doc = Document::onlyTrashed()->findOrFail($document);

        abort_unless((int) $doc->user_id === (int) $request->user()->id, 403);

        $doc->restore();
        $doc->load('category');

        return response()->json([
            'message' => 'Dokumen berhasil dipulihkan.',
            'data' => new DocumentResource($doc),
        ]);
    }
}