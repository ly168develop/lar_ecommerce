<?php

declare(strict_types=1);

namespace App\Actions\Admin\Catalog;

use App\Models\Brand;
use App\Services\AuditLogger;
use App\Services\ImageUploadService;
use App\Services\SlugGenerator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class SaveBrand
{
    private const FIELDS = ['name', 'slug', 'description', 'status', 'seo_title', 'seo_description'];

    public function __construct(
        private readonly AuditLogger $audit,
        private readonly SlugGenerator $slugs,
        private readonly ImageUploadService $images,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function __invoke(?Brand $brand, array $data, ?UploadedFile $logo = null, bool $removeLogo = false): Brand
    {
        $newLogo = $logo ? $this->images->store($logo, 'brands', thumbnail: false) : null;
        $oldLogo = $brand?->logo;

        try {
            $saved = DB::transaction(function () use ($brand, $data, $newLogo, $removeLogo): Brand {
                $creating = $brand === null;
                $brand ??= new Brand;
                $before = $creating ? [] : $brand->only(self::FIELDS);

                $brand->fill(collect($data)->only(self::FIELDS)->all());
                $brand->slug = $this->slugs->unique(
                    Brand::class,
                    ($data['slug'] ?? null) ?: ($creating ? $data['name'] : $brand->slug),
                    $brand->id,
                );

                if ($newLogo) {
                    $brand->logo = $newLogo;
                } elseif ($removeLogo) {
                    $brand->logo = null;
                }

                $brand->save();

                $creating
                    ? $this->audit->record('create', $brand, [], $brand->only(self::FIELDS))
                    : $this->audit->recordChanges('update', $brand, $before, $brand->only(self::FIELDS));

                return $brand;
            });
        } catch (\Throwable $e) {
            $this->images->delete($newLogo);
            throw $e;
        }

        if ($oldLogo && $oldLogo !== $saved->logo) {
            $this->images->delete($oldLogo);
        }

        return $saved;
    }
}
