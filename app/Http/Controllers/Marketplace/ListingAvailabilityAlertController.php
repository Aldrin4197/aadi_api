<?php

namespace App\Http\Controllers\Marketplace;

use App\Http\Controllers\Controller;
use App\Services\ListingAvailability;
use App\Services\Marketplace;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ListingAvailabilityAlertController extends Controller
{
    public function store(Request $request, string $service, string $id, Marketplace $market)
    {
        DB::transaction(function () use ($request, $service, $id, $market) {
            $record = $market->model($service)::whereKey($id)->lockForUpdate()->firstOrFail();
            abort_unless($market->listingStatus($record, $service) === 'active', 404);
            abort_if($market->owns($request->user(), $record, $service), 403);
            if ($record->is_sample || app(ListingAvailability::class)->availableNow($record, $service)) {
                throw ValidationException::withMessages(['availability' => 'This listing is not eligible for an availability alert.']);
            }
            DB::table('listing_availability_alerts')->upsert([[
                'user_id' => $request->user()->id, 'service' => $service, 'listing_id' => $id,
                'created_at' => now(), 'updated_at' => now(),
            ]], ['user_id', 'service', 'listing_id'], ['updated_at']);
        });
        return back()->with('success', 'We will notify you when this listing is available.');
    }

    public function destroy(Request $request, string $service, string $id, Marketplace $market)
    {
        $market->model($service);
        DB::table('listing_availability_alerts')->where('user_id', $request->user()->id)
            ->where('service', $service)->where('listing_id', $id)->delete();
        return back()->with('success', 'Availability alert cancelled.');
    }
}
