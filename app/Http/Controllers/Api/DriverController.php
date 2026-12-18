<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Coupon;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use App\Models\CrewProfile;
use App\Models\GroundHostess;
use App\Models\Guide;
use App\Models\IncidentMovement;
use App\Models\Vehicle;
use App\Models\VehicleBooking;
use Illuminate\Support\Facades\DB;
use App\Models\Questionnaire;
use App\Models\VehicleMomentFuelLog;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;
use App\Services\VehicleMomentService;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;

class DriverController extends Controller
{
    protected $vehicleMomentService;
    public function __construct(VehicleMomentService $vehicleMomentService)
    {
        $this->vehicleMomentService = $vehicleMomentService;
    }
    public function login(Request $request)
    {
        $users = User::where('email', $request->email)->first();

        // Check if user exists
        if (!$users) {
            return response()->json([
                'status' => false,
                'message' => 'Invalid Credentials'
            ], 401);
        }

        // Check if the user has a crew profile
        $crewProfile = CrewProfile::where('user_id', $users->id)->first();

        if (!$crewProfile) {
            return response()->json([
                'status' => false,
                'message' => 'Crew profile not found'
            ], 401);
        }

        // Check password from users table
        if (!Hash::check($request->password, $users->password)) {
            return response()->json([
                'status' => false,
                'message' => 'Invalid Credentials'
            ], 401);
        }

        // Generate token
        $token = $users->createToken('driver-token')->plainTextToken;

        return response()->json([
            'status' => true,
            'message' => 'Login successful',
            'token' => $token,
            'crewProfile' => $crewProfile
        ], 200);
    }


    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'status' => true,
            'message' => 'Logged out successfully'
        ]);
    }

    public function GetVehicle()
    {
        $vehicles = Vehicle::with([
            'vehicleDetail',
            'fuelPurchases',
            'permits',
            'services',
            'repairs',
            'tyreChanges'
        ])->withAvg('reviews', 'rating')->where('status', 1)->get();

        return response()->json([
            'status' => true,
            'message' => 'Vehicle list fetched successfully',
            'data' => $vehicles
        ]);
    }

    public function getHelpers()
    {
        $helpers = DB::table('crew_profiles')
            ->join('users', 'crew_profiles.user_id', '=', 'users.id')
            ->where('crew_profiles.role', 'helper')
            ->select(
                'crew_profiles.id as crew_profile_id',
                'crew_profiles.role',
                'users.id as user_id',
                'users.name',
                'users.email'
            )
            ->get();

        return response()->json([
            'success' => true,
            'data' => $helpers
        ]);
    }

    public function getDriverBookings($driverId)
    {
        $bookings = VehicleBooking::where('driver_id', $driverId)
            ->with([
                'vehicle',
                'driver.user',
                'helper.user',
            ])
            ->get();

        return response()->json([
            'success' => true,
            'data' => $bookings
        ]);
    }

    public function getDriverUpcomingBookings($driverId)
    {
        $bookings = VehicleBooking::where('driver_id', $driverId)
            ->where(function ($query) {
                $query->where('start_date', '>', date('Y-m-d'))
                    ->orWhere(function ($query) {
                        $query->where('start_date', date('Y-m-d'))
                            ->where('start_time', '>', date('H:i:s'));
                    });
            })
            ->with([
                'vehicle',
                'driver.user',
                'helper.user',
            ])
            ->orderBy('start_date', 'asc')
            ->orderBy('start_time', 'asc')
            ->limit(3)
            ->get();

        return response()->json([
            'success' => true,
            'data' => $bookings
        ]);
    }


    public function getAllQuestionnaire()
    {
        $questionnaires = Questionnaire::where('is_active', '1')->get();

        return response()->json([
            'success' => true,
            'data' => $questionnaires
        ]);
    }

    public function getQuestionnaire($id)
    {
        $questionnaire = Questionnaire::findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $questionnaire
        ]);
    }


    public function storeMovements(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'booking_id'          => 'required|exists:vehicle_bookings,id',
            'driver_id'           => 'nullable|exists:crew_profiles,id',
            'helper_id'           => 'nullable|exists:crew_profiles,id',
            'vehicle_no'          => 'nullable|string',
            'signage_information' => 'nullable|string',
            'trip_category_id'    => 'nullable|exists:trip_categories,id',
            'trip_route_id'       => 'nullable|exists:trip_routes,id',

            // Depot Departure
            'depot_departure_datetime' => 'required|date',
            'depot_departure_km'       => 'required|numeric|min:0',
            'depot_departure_image'    => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
            'depot_departure_comments' => 'nullable|string',

            // Pickup Arrival
            'pickup_arrival_datetime' => 'nullable|date|after_or_equal:depot_departure_datetime',
            'pickup_arrival_km'       => 'nullable|numeric|gte:depot_departure_km',
            'pickup_arrival_image'    => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
            'pickup_arrival_comments' => 'nullable|string',

            // Drop Off
            'dropoff_datetime' => 'nullable|date|after_or_equal:depot_departure_datetime',
            'dropoff_km'       => 'nullable|numeric|gte:depot_departure_km',
            'dropoff_image'    => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
            'dropoff_comments' => 'nullable|string',

            // Estimated return
            'estimated_return_to_depot_km'       => 'nullable|numeric|min:0',
            'estimated_return_to_depot_minutes'  => 'nullable|integer|min:0',
            'estimated_return_to_pickup_km'      => 'nullable|numeric|min:0',
            'estimated_return_to_pickup_minutes' => 'nullable|integer|min:0',

            // Incident
            'has_incident'    => 'nullable|boolean',
            'incident_report' => 'nullable|required_if:has_incident,1|string',
            'incident_image'  => 'nullable|image|mimes:jpeg,png,jpg|max:2048',

            // Questionnaire answers
            'answers'   => 'sometimes|array',
            'answers.*' => 'nullable',

            // Additional information
            'pax'             => 'nullable|integer|min:0',
            'notes'           => 'nullable|string',
            'expenses'        => 'nullable|numeric|min:0',
            'expense_remarks' => 'nullable|string',

            // Guides
            'guide_ids'     => 'sometimes|array',
            'guide_ids.*'   => 'required|distinct|exists:guides,id',
            'new_guides'    => 'sometimes|array',
            'new_guides.*'  => 'required|string|max:255',

            // Ground Hostesses
            'ground_hostess_ids'     => 'sometimes|array',
            'ground_hostess_ids.*'   => 'required|distinct|exists:ground_hostesses,id',
            'new_ground_hostesses'   => 'sometimes|array',
            'new_ground_hostesses.*' => 'required|string|max:255',


            // Fuel / charging (single entry)
            'fuel_log'                         => 'sometimes|array',
            'fuel_log.logged_at'               => 'required_with:fuel_log|date',
            'fuel_log.fuel_type'               => 'required_with:fuel_log|in:ev,diesel,petrol',

            // Diesel / petrol
            'fuel_log.litres'                  => 'nullable|numeric|min:0',
            'fuel_log.rate_per_litre'          => 'nullable|numeric|min:0',
            'fuel_log.odometer_before'         => 'nullable|numeric|min:0',
            'fuel_log.odometer_before_image'   => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
            'fuel_log.odometer_after'          => 'nullable|numeric|min:0',
            'fuel_log.odometer_after_image'    => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
            'fuel_log.pump_meter_before'       => 'nullable|numeric|min:0',
            'fuel_log.pump_meter_before_image' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
            'fuel_log.pump_meter_after'        => 'nullable|numeric|min:0',
            'fuel_log.pump_meter_after_image'  => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
            'fuel_log.bill_image'              => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
            'fuel_log.coupon_image'            => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
            'fuel_log.fuel_amount'             => 'nullable|numeric|min:0',

            // EV
            'fuel_log.charging_kwh'            => 'nullable|numeric|min:0',
            'fuel_log.charging_amount'         => 'nullable|numeric|min:0',
            'fuel_log.charging_station'        => 'nullable|string|max:255',
            'fuel_log.charging_receipt_image'  => 'nullable|image|mimes:jpeg,png,jpg|max:2048',

            // Additional
            'fuel_log.parking_amount'          => 'nullable|numeric|min:0',
            'fuel_log.parking_ticket_image'    => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
            'fuel_log.other_amount'            => 'nullable|numeric|min:0',
            'fuel_log.other_remarks'           => 'nullable|string|max:255',
            'fuel_log.remarks'                 => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors'  => $validator->errors(),
            ], 422);
        }

        try {
            $data = $validator->validated();
            Log::info('upload debug', [
                'content_type'   => $request->header('Content-Type'),
                'method'         => $request->method(),
                'all_file_keys'  => array_keys($request->allFiles()),
                'raw_FILES_keys' => array_keys($_FILES),
                'input_keys'     => array_keys($request->all()),
                'fuel_log_keys'  => array_keys((array) $request->input('fuel_log', [])),
            ]);

            // dd("here");

            // validated() keeps UploadedFile instances, but be explicit so the
            // service's `instanceof UploadedFile` checks always work
            foreach (['depot_departure_image', 'pickup_arrival_image', 'dropoff_image', 'incident_image'] as $field) {
                if ($request->hasFile($field)) {
                    $data[$field] = $request->file($field);
                }
            }
            $fuelFiles = $request->allFiles()['fuel_log'] ?? [];
            foreach ($fuelFiles as $field => $file) {
                $data['fuel_log'][$field] = $file;
            }

            // Default crew/vehicle info from the booking if the app didn't send it
            $data['has_incident'] = $request->boolean('has_incident');

            $vehicleMoment = $this->vehicleMomentService->store($data);

            return response()->json([
                'success' => true,
                'message' => 'Vehicle moment created successfully',
                'data'    => $vehicleMoment->load([
                    'driver',
                    'helper',
                    'vehicle',
                    'questionnaireAnswers',
                    'guides',
                    'groundHostesses',
                    'fuelLogs',
                ]),
            ], 201);
        } catch (\Exception $e) {
            Log::error('storeMovements failed: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Failed to create vehicle moment',
                'error'   => config('app.debug') ? $e->getMessage() : 'Something went wrong',
            ], 500);
        }
    }

    public function getGuides()
    {
        $guides = Guide::where('status', '1')->get();

        return response()->json([
            'success' => true,
            'data' => $guides
        ]);
    }

    public function getGroundHostesses()
    {
        $groundHostesses = GroundHostess::where('status', '1')->get();
        return response()->json([
            'success' => true,
            'data' => $groundHostesses
        ]);
    }

    public function Coupons($driverId)
    {
        $tz    = 'Asia/Kathmandu';
        $start = now($tz)->startOfDay()->timezone(config('app.timezone'));
        $coupons = Coupon::with(['petrolPump', 'vehicle', 'driver.user:id,name'])
            ->where('driver_id', $driverId)
            ->where('used', 0)
            ->latest()
            ->get()
            ->map(function ($c) {
                return [
                    'id'             => $c->id,
                    'coupon_number'  => $c->coupon_number,
                    'petrol_pump_id' => $c->petrolPump->id ?? null,
                    'petrol_pump'    => $c->petrolPump->name ?? null,
                    'driver_id' => $c->driver_id,                 // crew_profiles.id
                    'driver'    => $c->driver->user->name ?? null,
                    'vehicle_id'        => $c->vehicle->id ?? $c->vehicle->vehicle_name ?? null,
                    'vehicle'        => $c->vehicle->vehicle_name ?? $c->vehicle->id ?? null,
                    'booking_id'     => $c->booking_id,
                    'fuel_type'      => $c->fuel_type,
                    'litres'         => $c->litres,
                    'amount'         => $c->amount,
                    'advance_given'  => (bool) $c->advance_given,
                    'advance_amount' => $c->advance_amount,
                    'photo_url'      => $c->coupon_photo ? asset($c->coupon_photo) : null,
                    'used'           => (bool) $c->used,
                    'used_at'        => $c->used_at
                        ? $c->used_at->setTimezone('Asia/Kathmandu')->format('Y-m-d H:i:s')
                        : null,
                    'created_at'     => $c->created_at->setTimezone('Asia/Kathmandu')->format('Y-m-d H:i:s'),
                ];
            });

        return response()->json([
            'success' => true,
            'count'   => $coupons->count(),
            'data'    => $coupons,
        ]);
    }



    public function StoreFuelLogs(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'vehicle_moment_id' => 'nullable|exists:vehicle_moments,id',
            'vehicle_id' => 'nullable|exists:vehicles,id',
            'driver_id' => 'nullable|exists:crew_profiles,id',
            'petrol_pump_id' => 'nullable|integer',

            'logged_at' => 'nullable|date',
            'fuel_type' => 'nullable|string|in:diesel,petrol,ev',

            'litres' => 'nullable|numeric|min:0',
            'rate_per_litre' => 'nullable|numeric|min:0',
            'odometer_before' => 'nullable|numeric|min:0',
            'odometer_after' => 'nullable|numeric|min:0',

            'pump_meter_before' => 'nullable|numeric|min:0',
            'pump_meter_after' => 'nullable|numeric|min:0',

            'fuel_amount' => 'nullable|numeric|min:0',
            'charging_kwh' => 'nullable|numeric|min:0',
            'charging_amount' => 'nullable|numeric|min:0',
            'charging_station' => 'nullable|string|max:255',

            'parking_amount' => 'nullable|numeric|min:0',
            'other_amount' => 'nullable|numeric|min:0',
            'other_remarks' => 'nullable|string',
            'remarks' => 'nullable|string',

            'odometer_before_image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'odometer_after_image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'pump_meter_before_image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'pump_meter_after_image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'bill_image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'coupon_image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'charging_receipt_image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'parking_ticket_image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'fuel_meter_before_image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'fuel_meter_after_image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'coupon_id' => [
                'nullable',
                'integer',
                Rule::exists('coupons', 'id')->where('used', 0),
            ],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $data = $validator->validated();

            $imageFields = [
                'odometer_before_image',
                'odometer_after_image',
                'pump_meter_before_image',
                'pump_meter_after_image',
                'bill_image',
                'coupon_image',
                'charging_receipt_image',
                'parking_ticket_image',
                'fuel_meter_before_image',
                'fuel_meter_after_image',
            ];

            $uploadPath = public_path('uploads/vehicle_moment_fuel_logs');

            if (!file_exists($uploadPath)) {
                mkdir($uploadPath, 0755, true);
            }

            foreach ($imageFields as $field) {
                if ($request->hasFile($field)) {
                    $file = $request->file($field);

                    $fileName = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();

                    $file->move($uploadPath, $fileName);

                    $data[$field] = 'uploads/vehicle_moment_fuel_logs/' . $fileName;
                }
            }

            $fuelLog = DB::transaction(function () use ($data) {
                $fuelLog = VehicleMomentFuelLog::create($data);

                if (!empty($data['coupon_id'])) {
                    $updated = Coupon::where('id', $data['coupon_id'])
                        ->where('used', 0)
                        ->update([
                            'used' => 1,
                            'used_at' => now(),
                        ]);

                    if (!$updated) {
                        throw ValidationException::withMessages([
                            'coupon_id' => 'This coupon has already been used.',
                        ]);
                    }
                }

                return $fuelLog;
            });

            return response()->json([
                'success' => true,
                'message' => 'Fuel log created successfully.',
                'data' => $fuelLog->load(['vehicle', 'driver.user', 'vehicleMoment']),
            ], 201);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed.',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to create fuel log.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function GetFuelLogs(Request $request)
    {
        try {
            $query = VehicleMomentFuelLog::with([
                'vehicle',
                'driver.user',
                'vehicleMoment',
            ]);

            if ($request->filled('vehicle_moment_id')) {
                $query->where('vehicle_moment_id', $request->vehicle_moment_id);
            }

            if ($request->filled('vehicle_id')) {
                $query->where('vehicle_id', $request->vehicle_id);
            }

            if ($request->filled('driver_id')) {
                $query->where('driver_id', $request->driver_id);
            }

            if ($request->filled('fuel_type')) {
                $query->where('fuel_type', $request->fuel_type);
            }

            $fuelLogs = $query->latest('id')->paginate(
                $request->input('per_page', 15)
            );

            return response()->json([
                'success' => true,
                'message' => 'Fuel logs fetched successfully.',
                'data' => $fuelLogs,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch fuel logs.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }


    public function storeIncident(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'booking_id' => 'required|exists:vehicle_bookings,id',

            'incident_details' => 'required|string',

            'incident_location' => 'nullable|string|max:255',

            'incident_date' => 'nullable|date',

            'police_station' => 'nullable|string|max:255',

            'report_number' => 'nullable|string|max:100',

            'remarks' => 'nullable|string',

            'police_report_image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:10240',

            'incident_media' => 'nullable|array|max:10',

            'incident_media.*' => [
                'file',
                'mimes:jpg,jpeg,png,webp,mp4,mov,avi,mkv',
                'max:51200',
            ],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], 422);
        }

        DB::beginTransaction();

        try {

            // Create incident record
            $incident = IncidentMovement::create([
                'booking_id' => $request->booking_id,
                'incident_details' => $request->incident_details,
                'incident_location' => $request->incident_location,
                'incident_date' => $request->incident_date,
                'police_station' => $request->police_station,
                'report_number' => $request->report_number,
                'remarks' => $request->remarks,
                'reported_by' => $request->customer_id ?? null,
            ]);

            // Upload police report image
            if ($request->hasFile('police_report_image')) {

                $file = $request->file('police_report_image');

                $filename = Str::uuid() . '.' . $file->getClientOriginalExtension();

                $uploadPath = public_path('uploads/incidents/police_reports');

                if (!file_exists($uploadPath)) {
                    mkdir($uploadPath, 0755, true);
                }

                $file->move($uploadPath, $filename);

                $incident->update([
                    'police_report_image' => 'uploads/incidents/police_reports/' . $filename,
                ]);
            }

            // Upload multiple incident images/videos
            if ($request->hasFile('incident_media')) {

                foreach ($request->file('incident_media') as $file) {

                    $mimeType = $file->getMimeType();

                    $mediaType = str_starts_with($mimeType, 'video/')
                        ? 'video'
                        : 'image';

                    $filename = Str::uuid() . '.' . $file->getClientOriginalExtension();

                    $uploadPath = public_path('uploads/incidents/media');

                    if (!file_exists($uploadPath)) {
                        mkdir($uploadPath, 0755, true);
                    }

                    $file->move($uploadPath, $filename);

                    $incident->media()->create([
                        'media_type' => $mediaType,
                        'media_path' => 'uploads/incidents/media/' . $filename,
                        'original_name' => $file->getClientOriginalName(),
                        'file_size' => $file->getSize(),
                        'mime_type' => $mimeType,
                    ]);
                }
            }

            DB::commit();

            $incident->load(['media', 'reportedBy', 'movement']);

            return response()->json([
                'success' => true,
                'message' => 'Incident reported successfully.',
                'data' => $incident,
            ], 201);
        } catch (\Exception $e) {

            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Failed to report incident.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
