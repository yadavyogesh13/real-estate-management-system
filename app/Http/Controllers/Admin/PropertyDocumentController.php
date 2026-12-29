<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Property;
use App\Models\PropertyDocument;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class PropertyDocumentController extends Controller
{
    /**
     * List property documents.
     */
    public function index(Property $property)
    {
        $documents = PropertyDocument::where('property_id', $property->id)
            ->with('uploader:id,name')
            ->latest()
            ->get()
            ->map(function ($document) {
                return [
                    'id' => $document->id,
                    'document_name' => $document->document_name,
                    'document_type' => $document->document_type,
                    'visibility' => $document->visibility,
                    'uploaded_by' => $document->uploader?->name,
                    'created_at' => $document->created_at?->format('d M Y, h:i A'),
                    'download_url' => route(
                        'admin.properties.documents.download',
                        [
                            'property' => $document->property_id,
                            'document' => $document->id,
                        ]
                    ),
                ];
            });

        return response()->json([
            'success' => true,
            'data' => $documents,
        ]);
    }

    /**
     * Upload property documents.
     */
    public function store(Request $request, Property $property)
    {
        $validated = $request->validate([
            'documents' => ['required', 'array', 'min:1', 'max:10'],
            'documents.*' => [
                'required',
                'file',
                'mimes:pdf,doc,docx',
                'max:10240',
            ],
            'document_type' => ['required', 'string', 'max:100'],
        ]);

        $uploadedPaths = [];

        try {
            $documents = DB::transaction(function () use (
                $validated,
                $property,
                $request,
                &$uploadedPaths
            ) {
                $createdDocuments = [];

                foreach ($validated['documents'] as $file) {
                    $filename = pathinfo(
                        $file->getClientOriginalName(),
                        PATHINFO_FILENAME
                    );

                    $safeFilename = Str::limit(
                        preg_replace('/[^A-Za-z0-9_-]/', '_', $filename),
                        100,
                        ''
                    );

                    $path = $file->store(
                        "property-documents/{$property->id}",
                        'local'
                    );

                    if (!$path) {
                        throw new \RuntimeException(
                            'Unable to store document.'
                        );
                    }

                    $uploadedPaths[] = $path;

                    $createdDocuments[] = PropertyDocument::create([
                        'property_id' => $property->id,
                        'uploaded_by' => $request->user()->id,
                        'document_name' => $safeFilename ?: 'Property Document',
                        'document_type' => $validated['document_type'],
                        'file_path' => $path,
                        'visibility' => 'private',
                    ]);
                }

                return $createdDocuments;
            });

            return response()->json([
                'success' => true,
                'message' => 'Property documents uploaded successfully.',
                'data' => $documents,
            ], 201);

        } catch (Throwable $exception) {
            foreach ($uploadedPaths as $path) {
                Storage::disk('local')->delete($path);
            }

            report($exception);

            return response()->json([
                'success' => false,
                'message' => 'Unable to upload property documents.',
            ], 500);
        }
    }

    /**
     * Download a property document.
     */
    public function download(
        Property $property,
        PropertyDocument $document
    ) {
        if ($document->property_id !== $property->id) {
            return response()->json([
                'success' => false,
                'message' => 'Document does not belong to this property.',
            ], 404);
        }

        if (!Storage::disk('local')->exists($document->file_path)) {
            return response()->json([
                'success' => false,
                'message' => 'Document file not found.',
            ], 404);
        }

        $extension = pathinfo($document->file_path, PATHINFO_EXTENSION);

        $downloadName = $document->document_name . '.' . $extension;

        return Storage::disk('local')->download(
            $document->file_path,
            $downloadName
        );
    }

    /**
     * Delete a property document.
     */
    public function destroy(
        Property $property,
        PropertyDocument $document
    ) {
        if ($document->property_id !== $property->id) {
            return response()->json([
                'success' => false,
                'message' => 'Document does not belong to this property.',
            ], 404);
        }

        $path = $document->file_path;

        DB::transaction(function () use ($document) {
            $document->delete();
        });

        Storage::disk('local')->delete($path);

        return response()->json([
            'success' => true,
            'message' => 'Property document deleted successfully.',
        ]);
    }
}
