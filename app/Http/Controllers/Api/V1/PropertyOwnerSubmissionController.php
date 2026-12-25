<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\AssignOwnerSubmissionRequest;
use App\Http\Requests\Api\V1\RejectOwnerSubmissionRequest;
use App\Http\Requests\Api\V1\StoreOwnerSubmissionRequest;
use App\Http\Resources\PropertyOwnerSubmissionResource;
use App\Models\PropertyOwnerSubmission;
use App\Repositories\PropertyOwnerSubmissionRepository;
use App\Services\PropertyOwnerSubmissionService;
use Illuminate\Http\Request;

class PropertyOwnerSubmissionController extends Controller
{
    public function __construct(
        protected PropertyOwnerSubmissionRepository $repository,
        protected PropertyOwnerSubmissionService $service
    ) {}

    // Public owner submission form
    public function store(StoreOwnerSubmissionRequest $request)
    {
        $submission = $this->service->create($request->validated());

        return response()->json([
            'success' => true,
            'message' => 'Your property submission has been received.',
            'data' => [
                'submission_id' => $submission->id,
                'status' => $submission->status,
            ],
        ], 201);
    }

    // Admin/agent list
    public function index(Request $request)
    {
        $filters = $request->validate([
            'status' => [
                'nullable',
                'in:pending,under_review,approved,rejected,converted',
            ],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'location_id' => ['nullable', 'integer', 'exists:locations,id'],
            'listing_type' => ['nullable', 'in:sale,rent,lease'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'search' => ['nullable', 'string', 'max:150'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $submissions = $this->repository->paginate($filters);

        return response()->json([
            'success' => true,
            'message' => 'Owner submissions retrieved successfully.',
            'data' => PropertyOwnerSubmissionResource::collection($submissions),
            'meta' => [
                'current_page' => $submissions->currentPage(),
                'last_page' => $submissions->lastPage(),
                'per_page' => $submissions->perPage(),
                'total' => $submissions->total(),
            ],
        ]);
    }

    public function show(PropertyOwnerSubmission $submission)
    {
        $submission = $this->repository->findById($submission->id);

        return response()->json([
            'success' => true,
            'message' => 'Owner submission retrieved successfully.',
            'data' => new PropertyOwnerSubmissionResource($submission),
        ]);
    }

    public function assignReviewer(
        AssignOwnerSubmissionRequest $request,
        PropertyOwnerSubmission $submission
    ) {
        $submission = $this->service->assignReviewer(
            $submission,
            (int) $request->validated('reviewed_by')
        );

        return response()->json([
            'success' => true,
            'message' => 'Submission assigned to reviewer successfully.',
            'data' => new PropertyOwnerSubmissionResource($submission),
        ]);
    }

    public function approve(PropertyOwnerSubmission $submission)
    {
        abort_unless(
            request()->user()?->hasPermission('owner_submission.approve'),
            403,
            'You are not authorized to approve submissions.'
        );

        $submission = $this->service->approve(
            $submission,
            request()->user()->id
        );

        return response()->json([
            'success' => true,
            'message' => 'Owner submission approved successfully.',
            'data' => new PropertyOwnerSubmissionResource($submission),
        ]);
    }

    public function reject(
        RejectOwnerSubmissionRequest $request,
        PropertyOwnerSubmission $submission
    ) {
        $submission = $this->service->reject(
            $submission,
            $request->user()->id,
            $request->validated()
        );

        return response()->json([
            'success' => true,
            'message' => 'Owner submission rejected successfully.',
            'data' => new PropertyOwnerSubmissionResource($submission),
        ]);
    }

    public function convert(PropertyOwnerSubmission $submission)
    {
        abort_unless(
            request()->user()?->hasPermission('owner_submission.convert'),
            403,
            'You are not authorized to convert submissions.'
        );

        $submission = $this->service->convert(
            $submission,
            request()->user()->id
        );

        return response()->json([
            'success' => true,
            'message' => 'Owner submission converted into a draft property.',
            'data' => new PropertyOwnerSubmissionResource($submission),
        ], 201);
    }
}