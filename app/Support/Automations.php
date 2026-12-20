<?php

namespace App\Support;

/**
 * Every customer and seller automation the admin can switch on or off
 * (Admin -> Business Settings -> Automations). Stored in generate_settings.automation_settings;
 * a type never saved counts as on.
 */
class Automations
{
    /** @return array<string, array<string, array{label: string, note: string}>> group => type => info */
    public static function groups(): array
    {
        return [
            'customer' => [
                'cart_reminder' => [
                    'label' => 'Cart reminder',
                    'note' => 'Reminds customers of items left in the cart for 24 hours.',
                ],
                'back_in_stock' => [
                    'label' => 'Back in stock',
                    'note' => 'Tells customers who asked when an out-of-stock product is available again.',
                ],
                'price_drop' => [
                    'label' => 'Price drop',
                    'note' => 'Tells customers when a product they favorited gets at least 5% cheaper.',
                ],
                'review_request' => [
                    'label' => 'Review request',
                    'note' => 'Asks customers for a review 1-2 days after delivery.',
                ],
            ],
            'seller' => [
                WhatsAppTemplates::SELLER_LOW_STOCK => [
                    'label' => 'Low stock',
                    'note' => 'Daily list of products running out, with the days of stock left.',
                ],
                WhatsAppTemplates::SELLER_SALE_STATUS => [
                    'label' => 'Sale started / ended',
                    'note' => 'When a flash sale with the shop\'s products or a shop coupon starts or ends.',
                ],
                WhatsAppTemplates::SELLER_SUBSCRIPTION_REMINDER => [
                    'label' => 'Subscription reminder',
                    'note' => 'Before the shop subscription ends or its sales run out.',
                ],
                WhatsAppTemplates::SELLER_WEEKLY_REPORT => [
                    'label' => 'Weekly report',
                    'note' => 'Saturday summary: sales, orders, returns, best sellers, stock.',
                ],
                'seller_ai_product_content' => [
                    'label' => 'AI: fill translation, SEO and category',
                    'note' => 'A button on the seller\'s product form that uses OpenAI (paid) to fill the 2nd-language fields, SEO fields and category from the name, descriptions and main image. The seller checks before saving. Off by default.',
                ],
                'seller_ai_chat_reply' => [
                    'label' => 'AI: chat reply suggestions',
                    'note' => 'In the seller\'s customer chat, suggests up to 3 replies using the product\'s price and stock and the customer\'s order (OpenAI, paid). The seller picks, edits and sends. Off by default.',
                ],
            ],
            'rider' => [
                'rider_auto_assign' => [
                    'label' => 'Auto-assign orders to riders',
                    'note' => 'When the shop marks an order Pickup (ready), offer it to the nearest free rider; if the rider does not accept in time, try the next one. Off by default.',
                ],
                WhatsAppTemplates::RIDER_CASH_REMINDER => [
                    'label' => 'Cash deposit reminder',
                    'note' => 'Reminds riders to deposit cash when it nears or passes the limit below; tells the admin when a rider stays over it.',
                ],
                WhatsAppTemplates::RIDER_DEPOSIT_STATUS => [
                    'label' => 'Cash deposit approved / rejected',
                    'note' => 'WhatsApp to the rider when a cash deposit is reviewed (the app notification is always sent).',
                ],
                WhatsAppTemplates::RIDER_WITHDRAW_STATUS => [
                    'label' => 'Withdraw approved / rejected',
                    'note' => 'WhatsApp to the rider when a withdraw request is reviewed (the app notification is always sent).',
                ],
            ],
            'admin' => [
                WhatsAppTemplates::ADMIN_DAILY_SUMMARY => [
                    'label' => 'Morning summary',
                    'note' => 'Every morning at 8: yesterday\'s sales and orders, new sellers, stuck and suspicious orders, pending approvals. In the panel and on WhatsApp to the root account\'s phone.',
                ],
                'admin_stuck_orders' => [
                    'label' => 'Stuck order alert',
                    'note' => 'An order that has stayed in one status too long (time below) is flagged to the admin and its shop.',
                ],
                'admin_auto_cancel_unpaid' => [
                    'label' => 'Cancel unpaid online orders',
                    'note' => 'Online-payment orders still unpaid after the time below are cancelled and their stock is put back. If a payment arrives later, the admin is told. Off by default.',
                ],
                'admin_order_risk' => [
                    'label' => 'Flag suspicious orders',
                    'note' => 'Marks repeated orders and risky cash-on-delivery orders (new account with a big order, many open or failed orders) for a check before shipping.',
                ],
                'admin_seller_health' => [
                    'label' => 'Seller health check',
                    'note' => 'Every Monday: shops with too many cancellations, returns or late deliveries in the last 30 days are flagged.',
                ],
                'admin_ai_product_review' => [
                    'label' => 'AI check before product approval',
                    'note' => 'Uses OpenAI (paid, the key in AI Prompt settings) to read new seller products: prohibited items, misleading or poor listings, wrong price. Shows OK / Check / Reject suggested on the approval list. You still approve. Off by default.',
                ],
                'admin_ai_ticket_assist' => [
                    'label' => 'AI help for support tickets',
                    'note' => 'Uses OpenAI (paid) to sort each new ticket (issue type, urgency, summary), hand it to the support employee with the fewest open tickets, and draft a reply you can edit and send. Never replies on its own. Off by default.',
                ],
            ],
        ];
    }

