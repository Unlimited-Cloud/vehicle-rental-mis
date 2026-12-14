<?php

namespace App\Services;

use App\Models\PetrolPumpTransaction;
use App\Models\Vehicle;
use App\Models\VehicleMoment;
use Carbon\Carbon;

class MileageReportService
{
    public function generate($startDate, $endDate, $vehicleId = null): array
    {
        $from = Carbon::parse($startDate)->startOfDay();
        $to   = Carbon::parse($endDate)->endOfDay();

        $vehicles = Vehicle::all()->keyBy('id');
        $byPlate  = $vehicles->keyBy(fn($v) => $this->plate($v->registration_number));

        // Trips
        $moments = VehicleMoment::whereRaw(
            'COALESCE(depot_departure_actual_datetime, depot_departure_datetime, start_datetime) BETWEEN ? AND ?',
            [$from, $to]
        )->get();

        $unmatched = 0;
        $trips = collect();

        foreach ($moments as $m) {
            // vehicle_no may hold the vehicle id or the plate number
            $vehicle = $vehicles->get($m->vehicle_no) ?? $byPlate->get($this->plate($m->vehicle_no));

            if (!$vehicle) {
                $unmatched++;
                continue;
            }
            if ($vehicleId && $vehicle->id != $vehicleId) {
                continue;
            }

            $trips->push($this->trip($m, $vehicle));
        }

        // Fuel
        $fuel = PetrolPumpTransaction::whereNotNull('vehicle_id')
            ->where('fuel_quantity', '>', 0)
            ->whereBetween('transaction_date', [$from->toDateString(), $to->toDateString()])
            ->when($vehicleId, fn($q) => $q->where('vehicle_id', $vehicleId))
            ->orderBy('transaction_date')
            ->orderBy('id')
            ->get()
            ->groupBy('vehicle_id');

        $tripsByVehicle = $trips->groupBy('vehicle_id');

        $rows = $tripsByVehicle->keys()->merge($fuel->keys())->unique()
            ->map(function ($id) use ($vehicles, $tripsByVehicle, $fuel) {
                $list  = $tripsByVehicle->get($id, collect())->sortBy('date')->values();
                $fills = $fuel->get($id, collect())->values();
                $km    = $list->sum('total_km');
                $cost  = $fills->sum(fn($f) => (float) $f->amount);

                $untracked = $this->untracked($list);
                $moved     = $km + $untracked;
                $litres    = $fills->sum(fn($f) => (float) $f->fuel_quantity);

                // Prefer the full-tank figure, otherwise estimate from km moved
                $kmpl  = $this->kmPerLitre($fills);
                $basis = $kmpl !== null ? 'From fuel fills' : null;
                if ($kmpl === null && $moved > 0 && $litres > 0) {
                    $kmpl  = $moved / $litres;
                    $basis = 'Estimate';
                }

                return [
                    'vehicle_name' => $vehicles->get($id)->vehicle_name ?? 'Unknown',
                    'plate'        => $vehicles->get($id)->registration_number ?? '',
                    'trips'        => $list->count(),
                    'incomplete'   => $list->whereNotNull('issue')->count(),
                    'total_km'     => $km,
                    'pickup_km'    => $list->sum('pickup_km'),
                    'guest_km'     => $list->sum('guest_km'),
                    'return_km'    => $list->sum('return_km'),
                    'est_return'   => $list->sum('est_return'),
                    'untracked_km' => $untracked,
                    'moved_km'     => $moved,
                    'litres'       => $litres,
                    'fuel_cost'    => $cost,
                    'kmpl'         => $kmpl,
                    'kmpl_basis'   => $basis,
                    'cost_per_km'  => $moved > 0 && $cost > 0 ? $cost / $moved : null,
                ];
            })
            ->sortByDesc('total_km')
            ->values();

        return [
            'rows'      => $rows,
            'trips'     => $trips->sortByDesc('date')->values(),
            'unmatched' => $unmatched,
            'totals'    => [
                'moved_km'   => $rows->sum('moved_km'),
                'avg_kmpl'   => $this->average($rows),
                'total_km'   => $rows->sum('total_km'),
                'guest_km'   => $rows->sum('guest_km'),
                'litres'     => $rows->sum('litres'),
                'incomplete' => $rows->sum('incomplete'),
            ],
        ];
    }

