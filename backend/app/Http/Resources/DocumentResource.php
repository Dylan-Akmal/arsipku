<?php

namespace App\Http\Resources;

use App\Support\ExpiryStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\Document
 */
class DocumentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'document_number' => $this->document_number,
            'expiry_date' => $this->expiry_date?->toDateString(),
            'days_until_expiry' => ExpiryStatus::daysUntil($this->expiry_date),
            'expiry_status' => ExpiryStatus::for($this->expiry_date),
            'notes' => $this->notes,
            'status' => $this->status,
            'renewed_at' => $this->renewed_at?->toIso8601String(),
            'category' => new CategoryResource($this->whenLoaded('category')),
            'files_count' => $this->whenCounted('files'),
            'files' => DocumentFileResource::collection($this->whenLoaded('files')),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}