    /**
     * Numbers the admin can tune, shown under their group.
     *
     * @return array<string, array{group: string, label: string, note: string, default: int, min: int, max: int, suffix: string}>
     */
    public static function values(): array
    {
        return [
            'rider_cash_limit' => [
                'group' => 'rider',
                'label' => 'Cash limit per rider',
                'note' => 'Most cash a rider should hold before depositing. 0 turns cash reminders off.',
                'default' => 5000, 'min' => 0, 'max' => 10000000, 'suffix' => 'currency',
            ],
            'rider_cash_warn_percent' => [
                'group' => 'rider',
                'label' => 'Early reminder at',
                'note' => 'Remind the rider once cash reaches this share of the limit.',
                'default' => 80, 'min' => 10, 'max' => 100, 'suffix' => '%',
            ],
            'rider_cash_admin_after_days' => [
                'group' => 'rider',
                'label' => 'Tell the admin after',
                'note' => 'Days a rider can stay over the limit before the admin is told.',
                'default' => 3, 'min' => 1, 'max' => 60, 'suffix' => 'days',
            ],
            'rider_assign_radius_km' => [
                'group' => 'rider',
                'label' => 'Auto-assign: search radius',
                'note' => 'Only riders this close to the shop are offered the order.',
                'default' => 5, 'min' => 1, 'max' => 100, 'suffix' => 'km',
            ],
            'rider_accept_minutes' => [
                'group' => 'rider',
                'label' => 'Auto-assign: time to accept',
                'note' => 'After this, the order goes to the next nearest rider.',
                'default' => 3, 'min' => 1, 'max' => 30, 'suffix' => 'minutes',
            ],
            'rider_assign_max_tries' => [
                'group' => 'rider',
                'label' => 'Auto-assign: riders to try',
                'note' => 'After this many riders say no or do not answer, the admin assigns by hand.',
                'default' => 3, 'min' => 1, 'max' => 10, 'suffix' => 'riders',
            ],
            'rider_max_active_orders' => [
                'group' => 'rider',
                'label' => 'Auto-assign: orders per rider',
                'note' => 'A rider with this many unfinished orders is not offered more.',
                'default' => 1, 'min' => 1, 'max' => 10, 'suffix' => 'orders',
            ],
            'admin_stuck_hours' => [
                'group' => 'admin',
                'label' => 'Stuck after',
                'note' => 'Hours an order can stay in one status (before delivery) before it is flagged.',
                'default' => 24, 'min' => 1, 'max' => 720, 'suffix' => 'hours',
            ],
            'admin_unpaid_cancel_minutes' => [
                'group' => 'admin',
                'label' => 'Cancel unpaid after',
                'note' => 'Minutes an online-payment order may stay unpaid. Keep it longer than your payment gateway\'s own time-out.',
                'default' => 60, 'min' => 15, 'max' => 10080, 'suffix' => 'minutes',
            ],
            'admin_risk_large_cod' => [
                'group' => 'admin',
                'label' => 'Big cash order',
                'note' => 'A cash-on-delivery order this large from an account under a day old is flagged.',
                'default' => 5000, 'min' => 0, 'max' => 10000000, 'suffix' => 'currency',
            ],
            'admin_seller_cancel_rate' => [
                'group' => 'admin',
                'label' => 'Seller: cancelled orders',
                'note' => 'Share of a shop\'s orders cancelled in 30 days before it is flagged.',
                'default' => 20, 'min' => 1, 'max' => 100, 'suffix' => '%',
            ],
            'admin_seller_return_rate' => [
                'group' => 'admin',
                'label' => 'Seller: returns',
                'note' => 'Share of delivered orders returned in 30 days before the shop is flagged.',
                'default' => 15, 'min' => 1, 'max' => 100, 'suffix' => '%',
            ],
            'admin_seller_late_days' => [
                'group' => 'admin',
                'label' => 'Seller: late after',
                'note' => 'Days from order to delivery that count as late; a shop with over 30% late is flagged.',
                'default' => 5, 'min' => 1, 'max' => 60, 'suffix' => 'days',
            ],
            'rider_location_fresh_minutes' => [
                'group' => 'rider',
                'label' => 'Auto-assign: location age',
                'note' => 'Riders whose app has not sent a location for this long are skipped.',
                'default' => 10, 'min' => 1, 'max' => 240, 'suffix' => 'minutes',
            ],
        ];
    }

