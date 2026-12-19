<?php

namespace App\Http\Livewire\Admins;

use App\Models\appointment;
use App\Models\patient;
use App\Models\doctor;
use Livewire\Component;

class Appiontment extends Component
{
    public $patient;
    public $doctor;
    public $start_timeee;
    public $endtime;
    public $description;
    public $edit_appointment_id;
    public $button_text = "Add New Appointment";

    public function add_appointment()
    {
        $this->validate([
            'patient' => 'required|exists:patients,id',
            'doctor' => 'required|exists:doctors,id',
            'start_timeee' => 'required|date',
            'endtime' => 'nullable|date|after_or_equal:start_timeee',
            'description' => 'required|string|max:255',
        ]);

        $appointment = $this->edit_appointment_id
            ? appointment::findOrFail($this->edit_appointment_id)
            : new appointment();
        $appointment->patient_id = $this->patient;
        $appointment->doctor_id = $this->doctor;
        $appointment->intime = $this->start_timeee;
        $appointment->outtime = $this->endtime ?: null;
        $appointment->description = $this->description;
        $appointment->save();

        session()->flash('message', $this->edit_appointment_id ? 'Appointment Updated Successfully.' : 'Appointment Created successfully.');
        $this->reset();
    }

    public function edit($id)
    {
        $appointment = appointment::findOrFail($id);
        $this->edit_appointment_id = $id;
        $this->patient = $appointment->patient_id;
        $this->doctor = $appointment->doctor_id;
        $this->start_timeee = $appointment->intime;
        $this->endtime = $appointment->outtime;
        $this->description = $appointment->description;
        $this->button_text = "Update Appointment";
    }

    public function delete($id)
    {
        appointment::findOrFail($id)->delete();
        session()->flash('message', 'Appointment Deleted Successfully.');
    }

    public function render()
    {
        return view('livewire.admins.appiontment', [
            'patients' => patient::all(),
            'doctors' => doctor::with('employ')->get(),
            'appointments' => appointment::with(['patient', 'doctor.employ'])->latest()->get(),
        ])->layout('admins.layouts.app');
    }
}
