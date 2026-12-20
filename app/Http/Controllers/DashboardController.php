<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\CourseClass;
use App\Models\Instructor;
use App\Models\Material;
use App\Models\Registration;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        if ($user->role === 'admin') {
            return view('dashboard', [
                'role' => 'admin',
                'stats' => [
                    'classes' => CourseClass::count(),
                    'students' => User::where('role', 'student')->count(),
                    'instructors' => Instructor::count(),
                    'registrations' => Registration::count(),
                ],
                'recentRegistrations' => Registration::with(['user', 'courseClass'])->latest()->take(6)->get(),
            ]);
        }

        if ($user->role === 'instructor') {
            $instructor = Instructor::with(['classes.category', 'classes.registrations.user'])->where('user_id', $user->id)->first();
            $classes = $instructor?->classes ?? collect();

            return view('dashboard', [
                'role' => 'instructor',
                'classes' => $classes,
                'materialCount' => Material::whereIn('class_id', $classes->pluck('id'))->count(),
                'studentCount' => Registration::whereIn('class_id', $classes->pluck('id'))->count(),
            ]);
        }

        $registrations = $user->registrations()
            ->with(['courseClass.category', 'courseClass.instructor.user', 'courseClass.schedules', 'courseClass.materials'])
            ->latest()->get();

        return view('dashboard', [
            'role' => 'student',
            'registrations' => $registrations,
            'schedules' => Schedule::whereIn(
                'class_id',
                $registrations->where('status', 'confirmed')->pluck('class_id'),
            )
                ->with('courseClass')->orderBy('starts_at')->get(),
            'availableClasses' => CourseClass::with('category')->latest()->take(3)->get(),
        ]);
    }
}