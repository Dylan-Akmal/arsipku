<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentFile extends Model
{
    // Tabel hanya punya created_at
    const UPDATED_AT = null;

    protected $fillable = [
        'document_id',
        'storage_path',
        'original_name',
        'mime_type',
        'size_bytes',
        'sort_order',
    ];

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }
}
