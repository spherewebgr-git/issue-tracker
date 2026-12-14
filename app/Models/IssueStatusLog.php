<?php

namespace App\Models;

use App\Enums\IssueStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['issue_id', 'from_status', 'to_status', 'actor_id', 'actor_name', 'created_at'])]
class IssueStatusLog extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'from_status' => IssueStatus::class,
            'to_status' => IssueStatus::class,
            'created_at' => 'datetime',
        ];
    }
}
