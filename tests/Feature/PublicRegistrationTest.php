<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Participant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicRegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_view_public_registration_with_only_open_available_courses(): void
    {
        Course::create([
            'code' => 'OPEN-1',
            'name' => 'Kursus Tersedia',
            'fee' => 100000,
            'quota' => 10,
            'start_date' => '2026-12-10',
            'status' => 'open',
        ]);

        Course::create([
            'code' => 'CLOSED-1',
            'name' => 'Kursus Ditutup',
            'fee' => 100000,
            'quota' => 10,
            'start_date' => '2026-12-10',
            'status' => 'closed',
        ]);

        $response = $this->get('/pendaftaran');

        $response->assertStatus(200);
        $response->assertSee('Kursus Tersedia');
        $response->assertDontSee('Kursus Ditutup');
    }

    public function test_guest_can_register_new_participant_with_photo(): void
    {
        Storage::fake('local');

        $course = Course::create([
            'code' => 'REG-01',
            'name' => 'Laravel Dasar',
            'fee' => 150000,
            'quota' => 5,
            'start_date' => '2026-12-15',
            'status' => 'open',
        ]);

        $photo = UploadedFile::fake()->image('visitor.png', 300, 300);

        $response = $this->post('/pendaftaran', [
            'course_id' => $course->id,
            'name' => 'Siti Aminah',
            'email' => 'Siti@Example.Com',
            'phone' => '081234567890',
            'photo' => $photo,
        ]);

        $response->assertRedirect('/pendaftaran');
        $response->assertSessionHas('success');

        $participant = Participant::where('email', 'siti@example.com')->firstOrFail();
        $this->assertSame('Siti Aminah', $participant->name);
        $this->assertNotNull($participant->photo);
        Storage::disk('local')->assertExists($participant->photo);

        $this->assertDatabaseHas('enrollments', [
            'participant_id' => $participant->id,
            'course_id' => $course->id,
            'status' => 'registered',
        ]);
    }

    public function test_existing_participant_email_is_reused_without_overwriting_and_prevents_duplicate_enrollment(): void
    {
        $existing = Participant::create([
            'name' => 'Nama Asli',
            'email' => 'lama@example.test',
            'phone' => '081111111111',
        ]);

        $courseA = Course::create([
            'code' => 'CRS-A',
            'name' => 'Kursus A',
            'fee' => 100000,
            'quota' => 5,
            'start_date' => '2026-12-15',
            'status' => 'open',
        ]);

        $courseB = Course::create([
            'code' => 'CRS-B',
            'name' => 'Kursus B',
            'fee' => 100000,
            'quota' => 5,
            'start_date' => '2026-12-20',
            'status' => 'open',
        ]);

        Enrollment::create([
            'participant_id' => $existing->id,
            'course_id' => $courseA->id,
            'status' => 'registered',
        ]);

        // Daftar ke kursus yang sama -> ditolak
        $duplicate = $this->post('/pendaftaran', [
            'course_id' => $courseA->id,
            'name' => 'Percobaan Ganti Nama',
            'email' => 'LAMA@example.test',
        ]);
        $duplicate->assertSessionHasErrors('course_id');

        // Daftar ke kursus berbeda -> berhasil tanpa membuat participant baru & tanpa menimpa nama asli
        $secondCourse = $this->post('/pendaftaran', [
            'course_id' => $courseB->id,
            'name' => 'Nama Baru Yang Tidak Boleh Menimpa',
            'email' => 'lama@example.test',
            'phone' => '089999999999',
        ]);
        $secondCourse->assertRedirect('/pendaftaran');
        $secondCourse->assertSessionHas('success');

        $this->assertSame(1, Participant::where('email', 'lama@example.test')->count());
        $this->assertSame('Nama Asli', $existing->fresh()->name);
        $this->assertSame('081111111111', $existing->fresh()->phone);
        $this->assertDatabaseHas('enrollments', [
            'participant_id' => $existing->id,
            'course_id' => $courseB->id,
        ]);
    }

    public function test_public_registration_rejects_full_quota_closed_course_and_invalid_photo(): void
    {
        Storage::fake('local');

        $p1 = Participant::create(['name' => 'P1', 'email' => 'p1@example.test']);
        $fullCourse = Course::create([
            'code' => 'FULL-1',
            'name' => 'Kursus Penuh',
            'fee' => 100000,
            'quota' => 1,
            'start_date' => '2026-12-15',
            'status' => 'open',
        ]);
        Enrollment::create([
            'participant_id' => $p1->id,
            'course_id' => $fullCourse->id,
            'status' => 'registered',
        ]);

        $this->post('/pendaftaran', [
            'course_id' => $fullCourse->id,
            'name' => 'P2',
            'email' => 'p2@example.test',
        ])->assertSessionHasErrors('course_id');

        $closedCourse = Course::create([
            'code' => 'CLS-1',
            'name' => 'Kursus Tutup',
            'fee' => 100000,
            'quota' => 10,
            'start_date' => '2026-12-15',
            'status' => 'closed',
        ]);

        $badFile = UploadedFile::fake()->create('test.pdf', 100, 'application/pdf');
        $this->post('/pendaftaran', [
            'course_id' => $closedCourse->id,
            'name' => 'P3',
            'email' => 'p3@example.test',
            'photo' => $badFile,
        ])->assertSessionHasErrors('photo');
    }
}
