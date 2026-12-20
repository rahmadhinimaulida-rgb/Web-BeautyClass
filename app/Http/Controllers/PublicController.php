<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\CourseClass;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PublicController extends Controller
{
    public function home(): View
    {
        return view('home', [
            'categories' => Category::withCount('classes')->orderBy('name')->get(),
            'classes' => CourseClass::with(['category', 'instructor.user', 'schedules'])
                ->latest()->take(3)->get(),
        ]);
    }

    public function classes(Request $request): View
    {
        $query = CourseClass::with(['category', 'instructor.user', 'schedules'])->latest();

        if ($request->filled('category')) {
            $query->whereHas('category', fn ($category) => $category->where('slug', $request->string('category')));
        }

        if ($request->filled('q')) {
            $term = $request->string('q');
            $query->where(fn ($builder) => $builder->where('title', 'like', "%{$term}%")
                ->orWhere('description', 'like', "%{$term}%"));
        }

        return view('classes.index', [
            'classes' => $query->paginate(9)->withQueryString(),
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function show(CourseClass $courseClass): View
    {
        $courseClass->load(['category', 'instructor.user', 'schedules', 'materials']);
        $registration = Auth::check()
            ? $courseClass->registrations()->where('user_id', Auth::id())->first()
            : null;
        $registered = $registration && (
            $registration->status === 'confirmed'
            || ($registration->status === 'pending' && $courseClass->price > 0)
        );
        $pendingPayment = $courseClass->price > 0
            && $registration?->status === 'pending';

        return view('classes.show', compact('courseClass', 'registered', 'pendingPayment'));
    }

    public function register(Request $request, CourseClass $courseClass): RedirectResponse
    {
        abort_unless($request->user()->role === 'student', 403);

        $registration = $courseClass->registrations()
            ->where('user_id', $request->user()->id)
            ->first();

        if ($registration?->status === 'confirmed') {
            return redirect()->route('dashboard');
        }

        if ($registration?->status === 'pending' && $courseClass->price > 0) {
            return redirect()->route('payments.show', $courseClass);
        }

        $status = $courseClass->price > 0 ? 'pending' : 'confirmed';
        $courseClass->registrations()->updateOrCreate(
            ['user_id' => $request->user()->id],
            ['status' => $status, 'payment_proof_path' => null],
        );

        if ($status === 'pending') {
            return redirect()->route('payments.show', $courseClass)
                ->with('success', 'Pendaftaran dibuat. Silakan transfer dan unggah bukti pembayaran.');
        }

        return redirect()->route('classes.show', $courseClass)->with('success', 'Kamu berhasil terdaftar di kelas ini.');
    }
}