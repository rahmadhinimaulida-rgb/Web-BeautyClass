<?php

namespace App\Http\Controllers;

use App\Models\Instructor;
use App\Models\Material;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class InstructorController extends Controller
{
    public function storeMaterial(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'class_id' => ['required', 'integer', 'exists:classes,id'],
            'title' => ['required', 'string', 'max:255'],
            'body' => ['nullable', 'string', 'max:10000'],
            'content_url' => ['nullable', 'url', 'max:2048'],
            'file' => ['nullable', 'file', 'mimes:pdf,doc,docx,ppt,pptx,png,jpg,jpeg', 'max:20480'],
        ]);

        $classIds = Instructor::where('user_id', $request->user()->id)->first()?->classes()->pluck('id') ?? collect();
        abort_unless($classIds->contains((int) $data['class_id']), 403);

        $file = $request->file('file');
        unset($data['file']);
        if ($file) $data['file_path'] = $file->store('materials', 'public');
        Material::create($data);

        return back()->with('success', 'Materi berhasil ditambahkan.');
    }

    public function destroyMaterial(Request $request, Material $material): RedirectResponse
    {
        $classIds = Instructor::where('user_id', $request->user()->id)->first()?->classes()->pluck('id') ?? collect();
        abort_unless($classIds->contains($material->class_id), 403);

        if ($material->file_path) Storage::disk('public')->delete($material->file_path);
        $material->delete();

        return back()->with('success', 'Materi berhasil dihapus.');
    }
}