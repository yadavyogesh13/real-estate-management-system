<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\AssignContactMessageRequest;
use App\Http\Requests\Api\V1\ReplyContactMessageRequest;
use App\Http\Resources\ContactMessageResource;
use App\Models\ContactMessage;
use App\Models\User;
use App\Repositories\ContactMessageRepository;
use App\Services\ContactMessageService;
use Illuminate\Http\Request;

class ContactMessageController extends Controller
{
    public function __construct(
        protected ContactMessageRepository $repository,
        protected ContactMessageService $service
    ) {}

    /**
     * Display contact message management page.
     */
    public function index()
    {
        return view('admin.contact-messages.index');
    }

    /**
     * AJAX listing with filters and statistics.
     */
    public function data(Request $request)
    {
        $filters = $request->validate([
            'status' => [
                'nullable',
                'in:new,in_progress,replied,closed'
            ],
            'assigned_to' => [
                'nullable',
                'integer',
                'exists:users,id'
            ],
            'source' => [
                'nullable',
                'string',
                'max:50'
            ],
            'date_from' => [
                'nullable',
                'date'
            ],
            'date_to' => [
                'nullable',
                'date',
                'after_or_equal:date_from'
            ],
            'search' => [
                'nullable',
                'string',
                'max:150'
            ],
            'per_page' => [
                'nullable',
                'integer',
                'min:1',
                'max:100'
            ],
        ]);

        $messages = $this->repository->paginate($filters);

        $statistics = [
            'total' => ContactMessage::count(),
            'new' => ContactMessage::where('status', 'new')->count(),
            'in_progress' => ContactMessage::where(
                'status',
                'in_progress'
            )->count(),
            'replied' => ContactMessage::where('status', 'replied')->count(),
            'closed' => ContactMessage::where('status', 'closed')->count(),
        ];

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
            'statistics' => $statistics,
        ]);
    }

    /**
     * Get individual contact message details.
     */
    public function show(ContactMessage $contactMessage)
    {
        $message = $this->repository->findById(
            $contactMessage->id
        );

        return response()->json([
            'success' => true,
            'message' => 'Contact message retrieved successfully.',
            'data' => new ContactMessageResource($message),
        ]);
    }

    /**
     * Assign contact message to an agent.
     */
    public function assign(
        AssignContactMessageRequest $request,
        ContactMessage $contactMessage
    ) {
        $message = $this->service->assign(
            $contactMessage,
            (int) $request->validated()['assigned_to'],
            auth()->user()
        );

        return response()->json([
            'success' => true,
            'message' => 'Contact message assigned successfully.',
            'data' => new ContactMessageResource($message),
        ]);
    }

    /**
     * Record reply to contact message.
     */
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

    /**
     * Close contact message.
     */
    public function close(ContactMessage $contactMessage)
    {
        $message = $this->service->close($contactMessage);

        return response()->json([
            'success' => true,
            'message' => 'Contact message closed successfully.',
            'data' => new ContactMessageResource($message),
        ]);
    }

    public function options()
    {
        $agents = User::query()
            ->where('status', 'active')
            ->whereHas('role', function ($query) {
                $query->where('slug', 'agent')
                    ->orWhere('slug', 'like', 'agent-user-%');
            })
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        return response()->json([
            'success' => true,
            'data' => [
                'agents' => $agents,
            ],
        ]);
    }

}
