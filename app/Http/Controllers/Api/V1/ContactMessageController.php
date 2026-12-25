<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\AssignContactMessageRequest;
use App\Http\Requests\Api\V1\ReplyContactMessageRequest;
use App\Http\Requests\Api\V1\StoreContactMessageRequest;
use App\Http\Resources\ContactMessageResource;
use App\Models\ContactMessage;
use App\Repositories\ContactMessageRepository;
use App\Services\ContactMessageService;
use Illuminate\Http\Request;

class ContactMessageController extends Controller
{
    public function __construct(
        protected ContactMessageRepository $repository,
        protected ContactMessageService $service
    ) {}

    // Public website form
    public function store(StoreContactMessageRequest $request)
    {
        $message = $this->service->create($request->validated());

        return response()->json([
            'success' => true,
            'message' => 'Your enquiry has been submitted successfully.',
            'data' => [
                'id' => $message->id,
                'status' => $message->status,
            ],
        ], 201);
    }

    // Admin/agent listing
    public function index(Request $request)
    {
        $filters = $request->validate([
            'status' => ['nullable', 'in:new,in_progress,replied,closed'],
            'assigned_to' => ['nullable', 'integer', 'exists:users,id'],
            'source' => ['nullable', 'string', 'max:50'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'search' => ['nullable', 'string', 'max:150'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $messages = $this->repository->paginate($filters);

        return response()->json([
            'success' => true,
            'message' => 'Contact messages retrieved successfully.',
            'data' => ContactMessageResource::collection($messages),
            'meta' => [
                'current_page' => $messages->currentPage(),
                'last_page' => $messages->lastPage(),
                'per_page' => $messages->perPage(),
                'total' => $messages->total(),
            ],
        ]);
    }

    public function show(ContactMessage $contactMessage)
    {
        $message = $this->repository->findById($contactMessage->id);

        return response()->json([
            'success' => true,
            'message' => 'Contact message retrieved successfully.',
            'data' => new ContactMessageResource($message),
        ]);
    }

    public function assign(
        AssignContactMessageRequest $request,
        ContactMessage $contactMessage
    ) {
        $message = $this->service->assign(
            $contactMessage,
            (int) $request->validated('assigned_to')
        );

        return response()->json([
            'success' => true,
            'message' => 'Contact message assigned successfully.',
            'data' => new ContactMessageResource($message),
        ]);
    }

    public function reply(
        ReplyContactMessageRequest $request,
        ContactMessage $contactMessage
    ) {
        $message = $this->service->reply(
            $contactMessage,
            $request->validated('reply_message')
        );

        return response()->json([
            'success' => true,
            'message' => 'Reply recorded successfully.',
            'data' => new ContactMessageResource($message),
        ]);
    }

    public function close(ContactMessage $contactMessage)
    {
        abort_unless(
            request()->user()?->hasPermission('contact_message.close'),
            403,
            'You are not authorized to close contact messages.'
        );

        $message = $this->service->close($contactMessage);

        return response()->json([
            'success' => true,
            'message' => 'Contact message closed successfully.',
            'data' => new ContactMessageResource($message),
        ]);
    }
}