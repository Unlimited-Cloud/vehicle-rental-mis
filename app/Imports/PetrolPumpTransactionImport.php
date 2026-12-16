<?php

namespace App\Imports;

use App\Models\CrewProfile;
use App\Models\PetrolPump;
use App\Models\PetrolPumpTransaction;
use App\Models\User;
use App\Models\Vehicle;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use PhpOffice\PhpSpreadsheet\Shared\Date;

class PetrolPumpTransactionImport implements ToCollection, WithHeadingRow
{
    public int $imported = 0;
    public int $skipped = 0;
    private bool $monthFirst = false;

    public function collection(Collection $rows)
    {
        $vehicles = Vehicle::all()->groupBy(fn($v) => $this->key($v->vehicle_name));
        $pumps    = PetrolPump::all()->keyBy(fn($p) => $this->key($p->name ?? $p->pump_name));

        // users.name -> crew_profiles.user_id -> crew_profiles.id
        $crew      = CrewProfile::whereNotNull('user_id')->get(['id', 'user_id']);
        $userNames = User::whereIn('id', $crew->pluck('user_id'))->pluck('name', 'id');
        $drivers   = $crew->groupBy(fn($c) => $this->key($userNames->get($c->user_id)));

        // A second part above 12 (12/25/2026) means this file is month/day/year
        $this->monthFirst = $rows->contains(fn($row) => preg_match(
            '#^\d{1,2}[/.-](\d{1,2})[/.-]\d{4}$#',
            trim((string) ($row['transaction_date'] ?? '')),
            $m
        ) && $m[1] > 12);

        $valid = [];
        $errors = [];

        foreach ($rows as $index => $row) {
            if ($row->filter(fn($v) => trim((string) $v) !== '')->isEmpty()) {
                continue;
            }

            $line    = $index + 2; // row 1 is the heading
            $vehicleMatches = $vehicles->get($this->key($row['vehicle_number'] ?? ''), collect());
            $vehicle = $vehicleMatches->count() === 1 ? $vehicleMatches->first() : null;
            $pump    = $pumps->get($this->key($row['pump_name'] ?? ''));
            $driver  = trim((string) ($row['driver_name'] ?? ''));
            $driverMatches = $driver === '' ? collect() : $drivers->get($this->key($driver), collect());

            $qty  = $this->number($row['fuel_quantity'] ?? null);
            $rate = $this->number($row['rate_per_liter'] ?? null);
            $amount = $this->number($row['amount'] ?? null)
                ?? (is_numeric($qty) && is_numeric($rate) ? round($qty * $rate, 2) : null);
            $paid = $this->number($row['paid_amount'] ?? null) ?? 0;

            $data = [
                'petrol_pump_id'   => $pump?->id,
                'vehicle_id'       => $vehicle?->id,
                'driver_id'        => $driverMatches->count() === 1 ? $driverMatches->first()->id : null,
                'transaction_date' => $this->date($row['transaction_date'] ?? null),
                'transaction_type' => $this->word($row['transaction_type'] ?? null),
                'fuel_type'        => $this->word($row['fuel_type'] ?? null),
                'fuel_quantity'    => $qty,
                'rate_per_liter'   => $rate,
                'amount'           => $amount,
                'paid_amount'      => $paid,
                'balance'          => is_numeric($amount) && is_numeric($paid) ? $amount - $paid : null,
                'odometer_reading' => $this->number($row['odometer_reading'] ?? null),
                'payment_method'   => $this->word($row['payment_method'] ?? null),
                'reference_number' => trim((string) ($row['reference_number'] ?? '')) ?: null,
                'remarks'          => trim((string) ($row['remarks'] ?? '')) ?: null,
                'status'           => $this->word($row['status'] ?? null) ?? 'completed',
            ];

            $validator = Validator::make($data, [
                'petrol_pump_id'   => 'required',
                'vehicle_id'       => 'required',
                'transaction_date' => 'required|date|before_or_equal:today',
                'transaction_type' => 'required|in:credit,debit,payment,payable',
                'fuel_type'        => 'required|in:petrol,diesel,cng,other',
                'fuel_quantity'    => 'required|numeric|gt:0',
                'rate_per_liter'   => 'nullable|numeric|gt:0',
                'amount'           => 'required|numeric|min:0',
                'paid_amount'      => 'numeric|min:0',
                'odometer_reading' => 'nullable|numeric|gt:0',
                'payment_method'   => 'nullable|in:cash,bank_transfer,cheque,card,upi',
                'status'           => 'in:pending,completed,cancelled',
            ], [
                'petrol_pump_id.required'   => 'pump name not found',
                'vehicle_id.required'       => 'vehicle number not found',
                'transaction_date.required' => 'invalid date (use DD/MM/YYYY or YYYY-MM-DD, AD)',
            ]);

            $problems = $validator->errors()->all();
            if ($driver !== '' && !$data['driver_id']) {
                $problems[] = $driverMatches->count() > 1
                    ? "more than one crew profile is named $driver"
                    : "no crew profile found for $driver";
            }
            if ($vehicleMatches->count() > 1) {
                $problems[] = 'more than one vehicle has this name';
            }

            if ($problems) {
                $errors[] = "Row $line: " . implode(', ', $problems);
            } else {
                $valid[] = $data;
            }
        }

        // All or nothing, so a corrected file can simply be uploaded again
        if ($errors) {
            throw ValidationException::withMessages(['file' => $errors]);
        }

        DB::transaction(function () use ($valid) {
            foreach ($valid as $data) {
                if ($this->exists($data)) {
                    $this->skipped++;
                    continue;
                }
                PetrolPumpTransaction::create($data);
                $this->imported++;
            }
        });
    }

    private function exists(array $d): bool
    {
        $query = PetrolPumpTransaction::where('petrol_pump_id', $d['petrol_pump_id'])
            ->where('vehicle_id', $d['vehicle_id'])
            ->whereDate('transaction_date', $d['transaction_date'])
            ->where('fuel_quantity', $d['fuel_quantity']);

        foreach (['reference_number', 'odometer_reading'] as $field) {
            $d[$field] === null ? $query->whereNull($field) : $query->where($field, $d[$field]);
        }

        return $query->exists();
    }

    private function date($value): ?string
    {
        // A real Excel date cell arrives as a serial number
        if (is_numeric($value)) {
            return Date::excelToDateTimeObject($value)->format('Y-m-d');
        }

        $text = trim((string) $value);

        if (preg_match('#^(\d{4})[/.-](\d{1,2})[/.-](\d{1,2})$#', $text, $m)) {
            [, $year, $month, $day] = $m;
        } elseif (preg_match('#^(\d{1,2})[/.-](\d{1,2})[/.-](\d{4})$#', $text, $m)) {
            [, $first, $second, $year] = $m;
            [$day, $month] = $this->monthFirst ? [$second, $first] : [$first, $second];
        } else {
            return null;
        }

        return checkdate((int) $month, (int) $day, (int) $year)
            ? Carbon::create((int) $year, (int) $month, (int) $day)->toDateString()
            : null;
    }

    // Returns the original text when it is not a number, so validation reports it
    private function number($value)
    {
        $value = str_replace(',', '', trim((string) $value));

        return $value === '' ? null : (is_numeric($value) ? (float) $value : $value);
    }

    private function word($value): ?string
    {
        return str_replace(' ', '_', strtolower(trim((string) $value))) ?: null;
    }

    private function key($value): string
    {
        return mb_strtoupper(preg_replace('/[^\p{L}\p{M}\p{N}]/u', '', (string) $value));
    }
}
