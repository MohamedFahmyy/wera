<?php

namespace App\Http\Controllers\API\Seller;

use App\Models\Shop;
use App\Models\DeviceKey;
use App\Events\SendOTPMail;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use App\Http\Controllers\Controller;
use App\Repositories\ShopRepository;
use App\Repositories\UserRepository;
use Illuminate\Support\Facades\Hash;
use App\Events\AdminProductRequestEvent;
use App\Http\Requests\ShopCreateRequest;
use App\Http\Requests\SellerLoginRequest;
use App\Repositories\DeviceKeyRepository;
use App\Http\Requests\EmailSendOTPRequest;
use App\Http\Resources\SellerUserResource;
use App\Http\Requests\ChangePasswordRequest;
use App\Http\Requests\CreatePasswordRequest;
use App\Repositories\NotificationRepository;
use App\Http\Requests\CheckEmailPhoneRequest;
use App\Repositories\VerificationCodeRepository;
use App\Models\User;
use App\Models\VerifyManage;
use App\Services\PhoneOtpSender;
use App\Support\PhoneNumber;
use App\Support\WhatsAppTemplates;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    /**
     * check user status
     */
    public function checkUserStatus(Request $request)
    {
        $request->validate(['phone' => 'nullable|string', 'phone_code' => 'nullable|string|max:8']);

        $user = $this->findSeller($request->phone, $request->phone_code);

        $message = $user?->is_active ? 'Your account is active' : 'Your account is not active. please contact the admin';

        return $this->json($message, [
            'user_status' => (bool) $user?->is_active ?? false,
        ]);
    }

    /**
     * login a user.
     */
    public function login(SellerLoginRequest $request)
    {
        if ($user = $this->authenticate($request)) {
            if (! $user->is_active) {
                return $this->json('Your account is not active. please contact the admin', [], Response::HTTP_BAD_REQUEST);
            }

            if ($request->device_key) {
                DeviceKeyRepository::storeByRequest($user, $request);
            }

            return $this->json('Log In Successful', [
                'user' => SellerUserResource::make($user),
                'access' => UserRepository::getAccessToken($user),
            ]);
        }

        return $this->json('Credential is invalid!', [], Response::HTTP_BAD_REQUEST);
    }

    /**
     * register new user.
     *
     * @param  ShopCreateRequest  $request  The request object containing the user data.
     * @return \Illuminate\Http\Response
     */
    public function register(ShopCreateRequest $request)
    {
        $shop = ShopRepository::storeByRequest($request);

        $shop->user()->update(['is_active' => false]);

        // The app keeps this to sign the seller in once the shop is approved,
        // so it never has to store the password. Only its hash is saved.
        $approvalToken = Str::random(60);
        $shop->user->forceFill(['approval_token' => hash('sha256', $approvalToken)])->save();

        \App\Services\WhatsAppNotifier::sellerAccountCreated($shop);

        $message = 'New Shop Created Request';
        try {
            AdminProductRequestEvent::dispatch($message);
        } catch (\Throwable $th) {
        }

        $data = (object) [
            'title' => $message,
            'content' => 'New Shop created for review. shop name: '.$shop->name,
            'url' => '/admin/shops/'.$shop->id,
            'icon' => 'bi-shop',
            'type' => 'success',
        ];
        // store notification
        NotificationRepository::storeByRequest($data);

        return $this->json('Your profile is under review', [
            'user' => SellerUserResource::make($shop->user),
            'approval_token' => $approvalToken,
        ]);
    }

    /**
     * Where a new seller's review stands. Once the shop is approved this signs
     * the seller in and spends the token.
     */
    public function approvalStatus(Request $request)
    {
        $request->validate(['approval_token' => 'required|string|max:100']);

        $user = UserRepository::query()->where('approval_token', hash('sha256', $request->approval_token))->first();
        if (! $user || ! $user->shop) {
            return $this->json(__('This review link is no longer valid. Please log in.'), ['approved' => false, 'valid' => false], Response::HTTP_NOT_FOUND);
        }

        if (! $user->is_active) {
            return $this->json(__('Your profile is still under review.'), ['approved' => false, 'valid' => true]);
        }

        $user->forceFill(['approval_token' => null])->save();

        if ($request->device_key) {
            DeviceKeyRepository::storeByRequest($user, $request);
        }

        return $this->json(__('Your shop is approved.'), [
            'approved' => true,
            'valid' => true,
            'user' => SellerUserResource::make($user),
            'access' => UserRepository::getAccessToken($user),
        ]);
    }

    /**
     * Authenticate a user.
     */
    private function authenticate($request)
    {
        $user = UserRepository::findByPhoneOrEmail($request->contact, $request->phone_code, 'shop');
        if (! is_null($user) && $user->shop) {
            if (Hash::check($request->password, $user->password)) {
                return $user;
            }
        }

        return false;
    }

    /**
     * The account a phone number belongs to, the seller's if staff share it.
     */
    private function findSeller(?string $phone, ?string $phoneCode): ?User
    {
        return UserRepository::findByPhoneOrEmail($phone, $phoneCode, 'shop')
            // older apps send the admin default code here, not the one picked on sign-up
            ?? UserRepository::findByPhoneOrEmail($phone, null, 'shop');
    }

    /**
     * Find a user by device key.
     */
    public function findByKey($key, $user)
    {
        return DeviceKey::where('key', $key)->where('user_id', $user->id)->first();
    }

    /**
     * change password.
     *
     * @param  ChangePasswordRequest  $request  The request object containing the user data.
     * @return \Illuminate\Http\Response
     */
    public function changePassword(ChangePasswordRequest $request)
    {
        /** @var \App\Models\User $user */
        $user = auth()->user();
        $currentPassword = $request->current_password;
        if (Hash::check($currentPassword, $user->password)) {

            if (Hash::check($request->password, $user->password)) {
                return $this->json('New password cannot be same as current password', [], Response::HTTP_BAD_REQUEST);
            }

            $user->update([
                'password' => Hash::make($request->password),
            ]);

            return $this->json('Password change successfully', [
                'user' => SellerUserResource::make($user),
            ]);
        }

        return $this->json('Current password is incorrect', [], Response::HTTP_BAD_REQUEST);
    }

    /**
     * logout a user.
     *
     * @param  Request  $request  The request object containing the user data.
     * @return \Illuminate\Http\Response
     */
    public function logout(Request $request)
    {
        /** @var \User $user */
        $user = auth()->user();

        if ($request->device_key) {
            DeviceKeyRepository::deleteByKey($request->device_key, $user);
        }

        if ($user) {
            $user->currentAccessToken()->delete();

            return $this->json('Logged out successfully!');
        }

        return $this->json('No Logged in user found', [], Response::HTTP_UNAUTHORIZED);
    }

    /**
     * send OTP
     *
     * @param  Request  $request  The request object containing the user data.
     * @return \Illuminate\Http\Response
     */
    public function sendOTP(Request $request)
    {
        $forgotPassword = (bool) $request->forgot_password;
        $type = $forgotPassword ? 'Forgot Password' : 'Registration';

        // Admin → Verification Manage decides whether the code goes by SMS or email.
        if ($this->otpType($forgotPassword) === 'phone') {
            $request->validate(['phone' => 'required|string']);

            if ($forgotPassword) {
                $user = $this->findSeller($request->phone, $request->phone_code);
                if (! $user) {
                    throw ValidationException::withMessages(['phone' => __('No account found with this phone number.')]);
                }
                // the code is kept under the number as the account has it
                $phone = $user->phone;
                $phoneCode = $user->phone_code ?: $request->phone_code;
            } else {
                if (UserRepository::phoneTaken($request->phone, $request->phone_code)) {
                    throw ValidationException::withMessages(['phone' => __('The phone has already been taken.')]);
                }
                [$phoneCode, $phone] = PhoneNumber::normalize($request->phone_code, $request->phone);
            }

            $verificationCode = VerificationCodeRepository::findOrCreateByContact($phone);
            $otp = $verificationCode->otp;

            $sent = (new PhoneOtpSender)->send(WhatsAppTemplates::OTP, $phoneCode, $phone, (string) $otp, 'Hello Your Seller '.$type.' OTP is '.$otp);

            // Local/test installs without a gateway still get the code in the response below.
            if (! $sent && ! app()->environment(['local', 'testing'])) {
                return $this->json(__('We could not send the verification code right now. Please try again later.'), [], 422);
            }

            return $this->json('Please verify your phone number. We sent an OTP to your phone', [
                'otp_type' => 'phone',
                'email_or_phone' => $phone,
                'otp' => app()->environment('local') ? $otp : null,
            ]);
        }

        // Email path, validated exactly as before (resolving the form request runs it).
        app(EmailSendOTPRequest::class);

        $verificationCode = VerificationCodeRepository::findOrCreateByContact($request->email);

        $otp = $verificationCode->otp;

        $message = 'Hello Your Seller '.$type.' OTP is '.$otp;

        try {
            SendOTPMail::dispatch($request->email, $message, $otp);
        } catch (\Throwable $th) {
            // throw $th;
        }

        return $this->json('Please Verify your email. We sent otp to your email address', [
            'otp_type' => 'email',
            'email_or_phone' => $request->email,
            'otp' => app()->environment('local') ? $otp : null,
        ]);
    }

    /**
     * The OTP channel the admin configured under Verification Manage.
     */
    private function otpType(bool $forgotPassword): ?string
    {
        $verifyManage = Cache::rememberForever('verify_manage', fn () => VerifyManage::first());

        return $forgotPassword ? $verifyManage?->forgot_otp_type : $verifyManage?->register_otp_type;
    }

    /**
     * verify OTP
     *
     * @param  Request  $request  The request object containing the user data.
     */
    public function verifyOtp(Request $request)
    {
        // The code is keyed by the phone number for SMS OTPs and by the email otherwise:
        // the account's own number on password reset, the normalized one on sign-up.
        $contacts = [$request->email];
        if (filled($request->phone)) {
            $contacts = [
                $this->findSeller($request->phone, $request->phone_code)?->phone,
                PhoneNumber::normalize($request->phone_code, $request->phone)[1],
            ];
        }

        $verificationCode = null;
        foreach (array_unique(array_filter($contacts)) as $contact) {
            if ($verificationCode = VerificationCodeRepository::checkOTP($contact, $request->otp)) {
                break;
            }
        }

        if (! $verificationCode) {
            return $this->json('Invalid OTP', [], Response::HTTP_BAD_REQUEST);
        }

        return $this->json('Otp matched successfully!', [
            'token' => $verificationCode->token,
        ]);
    }

    /**
     * create new password
     *
     * @param  CreatePasswordRequest  $request  The request object containing the user data.
     */
    public function forgotPassword(CreatePasswordRequest $request)
    {
        $verifyOtp = VerificationCodeRepository::checkByToken($request->token);
        $user = UserRepository::query()->where('phone', $verifyOtp->phone)->orWhere('email', $verifyOtp->phone)->first();

        if (! $user) {
            return $this->json('User not found', [], Response::HTTP_NOT_FOUND);
        }

        $user->update([
            'password' => Hash::make($request->password),
        ]);

        $verifyOtp->delete();

        return $this->json('Password changes successfully', [
            'user' => SellerUserResource::make($user),
        ]);
    }

    public function checkEmailPhone(CheckEmailPhoneRequest $request)
    {
        return $this->json(__('Email and phone number are available'));
    }

    public function deleteAccountSeller(){

        $user=auth()->user();
        if (app()->environment() == 'local' && $user->email == 'shop@readygrocery.com') {
            return $this->json('You can not delete the shop in demo mode!');
        }

        $shop=Shop::where('user_id',$user->id)->first();
        if($shop){
           $shop->delete();
        }
        $user->delete();
        return $this->json('Delete Account Successfully!');
    }
}
