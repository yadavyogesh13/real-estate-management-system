<?php

namespace App\Repositories;

use App\Models\ContactMessage;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ContactMessageRepository
{
    public function paginate(array $filters = []): LengthAwarePaginator
    {
        $query = ContactMessage::with(['assignedUser', 'creator']);

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['assigned_to'])) {
            $query->where('assigned_to', $filters['assigned_to']);
        }

        if (!empty($filters['source'])) {
            $query->where('source', $filters['source']);
        }

        if (!empty($filters['date_from'])) {
            $query->whereDate('created_at', '>=', $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $query->whereDate('created_at', '<=', $filters['date_to']);
        }

        if (!empty($filters['search'])) {
            $search = $filters['search'];

            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('subject', 'like', "%{$search}%");
            });
        }

        return $query->latest()
            ->paginate(min(max((int) ($filters['per_page'] ?? 15), 1), 100));
    }

    public function findById(int $id): ?ContactMessage
    {
        return ContactMessage::with([
            'assignedUser',
            'creator',
            'property',
        ])->find($id);
    }

    public function create(array $data): ContactMessage
    {
        return ContactMessage::create($data);
    }
}