    /** Fleet km/L, using only vehicles that have both distance and fuel. */
    private function average($rows): ?float
    {
        $used   = $rows->filter(fn($r) => $r['kmpl'] !== null);
        $litres = $used->sum(fn($r) => $r['moved_km'] / $r['kmpl']);

        return $litres > 0 ? $used->sum('moved_km') / $litres : null;
    }

    private function trip($m, $vehicle): array
    {
        $depot   = $this->km($m->depot_departure_km);
        $pickup  = $this->km($m->pickup_arrival_km);
        $dropoff = $this->km($m->dropoff_km);
        $endKm   = $this->km($m->end_km);

        $start = $depot ?? $this->km($m->start_km);
        $end   = $endKm ?? $dropoff;

        $sequence = array_values(array_filter([$start, $pickup, $dropoff, $endKm], fn($v) => $v !== null));
        $sorted = $sequence;
        sort($sorted);

        $issue = match (true) {
            $start === null       => 'Missing start km',
            $end === null         => 'Missing end km',
            $sequence !== $sorted => 'Readings out of order',
            default               => null,
        };
        $ok = $issue === null;

        $date = $m->depot_departure_actual_datetime
            ?? $m->depot_departure_datetime
            ?? $m->start_datetime;

        return [
            'vehicle_id'   => $vehicle->id,
            'vehicle_name' => $vehicle->vehicle_name,
            'booking_id'   => $m->booking_id,
            'date'         => Carbon::parse($date)->format('Y-m-d H:i'),
            'format'       => $depot !== null ? 'New' : 'Old',
            'start_km'     => $start,
            'end_km'       => $end,
            'total_km'     => $ok ? $end - $start : null,
            'pickup_km'    => $ok && $depot !== null && $pickup !== null ? $pickup - $depot : null,
            'guest_km'     => $ok && $pickup !== null && $dropoff !== null ? $dropoff - $pickup : null,
            'return_km'    => $ok && $endKm !== null && $dropoff !== null ? $endKm - $dropoff : null,
            'est_return'   => $ok && $endKm === null ? $this->km($m->estimated_return_to_depot_km) : null,
            'issue'        => $issue,
        ];
    }

    /** Km driven between one trip's end and the next trip's start. */
    private function untracked($trips): float
    {
        $gap = 0;
        $previousEnd = null;

        foreach ($trips as $t) {
            if ($previousEnd !== null && $t['issue'] === null && $t['start_km'] > $previousEnd) {
                $gap += $t['start_km'] - $previousEnd;
            }
            $previousEnd = $t['issue'] === null ? $t['end_km'] : null;
        }

        return $gap;
    }

    /** Full-tank method: litres after the first reading cover the distance to the last one. */
    private function kmPerLitre($fills): ?float
    {
        $read = $fills->filter(fn($f) => $this->km($f->odometer_reading) !== null);

        if ($read->count() < 2) {
            return null;
        }

        $first = $read->keys()->first();
        $last  = $read->keys()->last();
        $km     = (float) $fills[$last]->odometer_reading - (float) $fills[$first]->odometer_reading;
        $litres = $fills->slice($first + 1, $last - $first)->sum(fn($f) => (float) $f->fuel_quantity);

        return $km > 0 && $litres > 0 ? $km / $litres : null;
    }

    private function km($value): ?float
    {
        return is_numeric($value) && $value > 0 ? (float) $value : null;
    }

    private function plate($value): string
    {
        return mb_strtoupper(preg_replace('/[^\p{L}\p{M}\p{N}]/u', '', (string) $value));
    }
}
