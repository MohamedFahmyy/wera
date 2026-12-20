<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Shop;
use App\Models\User;
use App\Models\WhatsAppConfig;
use App\Support\WhatsAppTemplates;
use Illuminate\Support\Facades\Log;

/**
 * Customer, seller and rider messages over WhatsApp. The OTP is not sent from here
 * (see PhoneOtpSender); these follow only their own switches.
 *
 * A message goes out only when WhatsApp is connected (API key + instance ID),
 * its switch is on in Admin → WhatsApp, and the customer has a phone number.
 * On the web, sending happens after the response is returned, so a slow or
 * failing provider never delays or breaks sign-up, checkout or a status change.
 */
class WhatsAppNotifier
{
    public static function accountCreated(?User $user): void
    {
        if (! $user) {
            return;
        }

        $name = self::firstName($user);

        self::queue(
            WhatsAppTemplates::ACCOUNT_CREATED,
            $user->phone_code,
            $user->phone,
            [$name],
            __('Welcome to :app, :name! Your account has been created.', ['app' => self::appName(), 'name' => $name]),
        );
    }

    public static function orderPlaced(?Order $order): void
    {
        $user = $order?->customer?->user;
        if (! $user) {
            return;
        }

        $name = self::firstName($user);
        $code = self::orderCode($order);
        $total = showCurrency($order->payable_amount);

        self::queue(
            WhatsAppTemplates::ORDER_PLACED,
            $user->phone_code,
            $user->phone,
            [$name, $code, $total],
            __('Hi :name, your order :code has been placed. Total: :total. Thank you for shopping with :app.', [
                'name' => $name, 'code' => $code, 'total' => $total, 'app' => self::appName(),
            ]),
        );
    }

    public static function orderStatusChanged(?Order $order): void
    {
        $user = $order?->customer?->user;
        if (! $user) {
            return;
        }

        // Read the stored string: some modules write statuses the enum cast does not know.
        $status = (string) ($order->getAttributes()['order_status'] ?? '');
        if ($status === '') {
            return;
        }

        $name = self::firstName($user);
        $code = self::orderCode($order);
        $statusLabel = __(str_replace('_', ' ', $status));

        self::queue(
            WhatsAppTemplates::ORDER_STATUS,
            $user->phone_code,
            $user->phone,
            [$name, $code, $statusLabel],
            __('Hi :name, your order :code is now :status.', ['name' => $name, 'code' => $code, 'status' => $statusLabel]),
            // One message per status change, even when an order returns to a status it had before.
            'o'.$order->id.'-'.$status.'-'.($order->status_changed_at?->timestamp ?? time()),
        );
    }

    /** Marketing-style customer message (cart reminder, price drop ...) sent through the same switches and templates. */
    public static function customerMessage(?User $user, string $kind, array $variables, string $text, ?string $reference = null): bool
    {
        if (! $user) {
            return false;
        }

        return self::queue($kind, $user->phone_code, $user->phone, $variables, $text, $reference);
    }

    /** A seller registered a shop; it waits for the admin's review. */
    public static function sellerAccountCreated(?Shop $shop): void
    {
        $user = $shop?->user;
        if (! $user) {
            return;
        }

        $name = self::firstName($user);

        self::queue(
            WhatsAppTemplates::SELLER_ACCOUNT_CREATED,
            $user->phone_code,
            $user->phone,
            [$name, (string) $shop->name],
            __('Hi :name, your shop :shop has been registered on :app. Your account is under review and we will let you know once it is approved.', [
                'name' => $name, 'shop' => $shop->name, 'app' => self::appName(),
            ]),
        );
    }

    /** The admin activated the shop. */
    public static function sellerAccountApproved(?Shop $shop): void
    {
        $user = $shop?->user;
        if (! $user) {
            return;
        }

        $name = self::firstName($user);

        self::queue(
            WhatsAppTemplates::SELLER_ACCOUNT_APPROVED,
            $user->phone_code,
            $user->phone,
            [$name, (string) $shop->name],
            __('Hi :name, your shop :shop has been approved on :app. You can now sign in and start selling.', [
                'name' => $name, 'shop' => $shop->name, 'app' => self::appName(),
            ]),
        );
    }

