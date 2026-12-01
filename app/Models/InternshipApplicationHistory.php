<?php

namespace App\Models;

use App\Enums\InternshipApplicationStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One audit-trail row: an application was submitted, or its status / applicant-visible
 * remarks changed. Written only by InternshipApplication's model events.
 */
#[Fillable([
    'internship_application_id',
    'from_status',
    'to_status',
    'remarks',
    'changed_by',
])]
class InternshipApplicationHistory extends Model
{
    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'from_status' => InternshipApplicationStatus::class,
            'to_status' => InternshipApplicationStatus::class,
            'created_at' => 'datetime',
        ];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(InternshipApplication::class, 'internship_application_id');
    }

    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
