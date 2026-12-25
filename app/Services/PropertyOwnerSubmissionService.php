<?php

namespace App\Services;

use App\Models\Property;
use App\Models\PropertyImage;
use App\Models\PropertyOwnerSubmission;
use App\Repositories\PropertyOwnerSubmissionRepository;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PropertyOwnerSubmissionService
{
    public function __construct(
        protected PropertyOwnerSubmissionRepository $repository,
        protected ActivityLogger $activityLogger
    ) {}

    public function create(array $data): PropertyOwnerSubmission
    {
        $files = $data['images'] ?? [];

        unset($data['images']);

        $storedPaths = [];

        try {
            foreach ($files as $file) {
                if ($file instanceof UploadedFile) {
                    $storedPaths[] = $file->store(
                        'owner-submissions',
                        'public'
                    );
                }
            }

            $data['images'] = $storedPaths;
            $data['status'] = 'pending';
            $data['price_negotiable'] = $data['price_negotiable'] ?? false;
            $data['area_unit'] = $data['area_unit'] ?? 'sqft';

            $submission = $this->repository->create($data);

            return $this->repository->findById($submission->id);
        } catch (\Throwable $exception) {
            foreach ($storedPaths as $path) {
                Storage::disk('public')->delete($path);
            }

            throw $exception;
        }
    }

    public function assignReviewer(
        PropertyOwnerSubmission $submission,
        int $reviewerId
    ): PropertyOwnerSubmission {
        $this->ensurePendingOrUnderReview($submission);

        return DB::transaction(function () use ($submission, $reviewerId) {
            $submission->update([
                'reviewed_by' => $reviewerId,
                'status' => 'under_review',
            ]);

            $this->audit(
                'owner_submission.assigned',
                $submission,
                'Owner submission assigned to reviewer ID ' . $reviewerId
            );

            return $this->repository->findById($submission->id);
        });
    }

    public function approve(
        PropertyOwnerSubmission $submission,
        int $reviewerId
    ): PropertyOwnerSubmission {
        $this->ensurePendingOrUnderReview($submission);

        return DB::transaction(function () use ($submission, $reviewerId) {
            $submission->update([
                'status' => 'approved',
                'reviewed_by' => $reviewerId,
                'reviewed_at' => now(),
                'rejection_reason' => null,
            ]);

            $this->audit(
                'owner_submission.approved',
                $submission,
                'Owner property submission approved.'
            );

            return $this->repository->findById($submission->id);
        });
    }

    public function reject(
        PropertyOwnerSubmission $submission,
        int $reviewerId,
        array $data
    ): PropertyOwnerSubmission {
        $this->ensurePendingOrUnderReview($submission);

        return DB::transaction(function () use ($submission, $reviewerId, $data) {
            $submission->update([
                'status' => 'rejected',
                'reviewed_by' => $reviewerId,
                'reviewed_at' => now(),
                'rejection_reason' => $data['rejection_reason'],
                'admin_notes' => $data['admin_notes'] ?? null,
            ]);

            $this->audit(
                'owner_submission.rejected',
                $submission,
                'Owner property submission rejected.'
            );

            return $this->repository->findById($submission->id);
        });
    }

    public function convert(
        PropertyOwnerSubmission $submission,
        int $userId
    ): PropertyOwnerSubmission {
        if ($submission->status !== 'approved') {
            throw ValidationException::withMessages([
                'status' => [
                    'Only approved submissions can be converted into properties.',
                ],
            ]);
        }

        if ($submission->property_id) {
            throw ValidationException::withMessages([
                'property_id' => [
                    'This submission has already been converted.',
                ],
            ]);
        }

        return DB::transaction(function () use ($submission, $userId) {
            $baseSlug = Str::slug($submission->property_title);
            $slug = $baseSlug;
            $counter = 1;

            while (Property::where('slug', $slug)->exists()) {
                $slug = $baseSlug . '-' . $counter++;
            }

            $property = Property::create([
                'user_id' => $userId,
                'category_id' => $submission->category_id,
                'location_id' => $submission->location_id,
                'title' => $submission->property_title,
                'slug' => $slug,
                'property_code' => $this->generatePropertyCode(),
                'description' => $submission->description,
                'listing_type' => $submission->listing_type,
                'price' => $submission->expected_price ?? 0,
                'price_negotiable' => $submission->price_negotiable,
                'area' => $submission->area,
                'area_unit' => $submission->area_unit,
                'bedrooms' => $submission->bedrooms,
                'bathrooms' => $submission->bathrooms,
                'address' => $submission->address,
                'status' => 'draft',
            ]);

            foreach (($submission->images ?? []) as $index => $path) {
                PropertyImage::create([
                    'property_id' => $property->id,
                    'image_path' => $path,
                    'image_type' => $index === 0 ? 'cover' : 'gallery',
                    'is_primary' => $index === 0,
                    'sort_order' => $index,
                ]);
            }

            $submission->update([
                'status' => 'converted',
                'property_id' => $property->id,
                'reviewed_by' => $submission->reviewed_by ?? $userId,
                'converted_at' => now(),
            ]);

            $this->audit(
                'owner_submission.converted',
                $submission,
                'Owner submission converted into property ID ' . $property->id
            );

            return $this->repository->findById($submission->id);
        });
    }

    private function ensurePendingOrUnderReview(
        PropertyOwnerSubmission $submission
    ): void {
        if (!in_array($submission->status, ['pending', 'under_review'], true)) {
            throw ValidationException::withMessages([
                'status' => [
                    'This action is allowed only for pending or under-review submissions.',
                ],
            ]);
        }
    }

    private function generatePropertyCode(): string
    {
        do {
            $code = 'PROP-' . now()->format('ymd') . '-' . Str::upper(Str::random(6));
        } while (Property::where('property_code', $code)->exists());

        return $code;
    }

    private function audit(
        string $action,
        PropertyOwnerSubmission $submission,
        string $description
    ): void {
        $this->activityLogger->log(
            action: $action,
            subject: $submission,
            description: $description,
            properties: [
                'submission_id' => $submission->id,
                'status' => $submission->status,
                'property_id' => $submission->property_id,
            ],
            request: request()
        );
    }
}