<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\BuildsHospitalData;
use Tests\TestCase;

class AdminPagesTest extends TestCase
{
    use BuildsHospitalData, RefreshDatabase;

    public static function adminPages(): array
    {
        return array_map(fn ($path) => [$path], [
            'dashboard' => '/admin/dashboard', 'settings' => '/admin/settings', 'nurses' => '/admin/nurses',
            'operations' => '/admin/operationsreport', 'patients' => '/admin/patients', 'births' => '/admin/birthsreport',
            'bills' => '/admin/patientBills', 'rooms' => '/admin/rooms', 'beds' => '/admin/beds',
            'medicine' => '/admin/medicinesStore', 'departments' => '/admin/departments', 'employees' => '/admin/employees',
            'appointments' => '/admin/appointment', 'blocks' => '/admin/blocks', 'hods' => '/admin/admin/hods',
            'requested' => '/admin/admin/requestedappointments', 'subscribers' => '/admin/subscribers', 'contacts' => '/admin/contactedus',
        ]);
    }

    #[DataProvider('adminPages')]
    public function test_admin_can_open_page(string $path): void
    {
        $this->room();
        $this->patient();
        $this->employee('nurse', 'Nurse Example');

        $this->actingAs($this->userWithRole('admin'))->get($path)->assertOk();
    }

    #[DataProvider('adminPages')]
    public function test_other_staff_are_refused(string $path): void
    {
        $this->actingAs($this->userWithRole('accountant'))->get($path)->assertForbidden();
    }

    public function test_admin_layout_loads_one_copy_of_livewire(): void
    {
        $this->actingAs($this->userWithRole('admin'))->get('/admin/dashboard')
            ->assertDontSee('livewire-turbolinks.js')->assertDontSee('alpine.js');
    }

    public function test_public_pages_render(): void
    {
        $this->doctor();
        foreach (['/', '/about', '/contact', '/docters', '/services', '/login'] as $path) {
            $this->get($path)->assertOk();
        }
    }
}
