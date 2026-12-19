<?php

namespace App\Http\Livewire\Admins;

use App\Models\birthreport as ModelsBirthreport;
use App\Models\doctor;
use App\Models\patient;
use Livewire\Component;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\ImageManagerStatic;
use Illuminate\Support\Str;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class Birthreport extends Component
{

    use WithFileUploads;
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    public $patient;
    public $details;
    public $doctor;
    public $gender;
    public $edit_birth_report_id;
    public $button_text = "Add New Birth Report";

    public function add_birthreport()
    {
        $this->validate([
            'patient' => 'required|exists:patients,id',
            'doctor' => 'required|exists:doctors,id',
            'gender' => 'required|in:female,male',
            'details' => 'required|string|max:255',
        ]);

        $report = $this->edit_birth_report_id
            ? ModelsBirthreport::findOrFail($this->edit_birth_report_id)
            : new ModelsBirthreport();
        $report->patient_id = $this->patient;
        $report->doctor_id = $this->doctor;
        $report->gender = $this->gender;
        $report->description = $this->details;
        $report->save();

        session()->flash('message', $this->edit_birth_report_id ? 'Birth Report Updated Successfully.' : 'Birth Report Created successfully.');
        $this->reset();
    }

    public function edit($id)
    {
        $report = ModelsBirthreport::findOrFail($id);
        $this->edit_birth_report_id = $id;
        $this->patient = $report->patient_id;
        $this->doctor = $report->doctor_id;
        $this->gender = $report->gender;
        $this->details = $report->description;
        $this->button_text = "Update Birth Report";
    }

    public function delete($id)
    {
        ModelsBirthreport::findOrFail($id)->delete();
        session()->flash('message', 'Birthreport Deleted Successfully.');
    }

    public function render()
    {
        return view('livewire.admins.birthreport', [
            'BirthReports' => ModelsBirthreport::with(['patient', 'doctor.employ'])->latest()->paginate(10),
            'doctors' => doctor::with('employ')->get(),
            'patients' => patient::all(),
        ])->layout('admins.layouts.app');
    }
}
