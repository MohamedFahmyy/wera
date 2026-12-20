<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\CourierTracking;
use App\Models\Driver;
use App\Models\DriverOrder;
use App\Models\Notification as AppNotification;
use App\Models\Order;
use App\Models\RiderAssignmentAttempt;
use App\Repositories\DriverRepository;
use App\Support\Automations;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Offers an order to the nearest free rider when the shop marks it Pickup (ready).
 *
 *  1. Candidates: active riders whose app sent a location recently, with fewer than the
 *     allowed unfinished orders, under the cash limit, within the radius of the shop,
 *     and not already offered this order. Nearest first (straight-line distance).
 *  2. The order is assigned to that rider unaccepted (the normal assignment: app list,
 *     push, WhatsApp) and the rider has N minutes to accept.
 *  3. Reject or no answer in time: the assignment is removed and the next rider is offered.
 *  4. After the allowed number of riders, or when nobody is near, the admin is told.
 *
 * Every offer is recorded in rider_assignment_attempts (shown on the admin order page).
 */
class RiderAutoAssigner
{
    /** Order status that starts auto-assign: the shop marks the order ready for pickup. */
    public const TRIGGER_STATUS = OrderStatus::PICKUP;

    public static function start(Order $order): void
    {
        try {
            if (! Automations::enabled('rider_auto_assign') || ($reason = self::skipReason($order))) {
                if (isset($reason)) {
                    Log::info('Rider auto-assign skipped.', ['order_id' => $order->id, 'reason' => $reason]);
                }

                return;
            }

            self::offerNext($order);
        } catch (\Throwable $e) {
            // Auto-assign must never break the status change that triggered it; the admin can still assign by hand.
            Log::error('Rider auto-assign failed: '.$e->getMessage(), ['order_id' => $order->id]);
        }
    }

    /** Why this order must not be auto-assigned, or null when it can be. */
    public static function skipReason(Order $order): ?string
    {
        $status = $order->getAttributes()['order_status'] ?? null;

        return match (true) {
            in_array($status, [OrderStatus::CANCELLED->value, OrderStatus::DELIVERED->value], true) => 'finished',
            (bool) $order->pos_order => 'pos order',
            ! $order->address_id => 'no delivery address',
            DriverOrder::where('order_id', $order->id)->exists() => 'rider already assigned',
            RiderAssignmentAttempt::where('order_id', $order->id)->where('status', 'offered')->exists() => 'offer pending',
            CourierTracking::where('order_id', $order->id)->exists() => 'sent with a courier',
            $order->products()->where('is_digital', true)->exists() => 'digital products',
            default => null,
        };
    }

    /**
     * Offer the order to the next nearest rider, or hand it to the admin. The choice and the
     * assignment row are saved under a lock on the order; the rider is told (push, WhatsApp)
     * and the admin notified only after the lock is released.
     */
    public static function offerNext(Order $order): ?RiderAssignmentAttempt
    {
        $outcome = DB::transaction(function () use ($order) {
            // One offer at a time per order, even if two expiries run together.
            $order = Order::whereKey($order->id)->lockForUpdate()->first();
            if (! $order || RiderAssignmentAttempt::where('order_id', $order->id)->where('status', 'offered')->exists()) {
                return null;
            }

            $tried = RiderAssignmentAttempt::where('order_id', $order->id)->whereNotNull('driver_id')->pluck('driver_id')->all();
            if (count($tried) >= Automations::value('rider_assign_max_tries')) {
                return ['order' => $order, 'give_up' => __('No rider accepted after :count tries.', ['count' => count($tried)])];
            }

            $candidate = self::candidates($order, $tried)->first();
            if (! $candidate) {
                return ['order' => $order, 'give_up' => $tried
                    ? __('No other free rider nearby.')
                    : __('No free rider within :km km of the shop.', ['km' => Automations::value('rider_assign_radius_km')])];
            }

            /** @var Driver $driver */
            $driver = $candidate['driver'];
            DriverRepository::createAssignment($order, $driver);

            $attempt = RiderAssignmentAttempt::create([
                'order_id' => $order->id,
                'driver_id' => $driver->id,
                'status' => 'offered',
                'distance_km' => $candidate['distance_km'],
                'expires_at' => now()->addMinutes(Automations::value('rider_accept_minutes')),
            ]);

            return ['order' => $order, 'driver' => $driver, 'attempt' => $attempt];
        });

        if (! $outcome) {
            return null;
        }

        if (isset($outcome['give_up'])) {
            self::giveUp($outcome['order'], $outcome['give_up']);

            return null;
        }

        // Outside the lock: a slow push or WhatsApp call must not hold the order row.
        try {
            DriverRepository::notifyAssigned($outcome['order'], $outcome['driver']);
        } catch (\Throwable $e) {
            Log::warning('Rider offer notification failed: '.$e->getMessage(), ['order_id' => $outcome['order']->id]);
        }

        return $outcome['attempt'];
    }

