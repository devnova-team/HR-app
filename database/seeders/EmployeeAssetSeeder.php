<?php

namespace Database\Seeders;

use App\Models\Asset;
use App\Models\Employee;
use App\Models\EmployeeAsset;
use Illuminate\Database\Seeder;


class EmployeeAssetSeeder extends Seeder
{
    public function run(): void
    {
        $assets = Asset::query()->get()->keyBy('name');

        $laptops = [$assets['Laptop Macbook Air M1 2020'] ?? null, $assets['Laptop ThinkPad T14'] ?? null];
        $mouse = $assets['Logitech MX Master 3 Mouse'] ?? null;
        $monitor = $assets['Dell 24" Monitor'] ?? null;

        if (! $laptops[0] || ! $laptops[1] || ! $mouse || ! $monitor) {
            $this->command?->warn('Assets not found. Run AssetSeeder first.');
            return;
        }

        Employee::query()->where('is_active', true)->orderBy('employee_id')->get()
            ->each(function (Employee $employee, int $index) use ($laptops, $mouse, $monitor) {
                $this->assign($employee, $laptops[$index % 2], '2024-02-01 09:00:00');

                if ($index % 2 === 0) {
                    $this->assign($employee, $mouse, '2024-06-01 09:00:00');
                }

                if ($index % 3 === 0) {
                    $this->assign($employee, $monitor, '2023-01-01 09:00:00', '2024-01-31 17:00:00');
                }
            });
    }

    private function assign(Employee $employee, Asset $asset, string $assignedAt, ?string $returnedAt = null): void
    {
        EmployeeAsset::firstOrCreate(
            ['employee_id' => $employee->id, 'asset_id' => $asset->id],
            ['assigned_at' => $assignedAt, 'returned_at' => $returnedAt]
        );
    }
}