    /** A customer placed an order in the shop. */
    public static function sellerNewOrder(?Order $order): void
    {
        $shop = $order?->shop;
        $user = $shop?->user;
        if (! $user) {
            return;
        }

        $code = self::orderCode($order);
        $total = showCurrency($order->payable_amount);

        self::queue(
            WhatsAppTemplates::SELLER_NEW_ORDER,
            $user->phone_code,
            $user->phone,
            [(string) $shop->name, $code, $total],
            __('New order for :shop: order :code, total :total. Please open the seller app to process it.', [
                'shop' => $shop->name, 'code' => $code, 'total' => $total,
            ]),
        );
    }

    /** A rider registered; the account waits for the admin's review. */
    public static function riderAccountCreated(?User $user): void
    {
        if (! $user) {
            return;
        }

        $name = self::firstName($user);

        self::queue(
            WhatsAppTemplates::RIDER_ACCOUNT_CREATED,
            $user->phone_code,
            $user->phone,
            [$name],
            __('Hi :name, your rider account on :app has been created. It is now under review and we will let you know once it is approved.', [
                'name' => $name, 'app' => self::appName(),
            ]),
        );
    }

    /** The admin activated the rider. */
    public static function riderAccountApproved(?User $user): void
    {
        if (! $user) {
            return;
        }

        $name = self::firstName($user);

        self::queue(
            WhatsAppTemplates::RIDER_ACCOUNT_APPROVED,
            $user->phone_code,
            $user->phone,
            [$name],
            __('Hi :name, your rider account on :app has been approved. You can now sign in to the rider app and start delivering.', [
                'name' => $name, 'app' => self::appName(),
            ]),
        );
    }

    /** An order was assigned to the rider. */
    public static function riderNewDelivery(?Order $order, ?User $rider): void
    {
        if (! $order) {
            return;
        }

        self::riderDelivery($rider, self::orderCode($order), $order->shop?->name);
    }

    /** A pre-order (PreOrder module) was assigned to the rider. */
    public static function riderNewPreOrderDelivery($preOrder, ?User $rider): void
    {
        if (! $preOrder) {
            return;
        }

        self::riderDelivery($rider, '#'.$preOrder->order_code, $preOrder->shop?->name);
    }

    private static function riderDelivery(?User $rider, string $code, ?string $shopName): void
    {
        if (! $rider) {
            return;
        }

        $name = self::firstName($rider);
        $shop = (string) ($shopName ?: self::appName());

        self::queue(
            WhatsAppTemplates::RIDER_NEW_DELIVERY,
            $rider->phone_code,
            $rider->phone,
            [$name, $code, $shop],
            __('Hi :name, order :code from :shop has been assigned to you. Please open the rider app to accept it.', [
                'name' => $name, 'code' => $code, 'shop' => $shop,
            ]),
        );
    }

    /**
     * Checks whether the message would go at all, then sends it after the response.
     *
     * @param  array<int, string>  $variables  positional values for the official template
     */
    private static function queue(string $kind, ?string $phoneCode, ?string $phone, array $variables, string $text, ?string $reference = null): bool
    {
        try {
            $config = WhatsAppConfig::current();

            if (! $config?->isUsable() || ! $config->messageEnabled($kind) || ! filled($phone)) {
                return false;
            }

            $send = function () use ($kind, $phoneCode, $phone, $variables, $text, $reference) {
                $service = new WaSendPilotService;

                if (! $service->sendMessage($kind, $phoneCode, (string) $phone, $variables, $text, $reference)) {
                    Log::warning('WhatsApp message not sent.', ['kind' => $kind, 'error' => $service->lastError]);

                    return false;
                }

                return true;
            };

            // Web requests send after the response so nobody waits on the provider; the
            // result is not known yet, so "true" there means "handed over for sending".
            // Console and queue workers have no response to wait for, and a long-running
            // worker would only run after-response callbacks when it exits, so send now
            // and report what the provider actually said.
            if (app()->runningInConsole()) {
                return $send();
            }

            dispatch($send)->afterResponse();

            return true;
        } catch (\Throwable $e) {
            // A notification must never break the action that triggered it.
            Log::error('WhatsApp customer message failed: '.$e->getMessage(), ['kind' => $kind]);

            return false;
        }
    }

    private static function firstName(User $user): string
    {
        $name = trim((string) $user->name);

        return $name !== '' ? $name : __('Customer');
    }

    private static function orderCode(Order $order): string
    {
        return '#'.($order->prefix ?? '').($order->order_code ?? $order->id);
    }

    private static function appName(): string
    {
        return (string) (generaleSetting('setting')?->name ?: config('app.name'));
    }
}