    /**
     * Free riders near the shop, nearest first.
     *
     * @param  array<int, int>  $exclude  driver ids already offered this order
     * @return Collection<int, array{driver: Driver, distance_km: float}>
     */
    public static function candidates(Order $order, array $exclude = []): Collection
    {
        [$lat, $lng] = self::pickupPoint($order);
        if ($lat === null) {
            return collect();
        }

        $radius = Automations::value('rider_assign_radius_km');
        $maxActive = Automations::value('rider_max_active_orders');
        $cashLimit = Automations::value('rider_cash_limit');
        $freshSince = now()->subMinutes(Automations::value('rider_location_fresh_minutes'));

        // A box around the shop narrows the riders in SQL; the exact distance is checked below.
        $dLat = $radius / 111.0;
        $dLng = $radius / max(1.0, 111.0 * cos(deg2rad($lat)));

        return Driver::query()
            ->whereNotIn('drivers.id', $exclude ?: [0])
            ->whereHas('user', fn ($q) => $q->where('is_active', true))
            ->whereHas('driverLocation', fn ($q) => $q->where('status', true)
                ->whereNotNull('latitude')->whereNotNull('longitude')
                ->where('updated_at', '>=', $freshSince)
                ->whereRaw('CAST(latitude AS DECIMAL(10,6)) BETWEEN ? AND ?', [$lat - $dLat, $lat + $dLat])
                ->whereRaw('CAST(longitude AS DECIMAL(10,6)) BETWEEN ? AND ?', [$lng - $dLng, $lng + $dLng]))
            ->with(['driverLocation', 'user'])
            ->withCount(['driverOrders as open_orders' => fn ($q) => $q->where('is_completed', false)])
            // Cash sent for approval is not in hand any more (same rule as Driver::claimableCashAmount, in one query).
            ->withSum(['cashSubmissions as pending_cash' => fn ($q) => $q->where('status', 'pending')], 'amount')
            ->get()
            ->filter(fn (Driver $d) => $d->open_orders < $maxActive)
            // Riders holding too much cash deposit it before taking more.
            ->filter(fn (Driver $d) => $cashLimit <= 0 || max(0, (float) $d->total_cash_collected - (float) $d->pending_cash) < $cashLimit)
            ->map(fn (Driver $d) => [
                'driver' => $d,
                'distance_km' => round(self::distanceKm($lat, $lng, (float) $d->driverLocation->latitude, (float) $d->driverLocation->longitude), 2),
            ])
            ->filter(fn ($c) => $c['distance_km'] <= $radius)
            ->sortBy('distance_km')
            ->values();
    }

    /** The rider accepted (button in the app, or simply moved the order on). */
    public static function accept(Order $order, Driver $driver): bool
    {
        return DB::transaction(function () use ($order, $driver) {
            // Locked so an expiry running at the same moment cannot pass the order on.
            $attempt = RiderAssignmentAttempt::where('order_id', $order->id)->where('driver_id', $driver->id)
                ->where('status', 'offered')->lockForUpdate()->first();
            if (! $attempt) {
                return false;
            }

            $attempt->update(['status' => 'accepted', 'responded_at' => now()]);
            DriverOrder::where('order_id', $order->id)->where('driver_id', $driver->id)->update(['is_accept' => true]);

            return true;
        });
    }

