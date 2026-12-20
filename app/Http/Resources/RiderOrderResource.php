<?php

namespace App\Http\Resources;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use Illuminate\Support\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RiderOrderResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $isNormalOrder = $this->relationLoaded('order') && $this->order;
        $order = $isNormalOrder ? $this->order : $this->preOrder;
        if (!$order) {
            return [];
        }
        return [
            'id' => $order->id,
            'order_type' => $isNormalOrder ? 'order' : 'pre-order',
            'order_code' => '#' . ($order->prefix ?? '') . ($order->order_code ?? ''),
            'amount' => (float) ($order->payable_amount ?? 0),
            'order_status' => $order->order_status?->value,
            'payment_status' => $order->payment_status?->value,
            'payment_method' => $order->payment_method?->value == PaymentMethod::CASH->value ? 'Cash' : 'Online',
            // ISO 8601; the app groups its order history by day with these.
            'created_at' => $this->isoDate($order->created_at),
            'delivered_at' => $order->order_status?->value === OrderStatus::DELIVERED->value
                ? $this->isoDate($order->delivered_at)
                : null,
            // Set while an auto-assign offer waits for this rider's Accept / Reject; null otherwise.
            'offer' => $this->offerFor($isNormalOrder),
            'user' => [
                'name'  => $order->customer?->user?->name,
                'phone' => $order->customer?->user?->phone,
                // For the map pin; the app shows initials when this is the default image.
                'profile_photo' => $order->customer?->user?->thumbnail,
                'address' => $order->address ? AddressResource::make($order->address) : [],
            ],
            'shop' => [
                'name'      => $order->shop?->name,
                'logo'      => $order->shop?->logo,
                'phone'     => $order->shop?->user?->phone,
                'address'   => $order->shop?->address,
                'latitude'  => $order->shop?->latitude,
                'longitude' => $order->shop?->longitude
            ]
        ];
    }

    private function offerFor(bool $isNormalOrder): ?array
    {
        if (! $isNormalOrder || $this->is_accept || ! $this->relationLoaded('pendingOffer')) {
            return null;
        }
        $offer = $this->pendingOffer;

        return $offer && (int) $offer->driver_id === (int) $this->driver_id ? $offer->toOfferPayload() : null;
    }

    private function isoDate($value): ?string
    {
        if (! $value) {
            return null;
        }

        try {
            return Carbon::parse($value)->toIso8601String();
        } catch (\Throwable) {
            return null;
        }
    }
}
