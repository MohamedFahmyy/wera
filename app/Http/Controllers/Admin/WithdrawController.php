<?php

namespace App\Http\Controllers\Admin;

use App\Events\ProductApproveEvent;
use App\Http\Controllers\Controller;
use App\Models\Withdraw;
use App\Repositories\NotificationRepository;
use App\Services\NotificationServices;
use App\Repositories\WithdrawRepository;
use Illuminate\Http\Request;

class WithdrawController extends Controller
{
    /**
     * show withdraw
     */
    public function index()
    {
        $status = request('status');
        $withdraws = Withdraw::when($status, function ($query) use ($status) {
            return $query->where('status', $status);
        })->orderBy('id', 'desc')->paginate(20);

        return view('admin.withdraw.index', compact('withdraws'));
    }

    /**
     * show withdraw details
     */
    public function show(Withdraw $withdraw)
    {
        return view('admin.withdraw.show', compact('withdraw'));
    }

    /**
     * update withdraw request
     */
    public function update(Withdraw $withdraw, Request $request)
    {
        WithdrawRepository::updateWithdraw($withdraw, $request);

        $message = 'Withdraw request '.$withdraw->status;

        if ($withdraw->shop_id) {
            try {
                ProductApproveEvent::dispatch($message, $withdraw->shop_id);
            } catch (\Throwable $th) {
            }

            NotificationRepository::storeByRequest((object) [
                'title' => $message,
                'content' => 'Withdraw request '.$withdraw->status.' from admin',
                'url' => '/shop/withdraw',
                'icon' => $request->status == 'approved' ? 'bi-check2-circle' : 'bi-x-octagon-fill',
                'type' => $request->status == 'approved' ? 'success' : 'danger',
                'shop_id' => $withdraw->shop_id,
                'withdraw_id' => $withdraw->id,
            ]);
        } elseif ($withdraw->user) {
            // Rider withdraw: tell the rider in the app.
            $content = 'Your withdraw request of '.showCurrency($withdraw->amount).' was '.$withdraw->status.'.'
                .($request->reason ? ' '.$request->reason : '');

            NotificationRepository::storeByRequest((object) [
                'title' => $message,
                'content' => $content,
                'user_id' => $withdraw->user_id,
                'type' => 'withdraw',
                'withdraw_id' => $withdraw->id,
            ]);

            try {
                NotificationServices::sendNotification($content, $withdraw->user->devices->pluck('key')->toArray(), $message);
            } catch (\Throwable $th) {
            }

            // The app notification and push above are always sent; WhatsApp follows the admin switch.
            if (in_array($withdraw->status, ['approved', 'denied', 'rejected'], true)) {
                \App\Services\RiderNotifier::dispatch(
                    $withdraw->user,
                    \App\Support\WhatsAppTemplates::RIDER_WITHDRAW_STATUS,
                    $withdraw->id,
                    $message,
                    $content,
                    null,
                    [(string) ($withdraw->user->name ?: __('Rider')), showCurrency($withdraw->amount),
                        __($withdraw->status).($request->reason ? ' ('.$request->reason.')' : '')],
                    cycle: (string) $withdraw->status,
                    channels: ['whatsapp'],
                );
            }
        }

        return back()->withSuccess(__('Withdraw request updated successfully'));
    }
}
