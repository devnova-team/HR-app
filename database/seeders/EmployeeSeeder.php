<?php

namespace Database\Seeders;

use App\Models\City;
use App\Models\Employee;
use App\Models\JobTitle;
use App\Models\Level;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class EmployeeSeeder extends Seeder
{
    /**
     * How many demo employees to create (employee1@example.com ...).
     */
    private const COUNT = 30;

    /**
     * Create demo employees so the frontend has data to work with.
     *
     * Needs LevelSeeder, DepartmentSeeder and RolesAndPermissionsSeeder to have
     * run first. Safe to run more than once: an employee whose email already
     * exists is skipped. Never runs in production.
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->warn('EmployeeSeeder skipped: demo data is never seeded in production.');

            return;
        }

        $password = config('employees.seed_password');

        if (empty($password)) {
            throw new RuntimeException('Set EMPLOYEE_SEED_PASSWORD in .env before running EmployeeSeeder.');
        }

        $levels = Level::query()->get();
        $jobTitles = JobTitle::query()->get();
        $cities = City::query()->with('governorate')->get();

        if ($levels->isEmpty() || $jobTitles->isEmpty()) {
            throw new RuntimeException('No levels or job titles found. Run LevelSeeder and DepartmentSeeder first.');
        }

        $prefix = config('employees.employee_id.prefix');
        $padding = config('employees.employee_id.padding');

        // Continue after the highest existing number (the HR account is EMP-0001).
        $next = (int) Employee::query()
            ->max(DB::raw('CAST(SUBSTRING(employee_id, '.(strlen($prefix) + 1).') AS UNSIGNED)')) + 1;

        $hashedPassword = Hash::make($password);
        $faker = fake();

        for ($i = 1; $i <= self::COUNT; $i++) {
            $email = "employee{$i}@example.com";

            if (Employee::query()->where('email', $email)->exists()) {
                continue;
            }

            // The department comes from the job title, so they always match.
            $jobTitle = $jobTitles->random();
            $city = $cities->isNotEmpty() ? $cities->random() : null;

            $employee = Employee::query()->create([
                'employee_id' => $prefix.str_pad((string) $next, $padding, '0', STR_PAD_LEFT),
                'first_name' => $faker->firstName(),
                'last_name' => $faker->lastName(),
                'email' => $email,
                'phone_number' => $faker->numerify('09########'),
                'password' => $hashedPassword,
                'date_of_birth' => $faker->dateTimeBetween('-45 years', '-22 years')->format('Y-m-d'),
                'full_address' => $faker->streetAddress(),
                'level_id' => $levels->random()->id,
                'department_id' => $jobTitle->department_id,
                'job_title_id' => $jobTitle->id,
                'country_id' => $city?->governorate->country_id,
                'governorate_id' => $city?->governorate_id,
                'city_id' => $city?->id,
                'is_verified' => true,
                'is_first_login' => $i % 5 === 0,
                'is_active' => $i % 10 !== 0,
            ]);

            $employee->syncRoles(['employee']);
            $next++;
        }
    }
}
