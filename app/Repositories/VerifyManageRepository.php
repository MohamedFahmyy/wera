<?php

namespace App\Repositories;

use App\Models\VerifyManage;

class VerifyManageRepository extends Repository
{
    public static function model()
    {
        return VerifyManage::class;
    }

    /**
     * @param  Request  $request
     */
    public static function updateOrCreateByRequest($request): VerifyManage
    {
        return self::query()->updateOrCreate(
            ['id' => 1],
            [
                'register_otp' => $request->register_otp ? 1 : 0,
                // The admin form has one "OTP Send Method"; it applies to registration and forgot password alike.
                'register_otp_type' => $request->otp_type ?? $request->register_otp_type ?? 'phone',
                'forgot_otp_type' => $request->otp_type ?? $request->forgot_otp_type ?? 'phone',
                'phone_otp_channel' => $request->phone_otp_channel === 'whatsapp' ? 'whatsapp' : 'sms',
                'phone_required' => $request->phone_required ? true : false,
                'phone_min_length' => $request->phone_min_length ?? 9,
                'phone_max_length' => $request->phone_max_length ?? 16,
                'order_place_account_verify' => $request->order_place_account_verify ? true : false,
            ]
        );
    }
}
