<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Participant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EnrollmentTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsStaff(string $role = 'operator'): self
    {
        $staff = User::factory()->create([
            'role' => $role,
            'is_active' => true,
        ]);

        return $this->actingAs($staff);
    }

    public function test_home_page_is_accessible(): void
    {
        Course::create([
            'code' => 'WEB-01',
            'name' => 'Web Dasar',
            'description' => 'Belajar struktur HTML dan CSS dasar.',
            'fee' => 150000,
            'quota' => 20,
            'start_date' => '2026-11-10',
            'status' => 'open',
        ]);

        $response = $this->get('/');
        $response->assertStatus(200);
        $response->assertSee('KursusKu');
        $response->assertSee('Web Dasar');
    }

    public function test_staff_enrollment_page_is_accessible_for_operator_and_admin(): void
    {
        $this->actingAsStaff('operator')->get('/enrollments/create')
            ->assertStatus(200)
            ->assertSee('Pendaftaran Kursus')
            ->assertSee('id="course_id"', false);

        $this->actingAsStaff('admin')->get('/enrollments')
            ->assertStatus(200);
    }

    public function test_availability_endpoint_returns_actual_remaining_quota(): void
    {
        $course = Course::create([
            'code' => 'WEB-01',
            'name' => 'Web Dasar',
            'fee' => 150000,
            'quota' => 12,
            'start_date' => '2026-11-10',
            'status' => 'open',
        ]);

        $participant = Participant::create([
            'name' => 'Peserta Satu',
            'email' => 'satu@example.test',
        ]);

        Enrollment::create([
            'participant_id' => $participant->id,
            'course_id' => $course->id,
            'status' => 'registered',
        ]);

        $response = $this->getJson('/courses/WEB-01/availability');
        $response->assertStatus(200);
        $response->assertJson([
            'course' => 'Web Dasar',
            'code' => 'WEB-01',
            'quota' => 12,
            'registered' => 1,
            'remaining' => 11,
            'is_full' => false,
            'status' => 'open',
        ]);
    }

    public function test_staff_can_submit_valid_enrollment(): void
    {
        $participant = Participant::create([
            'name' => 'Muhammad Husein',
            'email' => 'husein@example.com',
            'phone' => '081234567890',
        ]);

        $course = Course::create([
            'code' => 'WEB001',
            'name' => 'Pemrograman Web Laravel',
            'description' => 'Materi HTML, CSS, dan Laravel',
            'fee' => 350000,
            'quota' => 25,
            'start_date' => '2026-11-15',
            'status' => 'open',
        ]);

        $response = $this->actingAsStaff('operator')->post('/enrollments', [
            'participant_id' => $participant->id,
            'course_id' => $course->id,
        ]);

        $response->assertRedirect('/enrollments');
        $response->assertSessionHas('success', 'Enrollment berhasil disimpan.');

        $this->assertDatabaseHas('enrollments', [
            'participant_id' => $participant->id,
            'course_id' => $course->id,
            'status' => 'registered',
        ]);
    }

    public function test_submit_invalid_participant_fails_validation(): void
    {
        $course = Course::create([
            'code' => 'WEB-01',
            'name' => 'Web Dasar',
            'fee' => 150000,
            'quota' => 20,
            'start_date' => '2026-11-15',
            'status' => 'open',
        ]);

        $response = $this->actingAsStaff('operator')->post('/enrollments', [
            'participant_id' => 99999,
            'course_id' => $course->id,
        ]);

        $response->assertSessionHasErrors('participant_id');
    }

    public function test_submit_duplicate_enrollment_fails_validation(): void
    {
        $participant = Participant::create([
            'name' => 'Alya Rahma',
            'email' => 'alya@example.test',
        ]);

        $course = Course::create([
            'code' => 'WEB-01',
            'name' => 'Web Dasar',
            'fee' => 150000,
            'quota' => 20,
            'start_date' => '2026-11-15',
            'status' => 'open',
        ]);

        Enrollment::create([
            'participant_id' => $participant->id,
            'course_id' => $course->id,
            'status' => 'registered',
        ]);

        $response = $this->actingAsStaff('operator')->post('/enrollments', [
            'participant_id' => $participant->id,
            'course_id' => $course->id,
        ]);

        $response->assertSessionHasErrors('course_id');
    }

    public function test_submit_closed_course_or_full_quota_is_rejected(): void
    {
        $participant1 = Participant::create(['name' => 'P1', 'email' => 'p1@example.test']);
        $participant2 = Participant::create(['name' => 'P2', 'email' => 'p2@example.test']);

        $closedCourse = Course::create([
            'code' => 'CLS-01',
            'name' => 'Kursus Tutup',
            'fee' => 100000,
            'quota' => 10,
            'start_date' => '2026-12-01',
            'status' => 'closed',
        ]);

        $this->actingAsStaff('admin')->post('/enrollments', [
            'participant_id' => $participant1->id,
            'course_id' => $closedCourse->id,
        ])->assertSessionHasErrors('course_id');

        $fullCourse = Course::create([
            'code' => 'FUL-01',
            'name' => 'Kursus Penuh',
            'fee' => 100000,
            'quota' => 1,
            'start_date' => '2026-12-01',
            'status' => 'open',
        ]);

        Enrollment::create([
            'participant_id' => $participant1->id,
            'course_id' => $fullCourse->id,
            'status' => 'registered',
        ]);

        $this->actingAsStaff('admin')->post('/enrollments', [
            'participant_id' => $participant2->id,
            'course_id' => $fullCourse->id,
        ])->assertSessionHasErrors('course_id');
    }
}
