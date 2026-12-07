<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Guide;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\DB;

class GuideController extends Controller
{
    /**
     * Display a listing of guides.
     */
    public function index()
    {
        Gate::authorize('index_vehicles_guide');

        $guides = Guide::latest()->get();

        return view('layouts.admin.c-guides.index', compact('guides'));
    }

    /**
     * Show create form.
     */
    public function create()
    {
        Gate::authorize('create_vehicles_guide');

        return view('layouts.admin.c-guides.create');
    }

    /**
     * Store new guide.
     */
    public function store(Request $request)
    {
        Gate::authorize('create_vehicles_guide');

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

        Guide::create($data);

        return redirect()->route('admin.c-guides.index')
            ->with('success', 'Guide created successfully');
    }

    /**
     * Edit guide.
     */
    public function edit(Guide $guide)
    {
        Gate::authorize('update_vehicles_guide');

        return view('layouts.admin.c-guides.create', compact('guide'));
    }

    /**
     * Update guide.
     */
    public function update(Request $request, Guide $guide)
    {
        Gate::authorize('update_vehicles_guide');

        $request->validate([
            'name'    => 'required|string|max:255',
            'phone'   => 'nullable|string|max:20',
            'email'   => 'nullable|email',
            'address' => 'nullable|string',
            'gender'  => 'nullable|string',
            'remarks' => 'nullable|string',
        ]);

        $data = $request->all();

        $guide->update($data);

        return redirect()->route('admin.c-guides.index')
            ->with('success', 'Guide updated successfully');
    }

    /**
     * Show guide details.
     */
    public function show(Guide $guide)
    {
        Gate::authorize('read_vehicles_guide');

        return view('layouts.admin.c-guides.show', compact('guide'));
    }

    /**
     * Delete guide.
     */
    public function destroy(Guide $guide)
    {
        Gate::authorize('delete_vehicles_guide');

        $guide->delete();

        return redirect()->route('admin.c-guides.index')
            ->with('success', 'Guide deleted successfully');
    }
}
