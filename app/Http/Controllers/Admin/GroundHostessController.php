<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\GroundHostess;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\DB;

class GroundHostessController extends Controller
{
    /**
     * Display a listing of ground hostesses.
     */
    public function index()
    {
        Gate::authorize('index_vehicles_ground_hostess');

        $groundHostesses = GroundHostess::latest()->get();

        return view('layouts.admin.c-ground-hostesses.index', compact('groundHostesses'));
    }

    /**
     * Show create form.
     */
    public function create()
    {
        Gate::authorize('create_vehicles_ground_hostess');

        return view('layouts.admin.c-ground-hostesses.create');
    }

    /**
     * Store new ground hostess.
     */
    public function store(Request $request)
    {
        Gate::authorize('create_vehicles_ground_hostess');

        $request->validate([
            'name'    => 'required|string|max:255',
            'phone'   => 'nullable|string|max:20',
            'email'   => 'nullable|email',
            'address' => 'nullable|string',
            'gender'  => 'nullable|string',
            'remarks' => 'nullable|string',
        ]);

        $data = $request->all();

        $data['status'] = $request->status ?? 1;

        GroundHostess::create($data);

        return redirect()->route('admin.c-ground-hostesses.index')
            ->with('success', 'Ground Hostess created successfully');
    }

    /**
     * Edit ground hostess.
     */
    public function edit(GroundHostess $groundHostess)
    {
        Gate::authorize('update_vehicles_ground_hostess');

        return view('layouts.admin.c-ground-hostesses.create', compact('groundHostess'));
    }

    /**
     * Update ground hostess.
     */
    public function update(Request $request, GroundHostess $groundHostess)
    {
        Gate::authorize('update_vehicles_ground_hostess');

        $request->validate([
            'name'    => 'required|string|max:255',
            'phone'   => 'nullable|string|max:20',
            'email'   => 'nullable|email',
            'address' => 'nullable|string',
            'gender'  => 'nullable|string',
            'remarks' => 'nullable|string',
        ]);

        $data = $request->all();

        $groundHostess->update($data);

        return redirect()->route('admin.c-ground-hostesses.index')
            ->with('success', 'Ground Hostess updated successfully');
    }

    /**
     * Show ground hostess details.
     */
    public function show(GroundHostess $groundHostess)
    {
        Gate::authorize('read_vehicles_ground_hostess');

        return view('layouts.admin.c-ground-hostesses.show', compact('groundHostess'));
    }

    /**
     * Delete ground hostess.
     */
    public function destroy(GroundHostess $groundHostess)
    {
        Gate::authorize('delete_vehicles_ground_hostess');

        $groundHostess->delete();

        return redirect()->route('admin.c-ground-hostesses.index')
            ->with('success', 'Ground Hostess deleted successfully');
    }
}
