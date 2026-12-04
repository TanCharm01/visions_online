<?php

namespace App\Models;

use App\Support\Duration;
use Database\Factories\ServiceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'category', 'description', 'price', 'duration_min', 'art_key', 'is_active', 'sort'])]
class Service extends Model
{
    /** @use HasFactory<ServiceFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'duration_min' => 'integer',
            'is_active' => 'boolean',
            'sort' => 'integer',
        ];
    }

    public function stylist(): BelongsTo
    {
        return $this->belongsTo(Stylist::class);
    }

    public function addons(): HasMany
    {
        return $this->hasMany(ServiceAddon::class)->orderBy('id');
    }

    /** "≈ 6 hrs" style duration, as in the prototype. */
    public function durationLabel(): string
    {
        return Duration::format($this->duration_min);
    }
}
