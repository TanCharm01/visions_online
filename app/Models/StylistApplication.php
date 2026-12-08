<?php

namespace App\Models;

use App\Enums\ApplicationStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A "Become a stylist" application. Status and review fields are set by StylistApplications only. */
#[Fillable(['business_name', 'owner_name', 'email', 'phone', 'categories', 'offers_studio', 'offers_house_call', 'area', 'bio'])]
class StylistApplication extends Model
{
    protected function casts(): array
    {
        return [
            'categories' => 'array',
            'offers_studio' => 'boolean',
            'offers_house_call' => 'boolean',
            'status' => ApplicationStatus::class,
            'reviewed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function photos(): HasMany
    {
        return $this->hasMany(ApplicationPhoto::class, 'application_id')->orderBy('id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function stylist(): BelongsTo
    {
        return $this->belongsTo(Stylist::class);
    }

    public function scopePending(Builder $query): void
    {
        $query->where('status', ApplicationStatus::Pending->value);
    }

    public function isPending(): bool
    {
        return $this->status === ApplicationStatus::Pending;
    }

    public function modesLabel(): string
    {
        return collect([$this->offers_studio ? 'Studio' : null, $this->offers_house_call ? 'House calls' : null])->filter()->implode(' & ');
    }
}
