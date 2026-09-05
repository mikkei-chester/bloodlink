<?php

namespace App\Http\Controllers;

use App\Models\BloodRequest;
use Illuminate\Http\Request;

class BloodRequestController extends Controller
{
    /**
     * Display a listing of open blood requests.
     */
    public function index()
    {
        $requests = BloodRequest::with(['requester', 'organization'])
            ->where('status', 'open')
            ->latest()
            ->get();

        return view('requests.index', compact('requests'));
    }

    /**
     * Show the form for creating a new request.
     */
    public function create()
    {
        return view('requests.create');
    }

    /**
     * Store a newly created request in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'blood_type_needed' => 'required|in:A+,A-,B+,B-,AB+,AB-,O+,O-',
            'units_needed' => 'required|integer|min:1',
            'urgency' => 'required|in:low,medium,critical',
            'hospital_location' => 'required|string|max:255',
            'city' => 'required|string|max:255',
            'province' => 'nullable|string|max:255',
            'notes' => 'nullable|string|max:1000',
        ]);

        $validated['requester_id'] = auth()->id();
        $validated['status'] = 'open';

        BloodRequest::create($validated);

        return redirect()->route('requests.index')->with('success', 'Your blood request has been posted.');
    }

    // create() and store() already written above; leave show/edit/update/destroy
    // as empty placeholders for now, we'll fill them in later phases
}