<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreParticipantRequest;
use App\Http\Requests\UpdateParticipantRequest;
use App\Models\Course;
use App\Models\Participant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class ParticipantController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Participant::class);

        $q = trim((string) $request->query('q', ''));
        $courseId = $request->query('course_id');

        $participants = Participant::query()
            ->withCount('enrollments')
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($subQuery) use ($q) {
                    $subQuery->where('name', 'like', "%{$q}%")
                        ->orWhere('email', 'like', "%{$q}%")
                        ->orWhere('phone', 'like', "%{$q}%");
                });
            })
            ->when(!empty($courseId) && ctype_digit((string) $courseId), function ($query) use ($courseId) {
                $query->whereHas('enrollments', fn ($q) => $q->where('course_id', (int) $courseId));
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $courses = Course::orderBy('name')->get(['id', 'code', 'name']);

        return view('participants.index', compact('participants', 'courses', 'q', 'courseId'));
    }

    public function create(): View
    {
        Gate::authorize('create', Participant::class);

        return view('participants.create');
    }

    public function store(StoreParticipantRequest $request): RedirectResponse
    {
        Gate::authorize('create', Participant::class);

        $data = $request->safe()->only(['name', 'email', 'phone']);
        $uploadedPath = null;

        if ($request->hasFile('photo')) {
            $uploadedPath = $request->file('photo')->store('participants', 'local');
            $data['photo'] = $uploadedPath;
        }

        try {
            DB::transaction(function () use ($data): void {
                Participant::create($data);
            });
        } catch (Throwable $e) {
            if ($uploadedPath && Storage::disk('local')->exists($uploadedPath)) {
                Storage::disk('local')->delete($uploadedPath);
            }
            throw $e;
        }

        return redirect()
            ->route('participants.index')
            ->with('success', 'Data participant berhasil ditambahkan.');
    }

    public function show(Participant $participant): View
    {
        Gate::authorize('view', $participant);

        $participant->load(['enrollments.course']);

        return view('participants.show', compact('participant'));
    }

    public function edit(Participant $participant): View
    {
        Gate::authorize('update', $participant);

        return view('participants.edit', compact('participant'));
    }

    public function update(UpdateParticipantRequest $request, Participant $participant): RedirectResponse
    {
        Gate::authorize('update', $participant);

        $data = $request->safe()->only(['name', 'email', 'phone']);
        $oldPhoto = $participant->photo;
        $newPhoto = null;

        if ($request->hasFile('photo')) {
            $newPhoto = $request->file('photo')->store('participants', 'local');
            $data['photo'] = $newPhoto;
        }

        try {
            DB::transaction(function () use ($participant, $data): void {
                $participant->update($data);
            });
        } catch (Throwable $e) {
            if ($newPhoto && Storage::disk('local')->exists($newPhoto)) {
                Storage::disk('local')->delete($newPhoto);
            }
            throw $e;
        }

        if ($newPhoto && $oldPhoto && Storage::disk('local')->exists($oldPhoto)) {
            Storage::disk('local')->delete($oldPhoto);
        }

        return redirect()
            ->route('participants.show', $participant)
            ->with('success', 'Data participant berhasil diperbarui.');
    }

    public function destroy(Participant $participant): RedirectResponse
    {
        Gate::authorize('delete', $participant);

        $photoPath = $participant->photo;

        DB::transaction(function () use ($participant): void {
            $participant->delete();
        });

        if ($photoPath && Storage::disk('local')->exists($photoPath)) {
            Storage::disk('local')->delete($photoPath);
        }

        return redirect()
            ->route('participants.index')
            ->with('success', 'Data participant berhasil dihapus.');
    }

    public function photo(Participant $participant): BinaryFileResponse
    {
        Gate::authorize('view', $participant);

        if (!$participant->photo || !Storage::disk('local')->exists($participant->photo)) {
            abort(404);
        }

        return response()->file(Storage::disk('local')->path($participant->photo));
    }
}