    /** The rider said no: free them and offer the next rider. */
    public static function reject(Order $order, Driver $driver, ?string $reason = null): bool
    {
        $withdrawn = DB::transaction(function () use ($order, $driver, $reason) {
            $attempt = RiderAssignmentAttempt::where('order_id', $order->id)->where('driver_id', $driver->id)
                ->where('status', 'offered')->lockForUpdate()->first();
            if (! $attempt) {
                return false;
            }
            self::withdraw($attempt, 'rejected', $reason);

            return true;
        });

        if ($withdrawn) {
            self::offerNext($order);
        }

        return $withdrawn;
    }

    /** Offers nobody answered in time move on to the next rider. Run every minute. */
    public static function expireOverdue(): int
    {
        $count = 0;

        // By id, not by offset: rows leave the "offered" set as they are handled, so offset pages would skip some.
        RiderAssignmentAttempt::where('status', 'offered')->where('expires_at', '<=', now())
            ->lazyById(100)
            ->each(function (RiderAssignmentAttempt $candidate) use (&$count) {
                $attempt = DB::transaction(function () use ($candidate) {
                    // Re-read under a lock: the rider may have accepted a moment ago.
                    $attempt = RiderAssignmentAttempt::whereKey($candidate->id)->where('status', 'offered')->lockForUpdate()->first();
                    if (! $attempt) {
                        return null;
                    }
                    self::withdraw($attempt, 'expired');

                    return $attempt;
                });

                if (! $attempt) {
                    return;
                }

                $attempt->load(['order', 'driver.user']);
                if ($attempt->driver?->user) {
                    AppNotification::create([
                        'title' => __('Order offer expired'),
                        'content' => __('The order was given to another rider because it was not accepted in time.'),
                        'type' => 'danger',
                        'user_id' => $attempt->driver->user_id,
                    ]);
                }

                if ($attempt->order) {
                    self::offerNext($attempt->order);
                }
                $count++;
            });

        return $count;
    }

    /** The admin assigned a rider by hand: drop any pending offer. */
    public static function cancelPending(Order $order): void
    {
        DB::transaction(function () use ($order) {
            RiderAssignmentAttempt::where('order_id', $order->id)->where('status', 'offered')->lockForUpdate()->get()
                ->each(fn ($attempt) => self::withdraw($attempt, 'cancelled', __('Assigned by the admin')));
        });
    }

    private static function withdraw(RiderAssignmentAttempt $attempt, string $status, ?string $note = null): void
    {
        // Only the unaccepted assignment made by this offer is removed.
        DriverOrder::where('order_id', $attempt->order_id)->where('driver_id', $attempt->driver_id)
            ->where('is_accept', false)->where('is_completed', false)->delete();

        $attempt->update(['status' => $status, 'note' => $note, 'responded_at' => now()]);
    }

    private static function giveUp(Order $order, string $why): void
    {
        RiderAssignmentAttempt::create(['order_id' => $order->id, 'status' => 'no_rider', 'note' => $why]);

        $code = '#'.($order->prefix ?? '').$order->order_code;

        // Admin notifications have no user and no shop (see Admin\NotificationController).
        AppNotification::create([
            'title' => __('Assign a rider by hand'),
            'content' => __('Order :code: :why', ['code' => $code, 'why' => $why]),
            'url' => route('admin.order.show', $order->id),
            'icon' => 'bi-bicycle',
            'type' => 'danger',
        ]);
    }

    /** @return array{0: ?float, 1: ?float} the shop's location (where the rider picks up) */
    private static function pickupPoint(Order $order): array
    {
        $shop = $order->shop;
        if ($shop && is_numeric($shop->latitude) && is_numeric($shop->longitude)) {
            return [(float) $shop->latitude, (float) $shop->longitude];
        }

        return [null, null];
    }

    /** Straight-line distance between two points on Earth (haversine), in km. */
    public static function distanceKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $r = 6371.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return 2 * $r * asin(min(1, sqrt($a)));
    }
}
