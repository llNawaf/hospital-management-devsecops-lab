<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/admin/dashboard')->assertRedirect('/login');
    }

    public function test_non_admin_staff_cannot_open_admin_pages(): void
    {
        $accountant = $this->userWithRole('accountant');

        foreach (['/admin/dashboard', '/admin/patients', '/admin/patientBills'] as $url) {
            $this->actingAs($accountant)->get($url)->assertForbidden();
        }
    }

    public function test_admin_can_open_the_dashboard(): void
    {
        $this->actingAs($this->userWithRole('admin'))->get('/admin/dashboard')->assertOk();
    }

    public function test_public_registration_is_disabled(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register', [])->assertNotFound();
    }

    private function userWithRole(string $role): User
    {
        return User::forceCreate([
            'name' => $role,
            'email' => "{$role}@example.com",
            'password' => bcrypt(Str::random(20)),
            'role_id' => Role::forceCreate(['name' => $role])->id,
        ]);
    }
}