    /**
     * Words the admin can set, shown under their group.
     *
     * @return array<string, array{group: string, label: string, note: string, default: string}>
     */
    public static function texts(): array
    {
        return [
            'ai_second_language' => [
                'group' => 'admin',
                'label' => 'AI: second language',
                'note' => 'Language the seller\'s "Fill with AI" button translates into (the "2nd Language" fields on the product form), e.g. Bangla or Arabic.',
                'default' => 'Arabic',
            ],
        ];
    }

    public static function text(string $key): string
    {
        $saved = trim((string) data_get(generaleSetting('setting')?->automation_settings, 'texts.'.$key, ''));

        return $saved !== '' ? mb_substr($saved, 0, 60) : self::texts()[$key]['default'];
    }

    public static function value(string $key): int
    {
        $spec = self::values()[$key];
        $saved = data_get(generaleSetting('setting')?->automation_settings, 'values.'.$key);

        return $saved === null ? $spec['default'] : max($spec['min'], min($spec['max'], (int) $saved));
    }

    /** @return array<int, string> */
    public static function types(): array
    {
        return array_merge(...array_map('array_keys', array_values(self::groups())));
    }

    /**
     * Offers and reminders: on WhatsApp these need the customer's prior consent and an
     * opt-out link. Back in stock is not here: the customer asked for it on the product page.
     */
    public const MARKETING = ['cart_reminder', 'price_drop', 'review_request'];

    public static function isMarketing(string $type): bool
    {
        return in_array($type, self::MARKETING, true);
    }

    /** Features that change how orders flow start switched off; the admin turns them on. */
    public const OFF_BY_DEFAULT = ['rider_auto_assign', 'admin_auto_cancel_unpaid', 'admin_ai_product_review', 'admin_ai_ticket_assist', 'seller_ai_product_content', 'seller_ai_chat_reply'];

    public static function enabled(string $type): bool
    {
        return (bool) data_get(generaleSetting('setting')?->automation_settings, $type, ! in_array($type, self::OFF_BY_DEFAULT, true));
    }
}
