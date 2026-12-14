<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Coupon;
use App\Models\PetrolPump;
use App\Models\VehicleBooking;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\Rule;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\CrewProfile;

class CouponController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $items = Coupon::with(['petrolPump', 'vehicle', 'driver.user'])->latest()->get();
        return view('layouts.admin.coupons.index', compact('items'));
    }

    public function create()
    {
        $petrolPumps = PetrolPump::all();
        $bookings = VehicleBooking::all();
        $vehicles    = Vehicle::all();
        $drivers     = $this->getDrivers();
        return view('layouts.admin.coupons.create', compact('petrolPumps', 'bookings', 'vehicles', 'drivers'));
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules());

        $data['advance_amount'] = $data['advance_given'] == '1' ? $data['advance_amount'] : null;
        $data['coupon_photo']   = $this->uploadPhoto($request);

        Coupon::create($data);

        return redirect()->route('admin.coupons.index')
            ->with('success', 'Coupon created successfully');
    }


    public function show(Coupon $coupon)
    {
        return view('admin.coupons.show', compact('coupon'));
    }

    public function edit(Coupon $coupon)
    {
        $petrolPumps = PetrolPump::all();
        $bookings = VehicleBooking::all();
        $vehicles    = Vehicle::all();
        $drivers     = $this->getDrivers();
        return view('layouts.admin.coupons.create', compact('coupon', 'petrolPumps', 'bookings', 'vehicles', 'drivers'));
    }

    private function getDrivers()
    {
        return CrewProfile::with('user:id,name')
            ->where('role', 'driver')
            ->get()
            ->sortBy(fn($c) => $c->user->name ?? '')
            ->values();
    }

    public function update(Request $request, Coupon $coupon)
    {
        $data = $request->validate($this->rules());

        $data['advance_amount'] = $data['advance_given'] == '1' ? $data['advance_amount'] : null;
        $data['coupon_photo']   = $this->uploadPhoto($request, $coupon->coupon_photo);

        $coupon->update($data);

        return redirect()->route('admin.coupons.index')
            ->with('success', 'Coupon updated successfully');
    }

    public function destroy(Coupon $coupon)
    {
        if ($coupon->coupon_photo && File::exists(public_path($coupon->coupon_photo))) {
            File::delete(public_path($coupon->coupon_photo));
        }

        $coupon->delete();

        return redirect()->route('admin.coupons.index')
            ->with('success', 'Coupon deleted successfully');
    }

    public function downloadPdf(Coupon $coupon)
    {
        $coupon->load('petrolPump'); // relation

        $pdf = Pdf::loadView('layouts.admin.coupons.pdf', compact('coupon'))
            ->setPaper('A5', 'landscape');

        return $pdf->download($coupon->coupon_number . '.pdf');
    }

    public function storeFromBooking(Request $request)
    {
        $validated = $request->validate([
            'petrol_pump_id' => 'required|exists:petrol_pumps,id',
            'amount'         => 'required|numeric|min:0',
            'booking_id'     => 'required|exists:vehicle_bookings,id',
            'fuel_type'      => ['nullable', Rule::in(['diesel', 'petrol'])],
            'litres'         => 'nullable|numeric|min:0',
            'coupon_photo'   => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
            'advance_given'  => 'nullable|in:0,1',
            'driver_id' => [
                'nullable',
                Rule::exists('crew_profiles', 'id')->where('role', 'driver'),
            ],
            'advance_amount' => 'nullable|required_if:advance_given,1|numeric|min:0',
        ]);

        $validated['advance_given']  = (int) ($validated['advance_given'] ?? 0);
        $validated['advance_amount'] = $validated['advance_given'] ? ($validated['advance_amount'] ?? null) : null;
        $validated['coupon_photo']   = $this->uploadPhoto($request);

        $coupon = Coupon::create($validated);

        return redirect()->back()
            ->with('success', "Coupon {$coupon->coupon_number} generated successfully!");
    }

    private function rules(): array
    {
        return [
            'petrol_pump_id' => 'required',
            'amount'         => 'required|numeric',
            'booking_id'     => 'nullable',
            'fuel_type'      => ['required', Rule::in(['diesel', 'petrol'])],
            'litres'         => 'required|numeric|min:0',
            'coupon_photo'   => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
            'advance_given'  => 'required|in:0,1',
            'advance_amount' => 'nullable|required_if:advance_given,1|numeric|min:0',
            'vehicle_id' => 'nullable|exists:vehicles,id',
            'driver_id' => [
                'nullable',
                Rule::exists('crew_profiles', 'id')->where('role', 'driver'),
            ],
        ];
    }

    private function uploadPhoto(Request $request, ?string $oldPath = null): ?string
    {
        if (!$request->hasFile('coupon_photo')) {
            return $oldPath;
        }

        $dir = public_path('uploads/fuelconsumed');
        if (!File::exists($dir)) {
            File::makeDirectory($dir, 0755, true);
        }

        // delete old photo
        if ($oldPath && File::exists(public_path($oldPath))) {
            File::delete(public_path($oldPath));
        }

        $file = $request->file('coupon_photo');
        $name = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
        $file->move($dir, $name);

        return 'uploads/fuelconsumed/' . $name;
    }
}
