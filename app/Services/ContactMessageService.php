<?php

namespace App\Services;

use App\Models\ContactMessage;
use App\Repositories\ContactMessageRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ContactMessageService
{
    public function __construct(
        protected ContactMessageRepository $repository,
        protected ActivityLogger $activityLogger
    ) {}

    public function create(array $data): ContactMessage
    {
        $data['source'] = $data['source'] ?? 'website';
        $data['status'] = 'new';
        $data['property_id'] = $data['property_id'] ?? null;  

        return $this->repository->create($data);
    }

   
    public function assign(
        ContactMessage $message,
        int $userId,
        \App\Models\User $performedBy
    ): ContactMessage {
        $this->ensureOpen($message);

        return DB::transaction(function () use ($message, $userId, $performedBy) {

            $message->update([
                'assigned_to' => $userId,
                'status' => 'in_progress',
            ]);

            $this->audit(
                'contact_message.assigned',
                $message,
                'Contact message assigned to user ID ' . $userId
                    . ' by ' . $performedBy->name
            );

            return $this->repository->findById($message->id);
        });
    }


    public function reply(
        ContactMessage $message,
        string $reply
    ): ContactMessage {
        $this->ensureOpen($message);

        return DB::transaction(function () use ($message, $reply) {
            $message->update([
                'reply_message' => $reply,
                'replied_at' => now(),
                'status' => 'replied',
            ]);

            $this->audit(
                'contact_message.replied',
                $message,
                'A reply was recorded for the contact message.'
            );

            return $this->repository->findById($message->id);
        });
    }

    public function close(ContactMessage $message): ContactMessage
    {
        $this->ensureOpen($message);

        return DB::transaction(function () use ($message) {
            $message->update([
                'status' => 'closed',
                'closed_at' => now(),
            ]);

            $this->audit(
                'contact_message.closed',
                $message,
                'Contact message was closed.'
            );

            return $this->repository->findById($message->id);
        });
    }

    private function ensureOpen(ContactMessage $message): void
    {
        if ($message->status === 'closed') {
            throw ValidationException::withMessages([
                'status' => ['This contact message is already closed.'],
            ]);
        }
    }

    private function audit(
        string $action,
        ContactMessage $message,
        string $description
    ): void {
        $this->activityLogger->log(
            action: $action,
            subject: $message,
            description: $description,
            properties: [
                'contact_message_id' => $message->id,
                'status' => $message->status,
            ],
            request: request()
        );
    }
}