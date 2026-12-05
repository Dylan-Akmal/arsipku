<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Document\StoreDocumentRequest;
use App\Http\Requests\Document\UpdateDocumentRequest;
use App\Http\Resources\DocumentResource;
use App\Models\Document;
use App\Support\ExpiryStatus;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class DocumentController extends Controller
{
    /**
     * Daftar dokumen milik pengguna dengan pencarian, filter, dan paginasi.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'category_id' => ['nullable', 'integer'],
            'expiry' => ['nullable', Rule::in([
                ExpiryStatus::EXPIRED,
                ExpiryStatus::EXPIRING_SOON,
                ExpiryStatus::VALID,
                ExpiryStatus::NO_EXPIRY,
            ])],
            'status' => ['nullable', Rule::in(['active', 'archived'])],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $today = today();
        $soonLimit = $today->copy()->addDays(ExpiryStatus::EXPIRING_SOON_DAYS)->toDateString();

        $query = $request->user()->documents()
            ->with('category')
            ->withCount('files')
            ->where('status', $filters['status'] ?? 'active');

        if (! empty($filters['search'])) {
            $query->where('title', 'like', '%'.$filters['search'].'%');
        }

        if (! empty($filters['category_id'])) {
            $query->where('category_id', $filters['category_id']);
        }

        // whereDate membandingkan bagian tanggalnya saja, sehingga nilai tersimpan
        // yang masih membawa jam tidak membuat batas rentang meleset satu hari.
        match ($filters['expiry'] ?? null) {
            ExpiryStatus::EXPIRED => $query->whereDate('expiry_date', '<', $today),
            ExpiryStatus::EXPIRING_SOON => $query
                ->whereDate('expiry_date', '>=', $today)
                ->whereDate('expiry_date', '<=', $soonLimit),
            ExpiryStatus::VALID => $query->whereDate('expiry_date', '>', $soonLimit),
            ExpiryStatus::NO_EXPIRY => $query->whereNull('expiry_date'),
            default => null,
        };

        // Yang paling dekat kedaluwarsa tampil lebih dulu, tanpa tanggal di paling akhir
        $documents = $query
            ->orderByRaw('expiry_date IS NULL')
            ->orderBy('expiry_date')
            ->orderBy('id')
            ->paginate($filters['per_page'] ?? 15)
            ->withQueryString();

        return DocumentResource::collection($documents);
    }

    public function store(StoreDocumentRequest $request): JsonResponse
    {
        $document = $request->user()->documents()->create($request->validated());
        $document->load('category');

        return response()->json([
            'message' => 'Dokumen berhasil ditambahkan.',
            'data' => new DocumentResource($document),
        ], 201);
    }

    public function show(Document $document): JsonResponse
    {
        Gate::authorize('view', $document);

        $document->load('category', 'files');

        return response()->json([
            'data' => new DocumentResource($document),
        ]);
    }

    public function update(UpdateDocumentRequest $request, Document $document): JsonResponse
    {
        $document->update($request->validated());
        $document->load('category');

        return response()->json([
            'message' => 'Dokumen berhasil diperbarui.',
            'data' => new DocumentResource($document),
        ]);
    }

    public function destroy(Document $document): JsonResponse
    {
        Gate::authorize('delete', $document);

        // Soft delete: baris masih ada dengan deleted_at terisi
        $document->delete();

        return response()->json([
            'message' => 'Dokumen berhasil dihapus.',
        ]);
    }
}