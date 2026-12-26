<?php

namespace App\Repositories\Admin;

use App\Models\Amenity;
use App\Models\Category;
use App\Models\Location;

class MasterDataRepository
{
    public function categories(array $filters = [])
    {
        return Category::query()
            ->with('parent')
            ->when(
                isset($filters['search']),
                fn ($query) => $query->where('name', 'like', '%' . $filters['search'] . '%')
            )
            ->when(
                isset($filters['is_active']),
                fn ($query) => $query->where('is_active', $filters['is_active'])
            )
            ->orderBy('sort_order')
            ->paginate(min((int) ($filters['per_page'] ?? 20), 100));
    }

    public function findCategory(Category $category): Category
    {
        return $category->load(['parent', 'children']);
    }

    public function createCategory(array $data): Category
    {
        return Category::create($data);
    }

    public function updateCategory(Category $category, array $data): Category
    {
        $category->update($data);

        return $category->fresh(['parent', 'children']);
    }

    public function locations(array $filters = [])
    {
        return Location::query()
            ->with('parent')
            ->when(
                isset($filters['search']),
                fn ($query) => $query->where('name', 'like', '%' . $filters['search'] . '%')
            )
            ->when(
                isset($filters['location_type']),
                fn ($query) => $query->where('location_type', $filters['location_type'])
            )
            ->when(
                isset($filters['is_active']),
                fn ($query) => $query->where('is_active', $filters['is_active'])
            )
            ->orderBy('sort_order')
            ->paginate(min((int) ($filters['per_page'] ?? 20), 100));
    }

    public function findLocation(Location $location): Location
    {
        return $location->load(['parent', 'children']);
    }

    public function createLocation(array $data): Location
    {
        return Location::create($data);
    }

    public function updateLocation(Location $location, array $data): Location
    {
        $location->update($data);

        return $location->fresh(['parent', 'children']);
    }

    public function amenities(array $filters = [])
    {
        return Amenity::query()
            ->when(
                isset($filters['search']),
                fn ($query) => $query->where('name', 'like', '%' . $filters['search'] . '%')
            )
            ->when(
                isset($filters['group']),
                fn ($query) => $query->where('group', $filters['group'])
            )
            ->when(
                isset($filters['is_active']),
                fn ($query) => $query->where('is_active', $filters['is_active'])
            )
            ->orderBy('group')
            ->orderBy('sort_order')
            ->paginate(min((int) ($filters['per_page'] ?? 20), 100));
    }

    public function findAmenity(Amenity $amenity): Amenity
    {
        return $amenity->loadCount('properties');
    }

    public function createAmenity(array $data): Amenity
    {
        return Amenity::create($data);
    }

    public function updateAmenity(Amenity $amenity, array $data): Amenity
    {
        $amenity->update($data);

        return $amenity->fresh();
    }
}