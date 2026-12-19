<?php

namespace Tests\Concerns;

use App\Models\Role;
use App\Models\User;
use App\Models\block;
use App\Models\department;
use App\Models\doctor;
use App\Models\employee;
use App\Models\hod;
use App\Models\patient;
use App\Models\rooms;
use Illuminate\Support\Str;

/** Synthetic records only. */
trait BuildsHospitalData
{
    protected function userWithRole(string $role): User
    {
        return User::forceCreate([
            'name' => $role,
            'email' => Str::random(8) . '@example.com',
            'password' => bcrypt(Str::random(20)),
            'role_id' => Role::firstOrCreate(['name' => $role])->id,
        ]);
    }

    protected function employee(string $position = 'other', string $name = 'Test Person'): employee
    {
        return employee::create([
            'name' => $name,
            'email' => Str::random(8) . '@example.com',
            'phone' => (string) random_int(1000000, 9999999),
            'salary' => '1000',
            'address' => 'Test street',
            'qualification' => 'Test',
            'position' => $position,
            'status' => 'active',
        ]);
    }

    protected function doctor(): doctor
    {
        return doctor::create(['employee_id' => $this->employee('doctor', 'Doctor Example')->id]);
    }

    protected function patient(): patient
    {
        return patient::create(['name' => 'Patient Example', 'email' => 'patient@example.com', 'phone' => '0500000000']);
    }

    protected function room(): rooms
    {
        $block = block::create(['blockname' => 'A', 'blockcode' => 'A1']);
        $hod = hod::create(['doctor_id' => $this->doctor()->id]);
        $department = department::create(['name' => 'General', 'description' => 'Test', 'block_id' => $block->id, 'hod_id' => $hod->id, 'photo_path' => 'none.jpg']);

        return rooms::create(['department_id' => $department->id, 'type' => 'ward', 'status' => 'available']);
    }
}
