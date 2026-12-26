<?php

namespace App\Services\Admin;

use App\Models\Amenity;
use App\Models\Category;
use App\Models\Location;
use App\Repositories\Admin\MasterDataRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MasterDataService
{
    public function __construct(
        protected MasterDataRepository $repository
    ) {}

    public function createCategory(array $data): Category
    {
        return DB::transaction(function () use ($data) {
            return $this->repository->createCategory($data);
        });
    }

    public function updateCategory(Category $category, array $data): Category
    {
        if (isset($data['parent_id'])) {
            $this->preventCategoryCycle($category, $data['parent_id']);
        }

        return DB::transaction(
            fn () => $this->repository->updateCategory($category, $data)
        );
    }

    private function preventCategoryCycle(Category $category, ?int $parentId): void
    {
        if (!$parentId) {
            return;
        }

        $descendantIds = $category->descendants()
            ->pluck('id')
            ->all();

        if ($parentId === $category->id || in_array($parentId, $descendantIds, true)) {
            throw ValidationException::withMessages([
                'parent_id' => 'A category cannot be its own parent or a descendant.',
            ]);
        }
    }

    public function createLocation(array $data): Location
    {
        return DB::transaction(function () use ($data) {
            return $this->repository->createLocation($data);
        });
    }

    public function updateLocation(Location $location, array $data): Location
    {
        if (isset($data['parent_id']) && $data['parent_id']) {
            $descendantIds = $location->children()
                ->with('children')
                ->get()
                ->flatMap(fn ($child) => [$child->id, ...$child->children->pluck('id')])
                ->all();

            if (
                (int) $data['parent_id'] === $location->id ||
                in_array((int) $data['parent_id'], $descendantIds, true)
            ) {
                throw ValidationException::withMessages([
                    'parent_id' => 'A location cannot be its own parent or a descendant.',
                ]);
            }
        }

        return DB::transaction(
            fn () => $this->repository->updateLocation($location, $data)
        );
    }

    public function createAmenity(array $data): Amenity
    {
        return DB::transaction(
            fn () => $this->repository->createAmenity($data)
        );
    }

    public function updateAmenity(Amenity $amenity, array $data): Amenity
    {
        return DB::transaction(
            fn () => $this->repository->updateAmenity($amenity, $data)
        );
    }

    public function changeStatus($model, bool $isActive)
    {
        $model->update(['is_active' => $isActive]);

        return $model->fresh();
    }
}