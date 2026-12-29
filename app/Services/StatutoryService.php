<?php

namespace App\Services;

use App\Models\Staff;

/**
 * Kenyan payroll deductions, monthly. Every rate and band lives in Settings, because they change: check them with your accountant.
 *   NSSF   = rate% of pay up to the upper earnings limit (employee and employer pay the same)
 *   SHIF   = rate% of gross pay, never below the minimum
 *   AHL    = housing levy rate% of gross pay (employee and employer)
 *   PAYE   = tax bands on (gross - NSSF - SHIF - AHL), less personal relief
 *   NITA   = fixed employer levy per employee
 */
class StatutoryService
{
    public function enabledFor(Staff $s): bool
    {
        return (bool) setting('statutory_enabled') && (bool) $s->statutory_enabled;
    }

    public function compute(int $gross): array
    {
        $gross = max(0, $gross);
        $nssf = (int) round(min($gross, (int) setting('nssf_uel_cents')) * (float) setting('nssf_rate') / 100);
        $shif = $gross > 0 ? max((int) setting('shif_min_cents'), (int) round($gross * (float) setting('shif_rate') / 100)) : 0;
        $ahl = (int) round($gross * (float) setting('ahl_rate') / 100);
        $taxable = max(0, $gross - $nssf - $shif - $ahl);
        $tax = $this->bands($taxable);
        $relief = $taxable > 0 ? (int) setting('personal_relief_cents') : 0;
        $paye = max(0, $tax - $relief);

        return [
            'gross_cents' => $gross, 'taxable_cents' => $taxable, 'paye_cents' => $paye, 'nssf_cents' => $nssf, 'shif_cents' => $shif, 'ahl_cents' => $ahl, 'relief_cents' => min($relief, $tax),
            'employer_nssf_cents' => $nssf, 'employer_ahl_cents' => $ahl, 'nita_cents' => $gross > 0 ? (int) setting('nita_cents') : 0,
            'employee_total' => $paye + $nssf + $shif + $ahl,
        ];
    }

    public function forStaff(Staff $s, int $gross): array
    {
        if (! $this->enabledFor($s) || $gross <= 0) {
            return ['gross_cents' => $gross, 'taxable_cents' => $gross, 'paye_cents' => 0, 'nssf_cents' => 0, 'shif_cents' => 0, 'ahl_cents' => 0, 'relief_cents' => 0, 'employer_nssf_cents' => 0, 'employer_ahl_cents' => 0, 'nita_cents' => 0, 'employee_total' => 0, 'applied' => false];
        }

        return $this->compute($gross) + ['applied' => true];
    }

    /** Progressive tax on a monthly amount in cents. */
    public function bands(int $taxable): int
    {
        $left = $taxable;
        $tax = 0.0;
        foreach ((array) setting('paye_bands') as [$width, $pct]) {
            if ($left <= 0) {
                break;
            }
            $slice = $width === null ? $left : min($left, (int) $width);
            $tax += $slice * ((float) $pct) / 100;
            $left -= $slice;
        }

        return (int) round($tax);
    }
}
