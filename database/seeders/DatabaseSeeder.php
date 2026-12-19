<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * @return void
     */
    public function run()
    {

        Storage::disk('public')->put('patient.png', config('app.url').'images/patient.png');
        Storage::disk('public')->put('doctor.png', config('app.url').'images/doctor.png');

        $this->call(RoleSeeder::class);
        // No default passwords: set ADMIN_PASSWORD / ACCOUNTANT_PASSWORD,
        // otherwise a random one is generated and printed once.
        $this->createStaff('Administrator', env('ADMIN_EMAIL', 'admin@example.com'), env('ADMIN_PASSWORD'), 1);
        $this->createStaff('Accountant', env('ACCOUNTANT_EMAIL', 'accountant@example.com'), env('ACCOUNTANT_PASSWORD'), 2);

        // User::create([
        //     'name' =>'store employeer',
        //     'email' =>'storeemployeer@test.com',
        //     'password' =>bcrypt('storeemployeer'),
        //     'role' =>'store man',
        //     'created_at' =>now(),
        // ]);
        // User::create([
        //     'name' =>'doctor',
        //     'email' =>'doctor@test.com',
        //     'password' =>bcrypt('doctor'),
        //     'role' =>'doctor',
        //     'created_at' =>now(),
        // ]);
        // User::create([
        //     'name' =>'zaman',
        //     'email' =>'zaman@test.com',
        //     'password' =>bcrypt('zaman'),
        //     'role' =>'PA',
        //     'created_at' =>now(),
        // ]);

        $this->call([
            SettingSeeder::class,
            employeeSeeder::class,
            // patientSeeder::class,
            blockSeeder::class,
            departmentSeeder::class,
            doctorSeeder::class,
            HodSeeder::class,
            roomSeeder::class,
            bedsSeeder::class,
            medicineSeeder::class,
            ]);

        // \App\Models\User::factory(10)->create();
    }

    private function createStaff(string $name, string $email, ?string $password, int $roleId): void
    {
        if (! $password) {
            $password = Str::random(20);
            $this->command->warn("Generated password for {$email}: {$password}");
        }

        User::forceCreate([
            'name' => $name,
            'email' => $email,
            'password' => bcrypt($password),
            'role_id' => $roleId,
        ]);
    }
}
