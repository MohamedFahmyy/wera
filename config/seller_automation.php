<?php

/*
| Tuning for seller automations. Switching them on/off is done by the admin
| (Admin -> Business Settings -> Automations) and by each seller for their own shop.
*/

return [
    // A product is "slow" when it has stock but sold at most this many units in the window.
    'slow_moving' => [
        'days' => (int) env('SELLER_SLOW_MOVING_DAYS', 30),
        'max_sold' => (int) env('SELLER_SLOW_MOVING_MAX_SOLD', 0),
    ],

    // Days of sales history used to estimate "days of stock left".
    'forecast_days' => (int) env('SELLER_FORECAST_DAYS', 30),

    // Also warn when a product will run out within this many days, even above the low-stock quantity.
    'warn_days_left' => (int) env('SELLER_WARN_DAYS_LEFT', 7),
];
