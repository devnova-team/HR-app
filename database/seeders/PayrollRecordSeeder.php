<?php

namespace Database\Seeders;

use App\Models\Employee;
use App\Models\PayrollRecord;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * يعتمد على: الموظفين + levels (للراتب حسب الـ rank).
 * بيانات تجريبية للـ 6 شهور الماضية (بدون الشهر الحالي).
 * الحسابات هنا للـ seed فقط. الـ API نفسه بيقرأ القيم المخزنة بدون أي حساب.
 *
 * total_salary = basic + overtime_pay + bonus + reimbursement - tax
 */
class PayrollRecordSeeder extends Seeder
{
    private const MONTHS = 6;
    private const PAY_PERIOD_MINUTES = 160 * 60;
    private const CURRENCY = 'USD';

    public function run(): void
    {
        Employee::query()->with('level')->where('is_active', true)->get()
            ->each(function (Employee $employee) {
                $rank = $employee->level?->rank ?? 1;
                $basic = 1000 + ($rank * 500);

                for ($i = 1; $i <= self::MONTHS; $i++) {
                    $start = Carbon::now()->subMonths($i)->startOfMonth();
                    $end = $start->copy()->endOfMonth();

                    // أرقام ثابتة (deterministic) عشان إعادة التشغيل تدي نفس النتيجة
                    $overtimeMinutes = (($i % 3) * 120);
                    $hourly = $basic / 160;
                    $overtimePay = round(($overtimeMinutes / 60) * $hourly * 1.5, 2);
                    $bonus = $i === 1 ? 100.00 : 0.00;
                    $tax = round($basic * 0.10, 2);

                    PayrollRecord::firstOrCreate(
                        ['employee_id' => $employee->id, 'period_start' => $start->toDateString()],
                        [
                            'period_end' => $end->toDateString(),
                            'total_hours_minutes' => self::PAY_PERIOD_MINUTES + $overtimeMinutes,
                            'overtime_hours_minutes' => $overtimeMinutes,
                            'pay_period_hours_minutes' => self::PAY_PERIOD_MINUTES,
                            'basic_salary' => $basic,
                            'tax' => $tax,
                            'reimbursement' => 0,
                            'bonus' => $bonus,
                            'overtime_pay' => $overtimePay,
                            'total_salary' => round($basic + $overtimePay + $bonus - $tax, 2),
                            'currency' => self::CURRENCY,
                            'paid_on' => $end->copy()->addDays(2)->setTime(10, 0),
                        ]
                    );
                }
            });
    }
}