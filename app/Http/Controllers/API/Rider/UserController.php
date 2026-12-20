<?php

namespace App\Http\Controllers\API\Rider;

use App\Enums\PaymentMethod;
use App\Http\Requests\RiderRequest;
use App\Events\RiderLocationUpdated;
use App\Http\Controllers\Controller;
use App\Repositories\UserRepository;
use App\Http\Resources\RiderUserResource;
use App\Http\Requests\DriverLocationRequest;
use App\Http\Resources\DriverLocationResource;
use App\Models\DriverLocation;
use Illuminate\Http\Request;

class UserController extends Controller
{
    /**
     * show user details.
     */
    public function show()
    {
        $user = auth()->user();

        $currentMonthDelivered = $user->driver->driverOrders()
            ->whereYear('created_at', date('Y'))
            ->whereMonth('created_at', date('m'))
            ->where('is_completed', true)->count();

        $currentMonthCashCollected = $user->driver->driverOrders()
            ->whereYear('created_at', date('Y'))
            ->whereMonth('created_at', date('m'))
            ->where('is_completed', true)
            ->whereHas('order', function ($query) {
                return $query->where('payment_method', PaymentMethod::CASH->value);
            })
            ->with('order')->get()->sum('order.payable_amount');

        return $this->json('user details', [
            'user' => RiderUserResource::make($user),
            'curren_month_deliverd' => $currentMonthDelivered,
            'current_month_cash_collected' => $currentMonthCashCollected,
        ]);
    }

    /**
     * update profile.
     */
    public function update(RiderRequest $request)
    {
        $user = UserRepository::updateByRequest($request, auth()->user());

        $user->refresh();

        return $this->json('Profile is updated successfully', [
            'user' => RiderUserResource::make($user),
        ]);
    }

    public function locationUpdate(DriverLocationRequest $request)
    {
        $user = UserRepository::locationByRequest($request, auth()->user());

        $location = $user->driver->driverLocation;

        event(new RiderLocationUpdated($user->driver->id,DriverLocationResource::make($location)));

        return $this->json('Location is updated successfully', [
            'location' => DriverLocationResource::make($user->driver->driverLocation),
        ]);
    }

    /**
     * The rider goes online or offline. Offline riders are not offered auto-assigned orders;
     * orders they already hold are not affected.
     */
    public function onlineStatus(Request $request)
    {
        $request->validate(['online' => 'required|boolean']);

        $location = DriverLocation::updateOrCreate(
            ['driver_id' => auth()->user()->driver->id],
            ['status' => $request->boolean('online')]
        );

        return $this->json($location->status ? __('You are online') : __('You are offline'), [
            'online' => (bool) $location->status,
        ]);
    }
}
