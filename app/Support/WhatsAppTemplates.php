<?php

namespace App\Support;

/**
 * Every message the system can send over WhatsApp, grouped by who receives it.
 * In official mode the admin maps each kind to an approved WA-SendPilot template;
 * the same template may be reused for several kinds. Variables are positional
 * ({{1}}, {{2}}, ...).
 */
class WhatsAppTemplates
{
    /** One template for every OTP: registration, account verification and forgot password. */
    public const OTP = 'otp';

    public const ACCOUNT_CREATED = 'account_created';

    public const ORDER_PLACED = 'order_placed';

    public const ORDER_STATUS = 'order_status';

    public const CART_REMINDER = 'cart_reminder';

    public const BACK_IN_STOCK = 'back_in_stock';

    public const PRICE_DROP = 'price_drop';

    public const REVIEW_REQUEST = 'review_request';

    public const SELLER_ACCOUNT_CREATED = 'seller_account_created';

    public const SELLER_ACCOUNT_APPROVED = 'seller_account_approved';

    public const SELLER_NEW_ORDER = 'seller_new_order';

    public const SELLER_LOW_STOCK = 'seller_low_stock';

    public const SELLER_SALE_STATUS = 'seller_sale_status';

    public const SELLER_SUBSCRIPTION_REMINDER = 'seller_subscription_reminder';

    public const SELLER_WEEKLY_REPORT = 'seller_weekly_report';

    public const RIDER_ACCOUNT_CREATED = 'rider_account_created';

    public const RIDER_ACCOUNT_APPROVED = 'rider_account_approved';

    public const RIDER_NEW_DELIVERY = 'rider_new_delivery';

    public const RIDER_CASH_REMINDER = 'rider_cash_reminder';

    public const RIDER_DEPOSIT_STATUS = 'rider_deposit_status';

    public const RIDER_WITHDRAW_STATUS = 'rider_withdraw_status';

    public const ADMIN_DAILY_SUMMARY = 'admin_daily_summary';

    public const GROUP_GENERAL = 'general';

    public const GROUP_CUSTOMER = 'customer';

    public const GROUP_SELLER = 'seller';

    public const GROUP_RIDER = 'rider';

    public const GROUP_ADMIN = 'admin';

