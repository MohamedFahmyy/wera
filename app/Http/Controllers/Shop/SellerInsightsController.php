<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Services\StockInsights;
use App\Support\WhatsAppTemplates;
use Illuminate\Http\Request;

class SellerInsightsController extends Controller
{
    /** Window lengths the seller can pick on the slow-selling page. */
    private const WINDOWS = [30, 60, 90];

    /** Products with stock that are not selling: candidates for a discount, a coupon or removal. */
    public function slowMoving(Request $request)
    {
        $shop = generaleSetting('shop');
        $days = in_array((int) $request->days, self::WINDOWS, true) ? (int) $request->days : (int) config('seller_automation.slow_moving.days', 30);

        $products = StockInsights::slowMovingQuery($shop, $days)->paginate(20)->withQueryString();
        $lowStock = StockInsights::lowStock($shop);

        return view('shop.insights.slow-moving', [
            'products' => $products,
            'days' => $days,
            'windows' => self::WINDOWS,
            'lowStock' => $lowStock,
        ]);
    }

    /** The seller's own on/off switches for automated messages. */
    public function automationSettings()
    {
        $shop = generaleSetting('shop');

        return view('shop.insights.automation', [
            'shop' => $shop,
            'types' => self::automationTypes(),
        ]);
    }

    public function updateAutomationSettings(Request $request)
    {
        $shop = generaleSetting('shop');
        $enabled = (array) $request->input('enabled', []);

        $settings = [];
        foreach (array_keys(self::automationTypes()) as $type) {
            $settings[$type] = array_key_exists($type, $enabled);
        }

        $shop->update(['automation_settings' => $settings]);

        return back()->withSuccess(__('Automated message settings saved'));
    }

    /** @return array<string, array{label: string, note: string}> */
    private static function automationTypes(): array
    {
        $all = WhatsAppTemplates::all();

        return collect([
            WhatsAppTemplates::SELLER_LOW_STOCK,
            WhatsAppTemplates::SELLER_SALE_STATUS,
            WhatsAppTemplates::SELLER_SUBSCRIPTION_REMINDER,
            WhatsAppTemplates::SELLER_WEEKLY_REPORT,
        ])->mapWithKeys(fn ($type) => [$type => [
            'label' => $all[$type]['label'],
            'note' => $all[$type]['note'],
        ]])->all();
    }
}
