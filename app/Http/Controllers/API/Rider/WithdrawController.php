<?php

namespace App\Http\Controllers\API\Rider;

use App\Events\AdminProductRequestEvent;
use App\Http\Controllers\Controller;
use App\Models\GeneraleSetting;
use App\Models\Withdraw;
use App\Repositories\DriverRepository;
use App\Repositories\NotificationRepository;
use Illuminate\Http\Request;

/**
 * Withdraw requests from the rider app. A rider withdraw belongs to the rider's
 * user (shop_id is null) and is approved or denied from Admin -> Withdraws,
 * which then debits the rider's wallet.
 */
class WithdrawController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();
        $settings = GeneraleSetting::first();

        $withdraws = $user->withdraws()->latest('id')->paginate($request->integer('per_page', 15));

        return $this->json('rider withdraws', [
            'summary' => $this->summary($user),
            'limits' => [
                'min' => (float) ($settings?->min_withdraw ?? 0),
                'max' => (float) ($settings?->max_withdraw ?? 0),
            ],
            'total' => $withdraws->total(),
            'withdraws' => collect($withdraws->items())->map(fn (Withdraw $w) => $this->present($w))->values(),
        ]);
    }

    public function store(Request $request)
    {
        $settings = GeneraleSetting::first();
        $min = (float) ($settings?->min_withdraw ?? 0);
        $max = (float) ($settings?->max_withdraw ?? 0);

        $data = $request->validate([
            'amount' => array_filter(['required', 'numeric', 'gt:0', $min > 0 ? "min:$min" : null, $max > 0 ? "max:$max" : null]),
            'withdraw_method' => ['required', 'string', 'max:100'],
            'account_number' => ['required', 'string', 'max:255'],
            'account_name' => ['nullable', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $user = auth()->user();

        // Same rule as seller withdraws: a new request only every N days while one is pending.
        $minDays = (int) ($settings?->withdraw_request ?? 0);
        $latestPending = $user->withdraws()->where('status', 'pending')->latest('id')->first();
        if ($latestPending && $minDays > 0 && $latestPending->created_at->diffInDays(now()) < $minDays) {
            return $this->json(__('You already have a pending withdraw request. Please wait for it to be processed.'), [], 422);
        }

        $summary = $this->summary($user);
        if ($data['amount'] > $summary['available']) {
            return $this->json(__('Insufficient balance. You can withdraw up to :amount.', ['amount' => showCurrency($summary['available'])]), [], 422);
        }

        $withdraw = $user->withdraws()->create([
            'shop_id' => null,
            'amount' => $data['amount'],
            'withdraw_method' => $data['withdraw_method'],
            'contact_number' => $data['account_number'],
            'name' => $data['account_name'] ?? $user->name,
            'reason' => $data['note'] ?? null,
            'status' => 'pending',
        ]);

        $title = 'Withdraw Request from rider '.$user->name;
        try {
            AdminProductRequestEvent::dispatch($title);
        } catch (\Throwable $th) {
        }

        NotificationRepository::storeByRequest((object) [
            'title' => $title,
            'content' => 'New withdraw request of '.showCurrency($withdraw->amount).' from rider '.$user->name.'.',
            'url' => '/admin/withdraw/'.$withdraw->id.'/show',
            'icon' => 'bi-wallet2',
            'type' => 'success',
            'withdraw_id' => $withdraw->id,
        ]);

        return $this->json(__('Withdraw request sent successfully'), [
            'withdraw' => $this->present($withdraw),
            'summary' => $this->summary($user),
        ]);
    }

    /** Wallet balance, how much of it can still be requested, and how much has been paid out. */
    private function summary($user): array
    {
        $balance = (float) (DriverRepository::getWallet($user->driver)->balance ?? 0);
        $pending = (float) $user->withdraws()->where('status', 'pending')->sum('amount');
        $withdrawn = (float) $user->withdraws()->where('status', 'approved')->sum('amount');

        return [
            'wallet_balance' => $balance,
            'pending' => $pending,
            'available' => max(0, round($balance - $pending, 2)),
            'withdrawn' => round($withdrawn, 2),
        ];
    }

    private function present(Withdraw $withdraw): array
    {
        return [
            'id' => $withdraw->id,
            'bill_no' => '#'.str_pad($withdraw->id, 6, '0', STR_PAD_LEFT),
            'amount' => (float) $withdraw->amount,
            'withdraw_method' => $withdraw->withdraw_method,
            'account_number' => $withdraw->contact_number,
            'account_name' => $withdraw->name,
            'status' => $withdraw->status,
            'reason' => $withdraw->reason,
            'created_at' => $withdraw->created_at?->format('d F, Y'),
        ];
    }
}
