<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Participant;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class EnrollmentController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', Enrollment::class);

        $enrollments = Enrollment::with(['participant', 'course'])
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('enrollments.index', compact('enrollments'));
    }

    public function create(): View
    {
        Gate::authorize('create', Enrollment::class);

        $participants = Participant::orderBy('name')->get();
        $courses = Course::where('status', 'open')
            ->withCount(['enrollments as registered_count' => fn ($query) => $query->where('status', 'registered')])
            ->orderBy('name')
            ->get();

        return view('enrollments.create', compact('participants', 'courses'));
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Enrollment::class);

        $validated = $request->validate([
            'participant_id' => ['required', 'exists:participants,id'],
            'course_id' => [
                'required',
                'exists:courses,id',
                Rule::unique('enrollments')->where(function ($query) use ($request) {
                    return $query->where('participant_id', $request->participant_id);
                }),
            ],
        ], [
            'participant_id.required' => 'Silakan pilih participant.',
            'participant_id.exists' => 'Participant yang dipilih tidak valid.',
            'course_id.required' => 'Silakan pilih course.',
            'course_id.exists' => 'Course yang dipilih tidak valid.',
            'course_id.unique' => 'Participant ini sudah terdaftar pada course tersebut.',
        ]);

        try {
            DB::transaction(function () use ($validated): void {
                $course = Course::whereKey($validated['course_id'])->lockForUpdate()->first();

                if (!$course || $course->status !== 'open') {
                    throw ValidationException::withMessages([
                        'course_id' => 'Course yang dipilih tidak dalam status dibuka (open).',
                    ]);
                }

                $registeredCount = Enrollment::where('course_id', $course->id)
                    ->where('status', 'registered')
                    ->count();

                if ($registeredCount >= $course->quota) {
                    throw ValidationException::withMessages([
                        'course_id' => 'Kuota course yang dipilih sudah penuh.',
                    ]);
                }

                $alreadyEnrolled = Enrollment::where('participant_id', $validated['participant_id'])
                    ->where('course_id', $course->id)
                    ->exists();

                if ($alreadyEnrolled) {
                    throw ValidationException::withMessages([
                        'course_id' => 'Participant ini sudah terdaftar pada course tersebut.',
                    ]);
                }

                Enrollment::create([
                    'participant_id' => $validated['participant_id'],
                    'course_id' => $course->id,
                    'status' => 'registered',
                ]);
            });
        } catch (QueryException $e) {
            if ((string) $e->getCode() === '23000') {
                throw ValidationException::withMessages([
                    'course_id' => 'Participant ini sudah terdaftar pada course tersebut.',
                ]);
            }
            throw $e;
        }

        return redirect()->route('enrollments.index')
            ->with('success', 'Enrollment berhasil disimpan.');
    }
}
