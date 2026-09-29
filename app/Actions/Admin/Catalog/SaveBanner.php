<?php

declare(strict_types=1);

namespace App\Actions\Admin\Catalog;

use App\Models\Banner;
use App\Services\AuditLogger;
use App\Services\ImageUploadService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class SaveBanner
{
    private const FIELDS = ['title', 'eyebrow', 'subtitle', 'button_text', 'accent_text', 'layout', 'text_position', 'link', 'show_caption', 'sort_order', 'starts_at', 'ends_at', 'is_active'];

    public function __construct(private readonly AuditLogger $audit, private readonly ImageUploadService $images) {}

    /** @param  array<string, mixed>  $data */
    public function __invoke(?Banner $banner, array $data, ?UploadedFile $image): Banner
    {
        $stored = $image ? $this->images->store($image, 'banners', thumbnail: false) : null;
        $old = $banner?->image;

        try {
            $saved = DB::transaction(function () use ($banner, $data, $stored): Banner {
                $creating = $banner === null;
                $banner ??= new Banner;
                $before = $creating ? [] : $this->snapshot($banner);

                $banner->fill(collect($data)->only(self::FIELDS)->all());
                $banner->sort_order ??= 0;
                $banner->is_active = (bool) ($data['is_active'] ?? false);
                $banner->show_caption = (bool) ($data['show_caption'] ?? false);
                if ($stored) {
                    $banner->image = $stored;
                }
                $banner->save();

                $creating
                    ? $this->audit->record('create', $banner, [], $this->snapshot($banner))
                    : $this->audit->recordChanges('update', $banner, $before, $this->snapshot($banner));

                return $banner;
            });
        } catch (\Throwable $e) {
            $this->images->delete($stored);
            throw $e;
        }

        if ($stored && $old) {
            $this->images->delete($old);
        }

        return $saved;
    }

    public function delete(Banner $banner): void
    {
        DB::transaction(function () use ($banner): void {
            $this->audit->record('delete', $banner, ['title' => $banner->title]);
            $banner->delete();
        });
    }

    /** @return array<string, mixed> */
    private function snapshot(Banner $banner): array
    {
        return collect($banner->only(self::FIELDS))
            ->map(fn ($v) => $v instanceof \DateTimeInterface ? $v->format('Y-m-d H:i') : $v)->all();
    }
}
