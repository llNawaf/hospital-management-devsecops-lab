<?php

namespace Tests\Feature;

use App\Models\patient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\BuildsHospitalData;
use Tests\TestCase;

/** A component action is its own request; it must be authorised like the page was. */
class LivewireAuthorizationTest extends TestCase
{
    use BuildsHospitalData, RefreshDatabase;

    private function snapshotFromAdminPage(): string
    {
        $html = $this->actingAs($this->userWithRole('admin'))->get('/admin/patients')->assertOk()->getContent();
        preg_match('/wire:snapshot="([^"]+)"/', $html, $match);

        return html_entity_decode($match[1], ENT_QUOTES);
    }

    private function callDelete(string $snapshot, int $id)
    {
        return $this->withHeader('X-Livewire', 'true')->postJson(Livewire::getUpdateUri(), [
            'components' => [['snapshot' => $snapshot, 'updates' => (object) [], 'calls' => [['path' => '', 'method' => 'delete', 'params' => [$id]]]]],
        ]);
    }

    public function test_an_admin_snapshot_cannot_be_used_by_other_staff_or_guests(): void
    {
        $patient = $this->patient();
        $snapshot = $this->snapshotFromAdminPage();

        $this->actingAs($this->userWithRole('accountant'));
        $this->callDelete($snapshot, $patient->id)->assertForbidden();

        $this->app['auth']->logout();
        $this->callDelete($snapshot, $patient->id)->assertUnauthorized();

        $this->assertSame(1, patient::count());
    }

    public function test_the_same_request_works_for_the_admin(): void
    {
        $patient = $this->patient();

        $this->callDelete($this->snapshotFromAdminPage(), $patient->id)->assertOk();

        $this->assertSame(0, patient::count());
    }
}
