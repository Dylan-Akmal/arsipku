<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\DocumentFile
 */
class DocumentFileResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'original_name' => $this->original_name,
            'mime_type' => $this->mime_type,
            'size_bytes' => $this->size_bytes,
            'sort_order' => $this->sort_order,
            // Alamat unduh; butuh header Authorization karena berkas bersifat privat
            'url' => url("/api/documents/{$this->document_id}/files/{$this->id}"),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}