<?php

namespace App\Http\Controllers;

use App\Models\Instructor;
use App\Models\Material;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Illuminate\View\View;

class MaterialController extends Controller
{
    public function show(Request $request, Material $material): View
    {
        $this->authorizeMaterial($request, $material);

        return view('materials.show', compact('material'));
    }

    public function download(Request $request, Material $material): StreamedResponse
    {
        $this->authorizeMaterial($request, $material);
        abort_unless($material->file_path && Storage::disk('public')->exists($material->file_path), 404);

        return Storage::disk('public')->download($material->file_path);
    }

    private function authorizeMaterial(Request $request, Material $material): void
    {
        $material->loadMissing('courseClass');
        $user = $request->user();
        $isInstructor = $user->role === 'instructor'
            && Instructor::where('user_id', $user->id)->whereHas('classes', fn ($query) => $query->whereKey($material->class_id))->exists();
        $isEnrolled = $user->role === 'student'
            && $user->registrations()->where('class_id', $material->class_id)->where('status', 'confirmed')->exists();
        abort_unless($user->role === 'admin' || $isInstructor || $isEnrolled, 403);
    }
}