    /**
     * Messages by group. `toggle` is false for the OTP: the code is always sent
     * once WhatsApp is chosen in Manage Verification.
     *
     * @return array<string, array{label: string, note: string, messages: array<string, array{label: string, note: string, toggle: bool, variables: array<int, string>}>}>
     */
    public static function groups(): array
    {
        return [
            self::GROUP_GENERAL => [
                'label' => 'General',
                'note' => 'Sent to everyone who verifies a phone number.',
                'messages' => [
                    self::OTP => [
                        'label' => 'OTP verification',
                        'note' => 'Sign-up, account verification and password reset codes.',
                        'toggle' => false,
                        'variables' => ['{{1}} = OTP code'],
                    ],
                ],
            ],
            self::GROUP_CUSTOMER => [
                'label' => 'Customer',
                'note' => 'Messages sent to customers.',
                'messages' => [
                    self::ACCOUNT_CREATED => [
                        'label' => 'Account created',
                        'note' => 'Welcome message after sign-up.',
                        'toggle' => true,
                        'variables' => ['{{1}} = customer name'],
                    ],
                    self::ORDER_PLACED => [
                        'label' => 'Order placed',
                        'note' => 'Confirmation when an order is placed.',
                        'toggle' => true,
                        'variables' => ['{{1}} = customer name', '{{2}} = order code', '{{3}} = total amount'],
                    ],
                    self::ORDER_STATUS => [
                        'label' => 'Order status',
                        'note' => 'Update each time the order status changes.',
                        'toggle' => true,
                        'variables' => ['{{1}} = customer name', '{{2}} = order code', '{{3}} = order status'],
                    ],
                    self::CART_REMINDER => [
                        'label' => 'Cart reminder',
                        'note' => 'Reminds a customer of items left in the cart for 24 hours.',
                        'toggle' => true,
                        'variables' => ['{{1}} = customer name', '{{2}} = number of items', '{{3}} = cart total', '{{4}} = cart link'],
                    ],
                    self::BACK_IN_STOCK => [
                        'label' => 'Back in stock',
                        'note' => 'A product the customer asked about is available again.',
                        'toggle' => true,
                        'variables' => ['{{1}} = customer name', '{{2}} = product name'],
                    ],
                    self::PRICE_DROP => [
                        'label' => 'Price drop',
                        'note' => 'The price of a favorite product went down.',
                        'toggle' => true,
                        'variables' => ['{{1}} = customer name', '{{2}} = product name', '{{3}} = new price'],
                    ],
                    self::REVIEW_REQUEST => [
                        'label' => 'Review request',
                        'note' => 'Asks for a review 1-2 days after delivery.',
                        'toggle' => true,
                        'variables' => ['{{1}} = customer name', '{{2}} = product name'],
                    ],
                ],
            ],
            self::GROUP_SELLER => [
                'label' => 'Seller',
                'note' => 'Messages sent to shop owners.',
                'messages' => [
                    self::SELLER_ACCOUNT_CREATED => [
                        'label' => 'Account created',
                        'note' => 'After a seller registers a shop. The account waits for review.',
                        'toggle' => true,
                        'variables' => ['{{1}} = seller name', '{{2}} = shop name'],
                    ],
                    self::SELLER_ACCOUNT_APPROVED => [
                        'label' => 'Account approved',
                        'note' => 'When the admin activates the shop.',
                        'toggle' => true,
                        'variables' => ['{{1}} = seller name', '{{2}} = shop name'],
                    ],
                    self::SELLER_NEW_ORDER => [
                        'label' => 'New order',
                        'note' => 'When a customer places an order in the shop.',
                        'toggle' => true,
                        'variables' => ['{{1}} = shop name', '{{2}} = order code', '{{3}} = total amount'],
                    ],
                    self::SELLER_LOW_STOCK => [
                        'label' => 'Low stock',
                        'note' => 'Daily list of products running out, with the days of stock left.',
                        'toggle' => true,
                        'variables' => ['{{1}} = shop name', '{{2}} = number of products', '{{3}} = products and days left'],
                    ],
                    self::SELLER_SALE_STATUS => [
                        'label' => 'Sale started / ended',
                        'note' => 'When a flash sale with the shop\'s products or a shop coupon starts or ends.',
                        'toggle' => true,
                        'variables' => ['{{1}} = shop name', '{{2}} = sale or coupon', '{{3}} = started / ended'],
                    ],
                    self::SELLER_SUBSCRIPTION_REMINDER => [
                        'label' => 'Subscription reminder',
                        'note' => 'Before the shop subscription ends or its sales run out.',
                        'toggle' => true,
                        'variables' => ['{{1}} = shop name', '{{2}} = what is running out', '{{3}} = end date'],
                    ],
                    self::SELLER_WEEKLY_REPORT => [
                        'label' => 'Weekly report',
                        'note' => 'Saturday summary: sales, orders, returns, best sellers, stock.',
                        'toggle' => true,
                        'variables' => ['{{1}} = shop name', '{{2}} = sales (and change)', '{{3}} = orders', '{{4}} = returns', '{{5}} = best sellers'],
                    ],
                ],
            ],
            self::GROUP_RIDER => [
                'label' => 'Rider',
                'note' => 'Messages sent to delivery riders.',
                'messages' => [
                    self::RIDER_ACCOUNT_CREATED => [
                        'label' => 'Account created',
                        'note' => 'After a rider registers. The account waits for review.',
                        'toggle' => true,
                        'variables' => ['{{1}} = rider name'],
                    ],
                    self::RIDER_ACCOUNT_APPROVED => [
                        'label' => 'Account approved',
                        'note' => 'When the admin activates the rider.',
                        'toggle' => true,
                        'variables' => ['{{1}} = rider name'],
                    ],
                    self::RIDER_NEW_DELIVERY => [
                        'label' => 'New delivery',
                        'note' => 'When an order is assigned to the rider.',
                        'toggle' => true,
                        'variables' => ['{{1}} = rider name', '{{2}} = order code', '{{3}} = shop name'],
                    ],
                    self::RIDER_CASH_REMINDER => [
                        'label' => 'Cash deposit reminder',
                        'note' => 'When the cash a rider holds nears or passes the limit.',
                        'toggle' => true,
                        'variables' => ['{{1}} = rider name', '{{2}} = cash in hand', '{{3}} = cash limit'],
                    ],
                    self::RIDER_DEPOSIT_STATUS => [
                        'label' => 'Cash deposit approved / rejected',
                        'note' => 'When the admin reviews a cash deposit.',
                        'toggle' => true,
                        'variables' => ['{{1}} = rider name', '{{2}} = amount', '{{3}} = approved / rejected (and reason)'],
                    ],
                    self::RIDER_WITHDRAW_STATUS => [
                        'label' => 'Withdraw approved / rejected',
                        'note' => 'When the admin reviews a withdraw request.',
                        'toggle' => true,
                        'variables' => ['{{1}} = rider name', '{{2}} = amount', '{{3}} = approved / rejected (and reason)'],
                    ],
                ],
            ],
            self::GROUP_ADMIN => [
                'label' => 'Admin',
                'note' => 'Messages sent to the admin (the root account\'s phone).',
                'messages' => [
                    self::ADMIN_DAILY_SUMMARY => [
                        'label' => 'Morning summary',
                        'note' => 'Every morning: yesterday\'s sales and orders, new sellers and what needs attention.',
                        'toggle' => true,
                        'variables' => ['{{1}} = date', '{{2}} = sales and orders', '{{3}} = new sellers and customers', '{{4}} = needs attention'],
                    ],
                ],
            ],
        ];
    }

    /**
     * Every message, keyed by kind.
     *
     * @return array<string, array{label: string, note: string, toggle: bool, variables: array<int, string>}>
     */
    public static function all(): array
    {
        $all = [];
        foreach (self::groups() as $group) {
            $all += $group['messages'];
        }

        return $all;
    }

    public static function keys(): array
    {
        return array_keys(self::all());
    }

    /** Kinds the admin can switch off. */
    public static function toggleable(): array
    {
        return array_keys(array_filter(self::all(), fn ($m) => $m['toggle']));
    }
}
