<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['title', 'image', 'link', 'show_caption', 'position', 'sort_order', 'starts_at', 'ends_at', 'is_active'])]
class Banner extends Model
{
    use HasFactory, SoftDeletes;

    public const HOME = 'home';

    /** @var array<string, mixed> */
    protected $attributes = ['position' => 'home', 'sort_order' => 0, 'is_active' => true];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_active' => 'boolean',
            'show_caption' => 'boolean',
        ];
    }

    /**
     * Banners a visitor may see right now for a position, in display order.
     *
     * @param  Builder<Banner>  $query
     * @return Builder<Banner>
     */
    public function scopeLive(Builder $query, string $position = self::HOME): Builder
    {
        return $query->where('position', $position)
            ->where('is_active', true)
            ->where(fn (Builder $q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn (Builder $q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', now()))
            ->orderBy('sort_order')->orderBy('id');
    }
}
