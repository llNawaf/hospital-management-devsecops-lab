<?php

namespace Tests\Feature;

use App\Http\Livewire\Admins;
use App\Http\Livewire\Appointmentform;
use App\Http\Livewire\Contactus;
use App\Http\Livewire\Subscribe;
use App\Models;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Concerns\BuildsHospitalData;
use Tests\TestCase;

class FormsTest extends TestCase
{
    use BuildsHospitalData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->actingAs($this->userWithRole('admin'));
    }

    public function test_visitor_can_send_a_message_and_subscribe(): void
    {
        Livewire::test(Contactus::class)->set('name', 'A')->set('email', 'a@example.com')->set('phone', '1')
            ->set('subject', 'S')->set('message', 'M')->call('add_to_contact')->assertHasNoErrors();
        Livewire::test(Subscribe::class)->set('email', 'a@example.com')->call('add_subscriber')->assertHasNoErrors();

        $this->assertSame(1, Models\contact::count());
        $this->assertSame(1, Models\subscriber::count());
    }

    public function test_visitor_can_request_an_appointment(): void
    {
        $doctor = $this->doctor();

        Livewire::test(Appointmentform::class)->assertSee('Doctor Example')
            ->set('name', 'A')->set('email', 'a@example.com')->set('phone', '0500000000')->set('doctor', $doctor->id)
            ->set('stime', '2030-01-01 10:00')->set('address', 'Street')->set('message', 'Hello')
            ->call('store_requested_appointment')->assertHasNoErrors();

        $this->assertSame($doctor->id, (int) Models\requestedAppointment::sole()->doctor_id);
    }

    public function test_appointment_create_edit_delete(): void
    {
        $page = Livewire::test(Admins\Appiontment::class)
            ->set('patient', $this->patient()->id)->set('doctor', $this->doctor()->id)
            ->set('start_timeee', '2030-01-01 10:00')->set('description', 'Check-up')
            ->call('add_appointment')->assertHasNoErrors()->assertSee('Patient Example');
        $id = Models\appointment::sole()->id;

        $page->call('edit', $id)->set('description', 'Follow-up')->call('add_appointment')->assertHasNoErrors();
        $this->assertSame('Follow-up', Models\appointment::sole()->description);

        $page->call('delete', $id);
        $this->assertSame(0, Models\appointment::count());
    }

    public function test_nurses_page_lists_nursing_staff_only(): void
    {
        $this->employee('nurse', 'Nurse Example');
        $this->employee('cleaner', 'Somebody Else');

        Livewire::test(Admins\Nurses::class)->assertSee('Nurse Example')->assertDontSee('Somebody Else');
    }

    public function test_birth_report_create_edit_delete(): void
    {
        $page = Livewire::test(Admins\Birthreport::class)
            ->set('patient', $this->patient()->id)->set('doctor', $this->doctor()->id)
            ->set('gender', 'female')->set('details', 'Healthy')
            ->call('add_birthreport')->assertHasNoErrors();
        $id = Models\birthreport::sole()->id;

        $page->call('edit', $id)->set('details', 'Updated')->call('add_birthreport')->assertHasNoErrors();
        $this->assertSame('Updated', Models\birthreport::sole()->description);

        $page->call('delete', $id);
        $this->assertSame(0, Models\birthreport::count());
    }

    public function test_operation_report_create_edit_delete(): void
    {
        $page = Livewire::test(Admins\Operationreport::class)->call('show_create_form')
            ->set('patient', $this->patient()->id)->set('doctor', $this->doctor()->id)
            ->set('details', 'Routine')->set('status', 'completed')
            ->call('add_operationreport')->assertHasNoErrors();
        $report = Models\operationreport::sole();
        $this->assertSame('completed', $report->status);

        $page->call('edit', $report->id)->set('status', 'pending')->call('add_operationreport')->assertHasNoErrors();
        $this->assertSame('pending', Models\operationreport::sole()->status);

        $page->call('delete', $report->id);
        $this->assertSame(0, Models\operationreport::count());
    }

    public function test_patient_create_edit_delete(): void
    {
        $page = Livewire::test(Admins\Patients::class)->call('show_create_form')
            ->set('name', 'Patient Example')->set('email', 'p@example.com')->set('phone', '500000000')
            ->set('address', 'Street')->set('gender', 'female')->set('age', '30')
            ->set('photo', UploadedFile::fake()->image('p.jpg'))
            ->call('add_patient')->assertHasNoErrors();
        $id = Models\patient::sole()->id;

        $page->call('show_edit_form', $id)->set('gender', 'female')->set('name', 'Patient Renamed')
            ->call('add_patient')->assertHasNoErrors();
        $this->assertSame('Patient Renamed', Models\patient::sole()->name);

        $page->call('delete', $id);
        $this->assertSame(0, Models\patient::count());
    }

    public function test_records_without_a_photo_can_be_deleted(): void
    {
        $patient = $this->patient();
        $employee = $this->employee();

        Livewire::test(Admins\Patients::class)->call('delete', $patient->id);
        Livewire::test(Admins\Employees::class)->call('delete', $employee->id);

        $this->assertSame(0, Models\patient::count() + Models\employee::count());
    }

    public function test_patient_photo_must_be_an_image(): void
    {
        Livewire::test(Admins\Patients::class)->call('show_create_form')
            ->set('name', 'Patient Example')->set('email', 'p@example.com')->set('phone', '500000000')
            ->set('address', 'Street')->set('gender', 'female')->set('age', '30')
            ->set('photo', UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf'))
            ->call('add_patient')->assertHasErrors('photo');
    }

    public function test_employee_create_and_delete_and_svg_is_refused(): void
    {
        $fill = fn () => Livewire::test(Admins\Employees::class)->call('show_create_form')
            ->set('name', 'E')->set('email', 'e@example.com')->set('phone', '1')->set('salary', '1')
            ->set('address', 'A')->set('qualification', 'Q')->set('position', 'doctor')->set('status', 'active');

        $fill()->set('image', UploadedFile::fake()->create('x.svg', 1, 'image/svg+xml'))
            ->call('add_employee')->assertHasErrors('image');

        $page = $fill()->set('image', UploadedFile::fake()->image('e.jpg'))->call('add_employee')->assertHasNoErrors();
        $this->assertSame(1, Models\doctor::count());

        $page->call('delete', Models\employee::sole()->id);
        $this->assertSame(0, Models\employee::count());
    }

    public function test_block_hod_department_room_bed_chain(): void
    {
        Livewire::test(Admins\Blocks::class)->call('show_create_form')->set('blockname', 'B')->set('blockcode', 'B1')
            ->call('add_item')->assertHasNoErrors();
        Livewire::test(Admins\Hods::class)->call('show_create_form')->set('doctor', $this->doctor()->id)
            ->call('add_hod')->assertHasNoErrors();
        Livewire::test(Admins\Departments::class)->call('show_create_form')->set('name', 'D')->set('descriptions', 'x')
            ->set('head', Models\hod::sole()->id)->set('block', Models\block::sole()->id)
            ->set('photo', UploadedFile::fake()->image('d.jpg'))->call('add_department')->assertHasNoErrors();
        $rooms = Livewire::test(Admins\Rooms::class)->call('show_create_form')
            ->set('department', Models\department::sole()->id)->set('type', 'ward')->set('status', 'available')
            ->call('add_room')->assertHasNoErrors();
        $beds = Livewire::test(Admins\Beds::class)->call('show_create_form')->set('room_id', Models\rooms::sole()->id)
            ->set('patient_id', $this->patient()->id)->set('alloted_time', '2030-01-01 10:00')
            ->call('add_bed')->assertHasNoErrors();

        $this->assertSame(1, Models\beds::count());
        $beds->call('delete', Models\beds::sole()->id);
        $rooms->call('delete', Models\rooms::sole()->id);
        $this->assertSame(0, Models\rooms::count());
    }

    public function test_medicine_create_edit_delete(): void
    {
        $page = Livewire::test(Admins\Medicinestore::class)->set('price', 5)->set('quantity', 2)->set('code', 'M1')
            ->call('add_medicine')->assertHasNoErrors();
        $id = Models\medicine::sole()->id;
        $page->call('edit', $id)->set('quantity', 9)->call('add_medicine')->assertHasNoErrors();
        $this->assertSame(9, (int) Models\medicine::sole()->quantity);
        $page->call('delete', $id);
        $this->assertSame(0, Models\medicine::count());
    }

    public function test_requested_appointment_can_become_a_patient_and_be_deleted(): void
    {
        $request = Models\requestedAppointment::create(['name' => 'R', 'email' => 'r@example.com', 'phone' => '1', 'address' => 'A', 'doctor_id' => $this->doctor()->id, 'message' => 'm']);
        $page = Livewire::test(Admins\RequestedAppointments::class)->call('add_patient', $request->id);
        $this->assertSame(1, Models\patient::count());
        $page->call('delete', $request->id);
        $this->assertSame(0, Models\requestedAppointment::count());
    }

    public function test_settings_are_saved(): void
    {
        Models\settings::create(['key' => 'site_name', 'value' => 'Old']);
        Livewire::test(Admins\Settings::class)->set('settings.site_name', 'New')->call('updateSettings')->assertHasNoErrors();
        $this->assertSame('New', Models\settings::where('key', 'site_name')->value('value'));
    }
}
