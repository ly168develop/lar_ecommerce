<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['title', 'eyebrow', 'subtitle', 'button_text', 'accent_text', 'layout', 'text_position', 'image', 'link', 'show_caption', 'position', 'sort_order', 'starts_at', 'ends_at', 'is_active'])]
class Banner extends Model
{
    use HasFactory, SoftDeletes;

    public const HOME = 'home';

    /** Hero layouts: image only (optionally with text laid over it), or text on one side and the image on the other. */
    public const LAYOUTS = ['full' => 'Ảnh toàn khung', 'split_right' => 'Chữ bên trái, ảnh bên phải', 'split_left' => 'Ảnh bên trái, chữ bên phải'];

    public const TEXT_POSITIONS = ['left' => 'Trái', 'center' => 'Giữa', 'right' => 'Phải'];

    /** @var array<string, mixed> */
    protected $attributes = ['position' => 'home', 'layout' => 'full', 'text_position' => 'left', 'sort_order' => 0, 'is_active' => true];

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
