<?php

namespace App\Http\Controllers;

use App\Models\CampusLocation;
use App\Models\ShopApplication;
use Illuminate\Http\Request;

/** A customer applies for a shop account. The admin approves or rejects it. */
class ShopApplyController extends Controller
{
    public function form(Request $request)
    {
        if ($redirect = $this->blocked($request)) {
            return $redirect;
        }

        return view('shop-apply', ['places' => CampusLocation::orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        if ($redirect = $this->blocked($request)) {
            return $redirect;
        }

        $data = $request->validate([
            'shop_name' => ['required', 'string', 'max:100', 'unique:vendors,name'],
            'tagline' => ['nullable', 'string', 'max:120'],
            'location' => ['nullable', 'string', 'max:120'],
            'campus_location_id' => ['required', 'integer', 'exists:campus_locations,id'],
            'phone' => ['required', 'string', 'max:30'],
            'details' => ['required', 'string', 'max:1000'],
        ], [
            'shop_name.required' => 'Tell us the name of your shop.',
            'shop_name.unique' => 'A shop with that name already exists.',
            'campus_location_id.required' => 'Pick where your shop is on campus.',
            'phone.required' => 'Add a contact number.',
            'details.required' => 'Tell us what you sell.',
        ]);

        $request->user()->shopApplications()->create($data + ['status' => 'pending']);

        return redirect()->route('dashboard')->with('success', 'Application sent! The admin will review your shop.');
    }

    /** Only plain customers can apply, one pending application at a time. */
    private function blocked(Request $request)
    {
        $user = $request->user();

        if ($user->role !== 'customer' || $user->hasPendingRunnerApplication()) {
            return redirect()->route('dashboard')->with('error', 'Only customer accounts can apply for a shop. Use a separate account if you are a runner.');
        }

        if ($user->pendingShopApplication()) {
            return redirect()->route('dashboard')->with('error', 'You already have a shop application waiting for the admin.');
        }

        return null;
    }
}
