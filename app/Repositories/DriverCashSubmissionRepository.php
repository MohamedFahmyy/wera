<?php

namespace App\Repositories;

use App\Http\Requests\DriverCashSubmissionRequest;
use App\Models\DriverCashSubmission;
use App\Services\NotificationServices;
use Illuminate\Http\Request;

class DriverCashSubmissionRepository extends Repository
{
    public static function model()
    {
        return DriverCashSubmission::class;
    }

    /**
     * A rider reports a bank deposit of collected cash.
     */
    public static function storeByRequest(DriverCashSubmissionRequest $request): DriverCashSubmission
    {
        $user = auth()->user();
        $driver = $user->driver;

        $submission = self::create([
            'driver_id' => $driver->id,
            'amount' => $request->amount,
            'bank_name' => $request->bank_name,
            'transaction_id' => $request->transaction_id,
            'receipt' => $request->file('receipt')->store('cash-deposits', 'public'),
            'note' => $request->note,
            'status' => 'pending',
        ]);

        NotificationRepository::storeByRequest((object) [
            'user_id' => null,
            'title' => 'Cash deposit from '.$user->name,
            'content' => 'Rider '.$user->name.' deposited '.showCurrency($submission->amount).' at '.$submission->bank_name.'. Please verify.',
            'url' => '/admin/rider-cash-submissions/'.$submission->id,
            'icon' => 'bi-cash-coin',
            'type' => 'success',
            'withdraw_id' => null,
        ]);

        return $submission;
    }

    /**
     * The admin approves or rejects a deposit. Approving takes the amount off
     * the cash the rider is holding.
     */
    public static function updateStatus(DriverCashSubmission $submission, Request $request): DriverCashSubmission
    {
        $submission->update([
            'status' => $request->status,
            'reason' => $request->reason,
            'approved_by' => auth()->id(),
            'reviewed_at' => now(),
        ]);

        if ($request->status == 'approved') {
            $driver = $submission->driver;
            $driver->update([
                'cash_send_admin' => $driver->cash_send_admin + $submission->amount,
                'total_cash_collected' => max(0, $driver->total_cash_collected - $submission->amount),
            ]);
        }

        $approved = $request->status == 'approved';
        $title = $approved ? 'Cash Deposit Approved' : 'Cash Deposit Rejected';
        $message = 'Your cash deposit of '.showCurrency($submission->amount).' at '.$submission->bank_name
            .' has been '.($approved ? 'approved' : 'rejected').'.'
            .($request->reason ? ' '.$request->reason : '');

        try {
            $deviceKeys = $submission->driver->user->devices->pluck('key')->toArray();
            NotificationServices::sendNotification($message, $deviceKeys, $title);
        } catch (\Throwable $th) {
        }

        NotificationRepository::storeByRequest((object) [
            'user_id' => $submission->driver->user_id,
            'title' => $title,
            'content' => $message,
            'type' => 'cash_submission',
            'url' => null,
            'icon' => null,
            'withdraw_id' => null,
        ]);

        // The app notification and push above are always sent; WhatsApp follows the admin switch.
        $rider = $submission->driver->user;
        $result = ($approved ? __('approved') : __('rejected')).($request->reason ? ' ('.$request->reason.')' : '');
        \App\Services\RiderNotifier::dispatch(
            $rider,
            \App\Support\WhatsAppTemplates::RIDER_DEPOSIT_STATUS,
            $submission->id,
            $title,
            $message,
            null,
            [(string) ($rider?->name ?: __('Rider')), showCurrency($submission->amount), $result],
            cycle: (string) $request->status,
            channels: ['whatsapp'],
        );

        return $submission;
    }
}
