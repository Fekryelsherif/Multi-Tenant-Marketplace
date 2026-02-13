<?php

namespace App\Services;

use App\Models\Service;
use App\Repositories\Contracts\ServiceRepositoryInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ServiceService
{
    public function __construct(
        protected ServiceRepositoryInterface $repo
    ) {}

    public function paginateForTenant(int $tenantId, array $filters, int $perPage)
    {
        return $this->repo->paginateForTenant($tenantId, $filters, $perPage);
    }

    public function get(int $id): ?Service
    {
        return $this->repo->find($id);
    }

    public function create(array $data, array $images = []): Service
    {
        return DB::transaction(function () use ($data, $images) {
            $service = $this->repo->create($data);
            $this->storeImages($service, $images);
            return $service->load('images');
        });
    }

    public function update(Service $service, array $data, array $images = [], bool $replaceImages = false): Service
    {
        return DB::transaction(function () use ($service, $data, $images, $replaceImages) {
            $this->repo->update($service, $data);

            if ($replaceImages) {
                $this->deleteAllImages($service);
            }

            if (!empty($images)) {
                $this->storeImages($service, $images);
            }

            return $service->load('images');
        });
    }

    public function delete(Service $service): bool
    {
        $this->deleteAllImages($service);
        return $this->repo->delete($service);
    }

    /* ================= Helpers ================= */

    protected function storeImages(Service $service, array $images): void
    {
        foreach ($images as $index => $image) {
            /** @var UploadedFile $image */
            $path = $image->store('services', 'public');

            $service->images()->create([
                'path' => $path,
                'is_main' => $index === 0 && !$service->images()->exists(),
            ]);
        }
    }

    protected function deleteAllImages(Service $service): void
    {
        foreach ($service->images as $img) {
            Storage::disk('public')->delete($img->path);
            $img->delete();
        }
    }
}
