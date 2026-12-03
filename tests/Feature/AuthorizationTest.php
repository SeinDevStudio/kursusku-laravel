<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Participant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_from_private_and_staff_routes(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/profile')->assertRedirect('/login');
        $this->get('/profile/password')->assertRedirect('/login');
        $this->get('/admin')->assertRedirect('/login');
        $this->get('/admin/users')->assertRedirect('/login');
        $this->get('/courses/create')->assertRedirect('/login');
        $this->post('/courses', [])->assertRedirect('/login');
        $this->get('/participants')->assertRedirect('/login');
        $this->get('/participants/create')->assertRedirect('/login');
        $this->get('/enrollments')->assertRedirect('/login');
        $this->get('/enrollments/create')->assertRedirect('/login');
    }

    public function test_public_routes_remain_accessible_for_guests(): void
    {
        $course = Course::create([
            'code' => 'PUB-01',
            'name' => 'Kursus Publik',
            'fee' => 100000,
            'quota' => 20,
            'start_date' => '2026-12-01',
            'status' => 'open',
        ]);

        $this->get('/')->assertStatus(200);
        $this->get('/courses')->assertStatus(200)->assertDontSee('Tambah Kursus');
        $this->get('/courses/' . $course->id)->assertStatus(200)->assertDontSee('Hapus');
        $this->get('/pendaftaran')->assertStatus(200);
    }

    public function test_regular_user_cannot_access_admin_or_staff_operational_routes(): void
    {
        $user = User::factory()->create(['role' => 'user', 'is_active' => true]);
        $course = Course::create([
            'code' => 'CRS-01',
            'name' => 'Kursus 1',
            'fee' => 100000,
            'quota' => 20,
            'start_date' => '2026-12-01',
            'status' => 'open',
        ]);
        $participant = Participant::create([
            'name' => 'Peserta 1',
            'email' => 'peserta1@kursusku.test',
        ]);

        $this->actingAs($user);

        $this->get('/dashboard')->assertStatus(200);
        $this->get('/admin')->assertStatus(403);
        $this->get('/admin/users')->assertStatus(403);
        $this->get('/courses/create')->assertStatus(403);
        $this->post('/courses', [])->assertStatus(403);
        $this->get('/courses/' . $course->id . '/edit')->assertStatus(403);
        $this->delete('/courses/' . $course->id)->assertStatus(403);
        $this->get('/participants')->assertStatus(403);
        $this->get('/participants/' . $participant->id)->assertStatus(403);
        $this->delete('/participants/' . $participant->id)->assertStatus(403);
        $this->get('/enrollments')->assertStatus(403);
        $this->get('/enrollments/create')->assertStatus(403);
    }

    public function test_operator_can_access_operational_routes_but_cannot_delete_or_manage_users(): void
    {
        $operator = User::factory()->create(['role' => 'operator', 'is_active' => true]);
        $course = Course::create([
            'code' => 'OPR-01',
            'name' => 'Kursus Operator',
            'fee' => 100000,
            'quota' => 20,
            'start_date' => '2026-12-01',
            'status' => 'open',
        ]);
        $participant = Participant::create([
            'name' => 'Peserta Operator',
            'email' => 'peserta.op@kursusku.test',
        ]);

        $this->actingAs($operator);

        $this->get('/dashboard')->assertStatus(200)->assertSee('OPERATOR');
        $this->get('/courses/create')->assertStatus(200);
        $this->get('/courses/' . $course->id . '/edit')->assertStatus(200);
        $this->get('/participants')->assertStatus(200)->assertDontSee('Hapus');
        $this->get('/participants/create')->assertStatus(200);
        $this->get('/participants/' . $participant->id . '/edit')->assertStatus(200);
        $this->get('/enrollments')->assertStatus(200);
        $this->get('/enrollments/create')->assertStatus(200);

        $this->delete('/courses/' . $course->id)->assertStatus(403);
        $this->delete('/participants/' . $participant->id)->assertStatus(403);
        $this->get('/admin')->assertStatus(403);
        $this->get('/admin/users')->assertStatus(403);
    }

    public function test_user_cannot_escalate_role_via_profile_update(): void
    {
        $user = User::factory()->create([
            'name' => 'Regular User',
            'email' => 'regular@kursusku.test',
            'role' => 'user',
            'is_active' => true,
        ]);

        $this->actingAs($user)->put('/profile', [
            'name' => 'Updated User',
            'email' => 'regular@kursusku.test',
            'role' => 'admin',
            'is_active' => 0,
        ]);

        $fresh = $user->fresh();
        $this->assertSame('user', $fresh->role);
        $this->assertTrue($fresh->is_active);
    }

    public function test_deactivated_user_is_logged_out_by_active_middleware(): void
    {
        $user = User::factory()->create(['role' => 'operator', 'is_active' => false]);

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertRedirect('/login');
        $this->assertGuest();
    }
}
