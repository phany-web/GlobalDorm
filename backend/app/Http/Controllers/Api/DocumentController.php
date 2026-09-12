<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Document;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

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

        $path = $request->file('file')->store('documents', 'public');

        $document = Document::create([
            'title' => $request->title,
            'file_path' => $path,
            'file_type' => $request->file('file')->getClientOriginalExtension(),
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

    public function download(Document $document)
    {
        $path = storage_path('app/public/' . $document->file_path);

        if (!file_exists($path)) {
            return response()->json(['message' => 'File not found'], 404);
        }

        return response()->download($path, $document->title . '.' . $document->file_type);
    }

    public function update(Request $request, Document $document)
    {
        $request->validate([
            'title' => 'sometimes|string|max:255',
            'category' => 'sometimes|in:agreement,receipt,statement,rules,important',
            'description' => 'nullable|string',
        ]);

        $document->update($request->all());
        return response()->json($document);
    }

    public function destroy(Document $document)
    {
        Storage::disk('public')->delete($document->file_path);
        $document->delete();
        return response()->json(['message' => 'Document deleted']);
    }
}