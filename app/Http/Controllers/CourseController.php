<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCourseRequest;
use App\Http\Requests\UpdateCourseRequest;
use App\Models\Course;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CourseController extends Controller
{
    public function availability(string $course): JsonResponse
    {
        $trimmed = trim($course);

        $courseData = Course::query()
            ->when(ctype_digit($trimmed), fn ($query) => $query->where('id', (int) $trimmed))
            ->when(!ctype_digit($trimmed), fn ($query) => $query->where('code', strtoupper($trimmed)))
            ->first();

        if (!$courseData) {
            return response()->json([
                'message' => 'Kursus tidak ditemukan.',
                'status' => 'error',
            ], 404);
        }

        $registered = $courseData->registeredCount();
        $remaining = $courseData->remainingQuota();
        $isFull = $courseData->status === 'open' && $remaining <= 0;

        return response()->json([
            'course' => $courseData->name,
            'code' => $courseData->code,
            'quota' => $courseData->quota,
            'registered' => $registered,
            'remaining' => $courseData->status === 'open' ? $remaining : 0,
            'is_full' => $isFull,
            'status' => $courseData->status,
        ]);
    }

    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', '');

        $courses = Course::query()
            ->withCount(['enrollments as registered_count' => fn ($query) => $query->where('status', 'registered')])
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($subQuery) use ($q) {
                    $subQuery->where('code', 'like', "%{$q}%")
                        ->orWhere('name', 'like', "%{$q}%");
                });
            })
            ->when(in_array($status, ['open', 'closed', 'draft'], true), function ($query) use ($status) {
                $query->where('status', $status);
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('courses.index', compact('courses', 'q', 'status'));
    }

    public function create()
    {
        Gate::authorize('create', Course::class);

        return view('courses.create');
    }

    public function store(StoreCourseRequest $request)
    {
        Gate::authorize('create', Course::class);

        Course::create($request->validated());

        return redirect()
            ->route('courses.index')
            ->with('success', 'Kursus berhasil ditambahkan.');
    }

    public function show(Course $course)
    {
        $course->loadCount(['enrollments as registered_count' => fn ($query) => $query->where('status', 'registered')]);

        return view('courses.show', compact('course'));
    }

    public function edit(Course $course)
    {
        Gate::authorize('update', $course);

        return view('courses.edit', compact('course'));
    }

    public function update(UpdateCourseRequest $request, Course $course)
    {
        Gate::authorize('update', $course);

        $course->update($request->validated());

        return redirect()
            ->route('courses.index')
            ->with('success', 'Kursus berhasil diperbarui.');
    }

    public function destroy(Course $course)
    {
        Gate::authorize('delete', $course);

        $course->delete();

        return redirect()
            ->route('courses.index')
            ->with('success', 'Kursus berhasil dihapus.');
    }
}
