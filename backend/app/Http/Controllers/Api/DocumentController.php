<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Document;
use Illuminate\Http\Request;
use App\Services\MediaStorage;

class DocumentController extends Controller
{
    public function index(Request $request)
    {
        $query = Document::with(['student.user', 'uploader']);

        if ($request->user()->role === 'student') {
            $student = $request->user()->student;
            $query->where(function ($q) use ($student) {
                $q->whereNull('student_id')
                    ->orWhere('student_id', $student->id);
            });
        }

        $documents = $query->orderBy('created_at', 'desc')->get();
        return response()->json($documents);
    }

    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'file' => 'required|file|max:10240',
            'category' => 'nullable|in:agreement,receipt,statement,rules,important',
            'student_id' => 'nullable|exists:students,id',
            'description' => 'nullable|string',
        ]);

        // A photo document is stored as WebP, so the recorded type has to be
        // the one the file ended up with - it is what the download is named.
        $stored = MediaStorage::store($request->file('file'), 'documents');

        $document = Document::create([
            'title' => $request->title,
            'file_path' => $stored->url,
            'file_type' => $stored->extension,
            'category' => $request->category ?? 'important',
            'student_id' => $request->student_id,
            'uploaded_by' => $request->user()->id,
            'description' => $request->description,
        ]);

        $document->load(['student.user', 'uploader']);
        return response()->json($document, 201);
    }

    public function show(Document $document)
    {
        $document->load(['student.user', 'uploader']);
        return response()->json($document);
    }

    public function download(Request $request, Document $document)
    {
        if ($request->user()->role === 'student' && $document->student_id && $document->student_id !== $request->user()->student?->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        // A Cloudinary-hosted file is simply redirected to, so the browser
        // fetches it straight from the CDN. Local files are streamed as before.
        if (MediaStorage::isCloudinary($document->file_path)) {
            return redirect()->away(MediaStorage::url($document->file_path));
        }

        $relative = MediaStorage::localPath($document->file_path);
        $path = $relative ? storage_path('app/public/'.$relative) : null;

        if (! $path || ! file_exists($path)) {
            return response()->json(['message' => 'File not found'], 404);
        }

        return response()->download($path, $document->title . '.' . $document->file_type);
    }

    public function update(Request $request, Document $document)
    {
        $user = $request->user();
        if ($user->role === 'student' && $document->uploaded_by !== $user->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $request->validate([
            'title' => 'sometimes|string|max:255',
            'category' => 'sometimes|in:agreement,receipt,statement,rules,important',
            'description' => 'nullable|string',
        ]);

        $document->update($request->all());
        return response()->json($document);
    }

    public function destroy(Request $request, Document $document)
    {
        $user = $request->user();
        if ($user->role === 'student' && $document->uploaded_by !== $user->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        MediaStorage::forget($document->file_path);
        $document->delete();
        return response()->json(['message' => 'Document deleted']);
    }
}