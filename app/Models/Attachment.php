<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['issue_id', 'comment_id', 'uploaded_by_id', 'is_internal', 'original_name', 'path', 'mime_type', 'size'])]
class Attachment extends Model
{
    protected function casts(): array
    {
        return ['is_internal' => 'boolean'];
    }

    public function issue(): BelongsTo
    {
        return $this->belongsTo(Issue::class);
    }
}
