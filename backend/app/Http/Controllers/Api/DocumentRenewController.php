<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Document\RenewDocumentRequest;
use App\Http\Resources\DocumentResource;
use App\Models\Document;
use Illuminate\Http\JsonResponse;

class DocumentRenewController extends Controller
{
    /**
     * Tandai dokumen sudah diperpanjang dengan tanggal berlaku baru.
     */
    public function __invoke(RenewDocumentRequest $request, Document $document): JsonResponse
    {
        $document->update([
            'expiry_date' => $request->validated('expiry_date'),
            'renewed_at' => now(),
            'status' => 'active',
        ]);

        $document->load('category');

        return response()->json([
            'message' => 'Masa berlaku dokumen berhasil diperbarui.',
            'data' => new DocumentResource($document),
        ]);
    }
}