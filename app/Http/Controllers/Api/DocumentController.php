<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Document;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentController extends Controller
{
    public function publicIndex(Request $request): JsonResponse
    {
        $query = Document::query()->where('visibility', 'public');
        $this->applyFilters($query, $request);

        return response()->json(['documents' => $query->latest('document_date')->paginate(20)]);
    }

    public function adminIndex(Request $request): JsonResponse
    {
        $query = Document::query()->with('uploader:id,name,email');
        $this->applyFilters($query, $request);

        return response()->json(['documents' => $query->latest('document_date')->paginate(25)]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:190'],
            'description' => ['nullable', 'string', 'max:220'],
            'category' => ['required', 'string', 'max:80'],
            'document_date' => ['required', 'date'],
            'visibility' => ['required', 'in:public,private'],
            'file' => ['required', 'file', 'mimes:pdf', 'max:20480'],
        ]);

        $file = $request->file('file');
        $path = $file->store('documents', config('filesystems.default'));

        $document = Document::create([
            ...$data,
            'path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType() ?: 'application/pdf',
            'size' => $file->getSize(),
            'uploaded_by' => $request->user()->id,
        ]);

        return response()->json(['document' => $document], 201);
    }

    public function show(Request $request, Document $document): StreamedResponse
    {
        if ($document->visibility !== 'public') {
            abort_unless($request->user()?->role === 'admin', 404);
        }

        abort_unless(Storage::exists($document->path), 404, 'El archivo no está disponible.');

        return Storage::download($document->path, $document->original_name, [
            'Content-Type' => $document->mime_type,
        ]);
    }

    public function update(Request $request, Document $document): JsonResponse
    {
        $data = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:190'],
            'description' => ['nullable', 'string', 'max:220'],
            'category' => ['sometimes', 'required', 'string', 'max:80'],
            'document_date' => ['sometimes', 'required', 'date'],
            'visibility' => ['sometimes', 'required', 'in:public,private'],
        ]);

        $document->update($data);

        return response()->json(['document' => $document->fresh()]);
    }

    public function destroy(Document $document): JsonResponse
    {
        Storage::delete($document->path);
        $document->delete();

        return response()->json(status: 204);
    }

    private function applyFilters($query, Request $request): void
    {
        $query
            ->when($request->string('search')->toString(), fn ($q, $search) => $q->where(
                fn ($nested) => $nested->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
            ))
            ->when($request->string('category')->toString(), fn ($q, $category) => $q->where('category', $category))
            ->when($request->integer('year'), fn ($q, $year) => $q->whereYear('document_date', $year))
            ->when($request->integer('month'), fn ($q, $month) => $q->whereMonth('document_date', $month));
    }
}
