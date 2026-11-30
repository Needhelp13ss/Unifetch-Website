<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ShopApplication;
use App\Models\Vendor;

class ShopApplicationController extends Controller
{
    public function index()
    {
        return view('admin.shop-applications', [
            'pending' => ShopApplication::with('user', 'place')->where('status', 'pending')->oldest()->get(),
            'reviewed' => ShopApplication::with('user')->where('status', '!=', 'pending')->latest('reviewed_at')->limit(20)->get(),
        ]);
    }

    /** Approve: the shop is created and the applicant becomes its seller. */
    public function approve(ShopApplication $application)
    {
        abort_unless($application->status === 'pending', 404);
        $user = $application->user;

        if ($user->role !== 'customer') {
            return back()->with('error', "{$user->name} is no longer a plain customer account, so it can't become a shop.");
        }
        if (Vendor::where('name', $application->shop_name)->exists()) {
            return back()->with('error', "A shop named “{$application->shop_name}” already exists. Reject this one or ask the applicant to apply again with another name.");
        }

        $vendor = Vendor::create([
            'name' => $application->shop_name,
            'tagline' => $application->tagline,
            'location' => $application->location,
            'campus_location_id' => $application->campus_location_id,
            'is_open' => true,
        ]);

        $user->forceFill(['role' => 'shop', 'vendor_id' => $vendor->id])->save();
        $application->update(['status' => 'approved', 'reviewed_at' => now()]);

        return back()->with('success', "{$application->shop_name} is approved. {$user->name} now has a shop account.");
    }

    public function reject(ShopApplication $application)
    {
        abort_unless($application->status === 'pending', 404);
        $application->update(['status' => 'rejected', 'reviewed_at' => now()]);

        return back()->with('success', "The application for {$application->shop_name} was rejected.");
    }
}
