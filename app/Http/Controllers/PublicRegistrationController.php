<?php

namespace App\Http\Controllers;

use App\Http\Requests\PublicRegistrationRequest;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Participant;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class PublicRegistrationController extends Controller
{
    public function create(Request $request): View
    {
        $courses = Course::where('status', 'open')
            ->withCount(['enrollments as registered_count' => fn ($query) => $query->where('status', 'registered')])
            ->orderBy('name')
            ->get()
            ->filter(fn (Course $course) => $course->remainingQuota() > 0)
            ->values();

        $selectedCourseId = $request->query('course_id');

        return view('registration.create', compact('courses', 'selectedCourseId'));
    }

    public function store(PublicRegistrationRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $uploadedPath = null;
        $registeredCourse = null;

        try {
            DB::transaction(function () use ($request, $validated, &$uploadedPath, &$registeredCourse): void {
                $course = Course::whereKey($validated['course_id'])->lockForUpdate()->first();

                if (!$course || $course->status !== 'open') {
                    throw ValidationException::withMessages([
                        'course_id' => 'Kursus yang dipilih tidak tersedia untuk pendaftaran.',
                    ]);
                }

                $registeredCount = Enrollment::where('course_id', $course->id)
                    ->where('status', 'registered')
                    ->count();

                if ($registeredCount >= $course->quota) {
                    throw ValidationException::withMessages([
                        'course_id' => 'Maaf, kuota kursus yang dipilih sudah penuh.',
                    ]);
                }

                $participant = Participant::whereRaw('LOWER(email) = ?', [$validated['email']])->first();

                if (!$participant) {
                    if ($request->hasFile('photo')) {
                        $uploadedPath = $request->file('photo')->store('participants', 'local');
                    }

                    $participant = Participant::create([
                        'name' => $validated['name'],
                        'email' => $validated['email'],
                        'phone' => $validated['phone'] ?? null,
                        'photo' => $uploadedPath,
                    ]);
                }

                $alreadyEnrolled = Enrollment::where('participant_id', $participant->id)
                    ->where('course_id', $course->id)
                    ->exists();

                if ($alreadyEnrolled) {
                    throw ValidationException::withMessages([
                        'course_id' => 'Email ini sudah terdaftar pada kursus yang dipilih.',
                    ]);
                }

                Enrollment::create([
                    'participant_id' => $participant->id,
                    'course_id' => $course->id,
                    'status' => 'registered',
                ]);

                $registeredCourse = $course;
            });
        } catch (QueryException $e) {
            if ($uploadedPath && Storage::disk('local')->exists($uploadedPath)) {
                Storage::disk('local')->delete($uploadedPath);
            }
            if ((string) $e->getCode() === '23000') {
                throw ValidationException::withMessages([
                    'course_id' => 'Email ini sudah terdaftar pada kursus yang dipilih.',
                ]);
            }
            throw $e;
        } catch (Throwable $e) {
            if ($uploadedPath && Storage::disk('local')->exists($uploadedPath)) {
                Storage::disk('local')->delete($uploadedPath);
            }
            throw $e;
        }

        $courseLabel = $registeredCourse ? "{$registeredCourse->name} ({$registeredCourse->code})" : 'kursus pilihan Anda';

        return redirect()
            ->route('registration')
            ->with('success', "Pendaftaran Anda pada {$courseLabel} berhasil diterima.");
    }
}
