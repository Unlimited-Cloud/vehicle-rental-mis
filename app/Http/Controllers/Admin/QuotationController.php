<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CrewProfile;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\Quotation;
use App\Models\Vehicle;
use App\Models\VehicleBooking;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class QuotationController extends Controller
{
    const VAT_RATE = 0.13;

    public function index(Request $request)
    {
        Gate::authorize('index_vehicle_bookings');

        // base query: everything except the status filter, so the report numbers stay complete
        $all = Quotation::with(['customer', 'vehicle'])
            ->when($request->filled('from'), fn($q) => $q->whereDate('created_at', '>=', $request->from))
            ->when($request->filled('to'), fn($q) => $q->whereDate('created_at', '<=', $request->to))
            ->when($request->filled('customer_id'), fn($q) => $q->where('customer_id', $request->customer_id))
            ->latest('id')
            ->get();

        // the list below the report can be narrowed by status
        $quotations = $request->filled('status')
            ? $all->where('status', $request->status)->values()
            : $all;

        // ----- report numbers -----
        $statuses = ['draft', 'sent', 'rejected', 'converted'];
        $byStatus = [];
        foreach ($statuses as $s) {
            $rows = $all->where('status', $s);
            $byStatus[$s] = ['count' => $rows->count(), 'value' => (float) $rows->sum('total_amount')];
        }

        $total     = $all->count();
        $converted = $byStatus['converted']['count'];
        $rejected  = $byStatus['rejected']['count'];
        $decided   = $converted + $rejected;

        $avgDaysToConvert = $all->where('status', 'converted')
            ->filter(fn($q) => $q->converted_at)
            ->avg(fn($q) => abs($q->created_at->diffInHours($q->converted_at)) / 24);

        $stats = [
            'total'            => $total,
            'total_value'      => (float) $all->sum('total_amount'),
            'by_status'        => $byStatus,
            'open'             => $byStatus['draft']['count'] + $byStatus['sent']['count'],
            'open_value'       => $byStatus['draft']['value'] + $byStatus['sent']['value'],
            'conversion_rate'  => $total ? round($converted / $total * 100, 1) : 0,
            'decided_rate'     => $decided ? round($converted / $decided * 100, 1) : 0,
            'avg_days_convert' => $avgDaysToConvert !== null ? round($avgDaysToConvert, 1) : null,
        ];

        // month by month (by created date)
        $monthly = $all->groupBy(fn($q) => $q->created_at->format('Y-m'))
            ->map(function ($rows) {
                return [
                    'total'     => $rows->count(),
                    'draft'     => $rows->where('status', 'draft')->count(),
                    'sent'      => $rows->where('status', 'sent')->count(),
                    'rejected'  => $rows->where('status', 'rejected')->count(),
                    'converted' => $rows->where('status', 'converted')->count(),
                    'value'     => (float) $rows->sum('total_amount'),
                    'won_value' => (float) $rows->where('status', 'converted')->sum('total_amount'),
                ];
            })
            ->sortKeysDesc();

        $customers = Customer::orderBy('name')->get(['id', 'name']);

        return view('layouts.admin.quotations.index', compact('quotations', 'stats', 'monthly', 'customers'));
    }

    public function create()
    {
        Gate::authorize('create_vehicle_bookings');

        return view('layouts.admin.quotations.form', $this->formData());
    }

    public function store(Request $request)
    {
        Gate::authorize('create_vehicle_bookings');

        $data = $this->validated($request);
        $data['created_by'] = Auth::id();
        $data['status'] = $data['status'] ?? 'draft';

        $quotation = Quotation::create($data);
        $quotation->update(['quotation_no' => sprintf('QT-%04d', $quotation->id)]);

        return redirect()->route('admin.quotations.index')
            ->with('success_message', "Quotation {$quotation->quotation_no} created.");
    }

    public function edit(Quotation $quotation)
    {
        Gate::authorize('update_vehicle_bookings');

        if ($quotation->isConverted()) {
            return redirect()->route('admin.quotations.index')
                ->with('error_message', 'This quotation is already converted and cannot be edited.');
        }

        return view('layouts.admin.quotations.form', $this->formData() + ['quotation' => $quotation]);
    }

    public function update(Request $request, Quotation $quotation)
    {
        Gate::authorize('update_vehicle_bookings');

        if ($quotation->isConverted()) {
            return back()->with('error_message', 'This quotation is already converted.');
        }

        $quotation->update($this->validated($request));

        return redirect()->route('admin.quotations.index')
            ->with('success_message', 'Quotation updated.');
    }

    public function destroy(Quotation $quotation)
    {
        Gate::authorize('delete_vehicle_bookings');

        $quotation->update(['deleted_by' => Auth::id()]);
        $quotation->delete();

        return back()->with('success_message', 'Quotation deleted.');
    }

    /**
     * Copy the quotation into vehicle_bookings with status "confirmed".
     */
    public function convert(Quotation $quotation)
    {
        Gate::authorize('create_vehicle_bookings');

        try {
            $booking = DB::transaction(function () use ($quotation) {
                // lock the row so a double click cannot create two bookings
                $q = Quotation::whereKey($quotation->id)->lockForUpdate()->first();

                if ($q->isConverted()) {
                    throw new \InvalidArgumentException('This quotation is already converted.');
                }
                if (!$q->vehicle_id) {
                    throw new \InvalidArgumentException('Select a vehicle on the quotation before converting.');
                }

                $startTime = substr($q->start_time, 0, 5);
                $endTime   = $q->end_time ? substr($q->end_time, 0, 5) : null;
                $start = Carbon::parse($q->start_date->format('Y-m-d') . " {$startTime}:00");
                $end   = Carbon::parse($q->end_date->format('Y-m-d') . ' ' . ($endTime ?: '23:59') . ':00');

                $booking = VehicleBooking::create([
                    'customer_id'         => $q->customer_id,
                    'vehicle_id'          => $q->vehicle_id,
                    'driver_id'           => $q->driver_id,
                    'helper_id'           => $q->helper_id,
                    'passenger'           => $q->passenger,
                    'file_no'             => $q->file_no,
                    'signage_information' => $q->signage_information,
                    'from_destination'    => $q->from_destination,
                    'to_destination'      => $q->to_destination,
                    'no_of_people'        => $q->no_of_people,

                    'start_date'          => $q->start_date->format('Y-m-d'),
                    'end_date'            => $q->end_date->format('Y-m-d'),
                    'start_time'          => $startTime,
                    'end_time'            => $endTime,
                    'no_of_hours'         => $end->greaterThan($start) ? (int) $start->diffInHours($end) : 0,

                    'pricetype'           => 'static',
                    'rate_per_day'        => $q->amount,
                    'sub_total'           => $q->amount,
                    'discount_amount_type' => $q->discount_type,
                    'discount'            => $q->discount,
                    'vat'                 => $q->vat ? 1 : 0,
                    'tax_amount_type'     => 'percentage',
                    'tax'                 => $q->vat_amount,
                    'total_amount'        => $q->total_amount,
                    'remaining_balance'   => $q->remaining_balance,

                    'paid_amount'         => $q->paid_amount,
                    'payment_method'      => $q->payment_method,
                    'payment_status'      => $q->payment_status,

                    'notes'               => $q->notes,
                    'status'              => 'confirmed',
                ]);

                if ($q->paid_amount > 0) {
                    Payment::create([
                        'vehicle_booking_id'    => $booking->id,
                        'amount'                => $q->paid_amount,
                        'payment_method'        => $q->payment_method ?: 'cash',
                        'transaction_reference' => (string) Str::uuid(),
                        'payment_date'          => ($q->payment_date ? $q->payment_date->format('Y-m-d') : now()->format('Y-m-d')) . ' ' . now()->format('H:i:s'),
                        'notes'                 => $q->payment_note,
                    ]);
                }

                $q->update([
                    'status'               => 'converted',
                    'converted_booking_id' => $booking->id,
                    'converted_at'         => now(),
                ]);

                return $booking;
            });
        } catch (\InvalidArgumentException $e) {
            return back()->with('error_message', $e->getMessage());
        }

        return redirect()->route('admin.vehicle_bookings.show', $booking->id)
            ->with('success_message', "Quotation {$quotation->quotation_no} converted to a confirmed booking.");
    }

    // ------------------------------------------------------------------

    private function formData(): array
    {
        return [
            'customers' => Customer::orderBy('name')->get(),
            'vehicles'  => Vehicle::orderBy('vehicle_name')->get(),
            'drivers'   => CrewProfile::whereHas('user', fn($q) => $q->where('role', 'driver'))->with('user')->get(),
            'helpers'   => CrewProfile::whereHas('user', fn($q) => $q->where('role', 'helper'))->with('user')->get(),
        ];
    }

    private function validated(Request $request): array
    {
        $v = $request->validate([
            'customer_id'         => 'required|exists:customers,id',
            'passenger'           => 'nullable|string|max:255',
            'file_no'             => 'nullable|string|max:255',
            'vehicle_id'          => 'nullable|exists:vehicles,id',
            'driver_id'           => 'nullable|exists:crew_profiles,id',
            'helper_id'           => 'nullable|exists:crew_profiles,id',
            'signage_information' => 'nullable|string',
            'from_destination'    => 'nullable|string|max:255',
            'to_destination'      => 'nullable|string|max:255',
            'no_of_people'        => 'nullable|integer|min:1',
            'start_date'          => 'required|date',
            'start_time'          => 'required',
            'end_date'            => 'required|date|after_or_equal:start_date',
            'end_time'            => 'nullable',
            'status'              => 'nullable|in:draft,sent,rejected',
            'amount'              => 'nullable|numeric|min:0',
            'discount_type'       => 'nullable|in:amount,percentage',
            'discount'            => 'nullable|numeric|min:0',
            'vat'                 => 'nullable|in:0,1',
            'paid_amount'         => 'nullable|numeric|min:0',
            'payment_method'      => 'nullable|in:cash,bank_transfer,card,online,cheque',
            'payment_status'      => 'nullable|in:0,1,2',
            'payment_date'        => 'nullable|date',
            'payment_note'        => 'nullable|string',
            'notes'               => 'nullable|string',
        ]);

        // totals are always calculated on the server (same maths as the booking form)
        $amount       = (float) ($v['amount'] ?? 0);
        $discount     = (float) ($v['discount'] ?? 0);
        $discountType = $v['discount_type'] ?? 'amount';
        $discountAmt  = $discount > 0
            ? ($discountType === 'percentage' ? $amount * $discount / 100 : $discount)
            : 0;
        $afterDiscount = max(0, $amount - $discountAmt);
        $applyVat      = ($v['vat'] ?? '0') == '1';
        $vatAmount     = ($applyVat && $afterDiscount > 0) ? $afterDiscount * self::VAT_RATE : 0;
        $total         = round($afterDiscount + $vatAmount, 2);
        $paid          = (float) ($v['paid_amount'] ?? 0);

        $v['amount']            = $amount;
        $v['discount']          = $discount;
        $v['discount_type']     = $discountType;
        $v['vat']               = $applyVat;
        $v['vat_amount']        = round($vatAmount, 2);
        $v['total_amount']      = $total;
        $v['paid_amount']       = $paid;
        $v['remaining_balance'] = round($total - $paid, 2);
        $v['payment_status']    = $v['payment_status'] ?? ($paid <= 0 ? 0 : ($paid >= $total ? 1 : 2));

        return $v;
    }
}
