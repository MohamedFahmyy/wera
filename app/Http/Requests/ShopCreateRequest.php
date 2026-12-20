<?php

namespace App\Http\Requests;

use App\Models\VerifyManage;
use App\Rules\EmailRule;
use App\Rules\UniquePhone;
use App\Support\PhoneNumber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Cache;

class ShopCreateRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $user = null;
        $required = 'required';
        if ($this->routeIs('admin.shop.update')) {
            $user = $this->shop?->user;
            $required = 'nullable';
        }

        $verifyManage = Cache::rememberForever('verify_manage', function () {
            return VerifyManage::first();
        });

        $phoneRequired = $verifyManage?->phone_required ? 'required' : 'nullable';
        $phoneRequired = $verifyManage ? $phoneRequired : 'required';

        // OTP codes sent by SMS need a phone number to go to.
        if ($verifyManage?->register_otp_type == 'phone' || $verifyManage?->forgot_otp_type == 'phone') {
            $phoneRequired = 'required';
        }

        $min = $verifyManage?->phone_min_length ?? 9;
        $max = $verifyManage?->phone_max_length ?? 16;

        $phoneValidate = [$phoneRequired, 'min_digits:'.$min, 'max_digits:'.$max, new UniquePhone($this->phoneCode(), $user?->id)];

        // validation rules
        return [
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['nullable', 'string', 'max:255'],
            'phone' => $phoneValidate,
            'email' => [self::emailRequired($verifyManage), 'string', 'email:rfc,dns', 'max:255', 'unique:users,email,'.$user?->id, new EmailRule],
            'Gender' => ['nullable', 'string'],
            'password' => [$required, 'min:6', 'confirmed'],
            'password_confirmation' => [$required, 'min:6'],
            'address' => ['nullable', 'string'],
            'profile_photo' => ['nullable', 'image', 'mimes:jpg,png,jpeg,gif', 'max:2048'],
            'shop_name' => ['required', 'string', 'max:100'],
            'name_ar' => ['nullable', 'string', 'max:100'],
            'shop_logo' => [$required, 'image', 'mimes:jpg,png,jpeg,gif', 'max:2048'],
            'shop_banner' => [$required, 'image', 'mimes:jpg,png,jpeg,gif', 'max:2048'],
            'description' => ['nullable', 'string', 'max:200'],
            'latitude' => ['required', 'numeric'],
            'longitude' => ['required', 'numeric'],
        ];
    }

    /**
     * Email is needed only when a verification code goes by email; sellers who
     * verify by phone may leave it out.
     */
    public static function emailRequired(?VerifyManage $verifyManage): string
    {
        if (! $verifyManage) {
            return 'required';
        }

        return $verifyManage->register_otp_type == 'email' || $verifyManage->forgot_otp_type == 'email' ? 'required' : 'nullable';
    }

    private ?string $typedPhone = null;

    /** Spaces, dashes and "+" are fine to type; the digit limits count digits. */
    protected function prepareForValidation(): void
    {
        if (filled($this->phone)) {
            $this->typedPhone = (string) $this->phone;
            $this->merge(['phone' => preg_replace('/\D+/', '', $this->typedPhone)]);
        }
    }

    /** Store the number the same way seller login looks it up. */
    protected function passedValidation(): void
    {
        if ($this->typedPhone === null) {
            return;
        }

        [$code, $phone] = PhoneNumber::normalize($this->phoneCode(), $this->typedPhone);
        $this->merge(['phone' => $phone, 'phone_code' => $code]);
    }

    /** The picked code; the admin's shop edit form sends none, so the seller's own is kept. */
    private function phoneCode(): ?string
    {
        return $this->phone_code ?: ($this->routeIs('admin.shop.update') ? $this->shop?->user?->phone_code : null);
    }

    public function messages(): array
    {
        $request = request();
        if ($request->is('api/*')) {
            $header = strtolower($request->header('accept-language'));
            $lan = (preg_match('/^[a-z]+$/', $header)) ? $header : 'en';
            app()->setLocale($lan);
        }

        return [
            'first_name.required' => __('The first name field is required.'),
            'phone.required' => __('The phone field is required.'),
            'phone.unique' => __('The phone has already been taken.'),
            'email.required' => __('The email field is required.'),
            'email.unique' => __('The email has already been taken.'),
            'password.required' => __('The password field is required.'),
            'password.min' => __('The password must be at least 6 characters.'),
            'password.confirmed' => __('The password and confirmation password do not match.'),
            'profile_photo.image' => __('The profile photo must be an image.'),
            'profile_photo.max' => __('The profile photo must not be greater than 2 MB.'),
            'shop_name.required' => __('The shop name field is required.'),
            'shop_logo.image' => __('The shop logo must be an image.'),
            'shop_logo.max' => __('The shop logo must not be greater than 2 MB.'),
            'shop_banner.image' => __('The shop banner must be an image.'),
            'shop_banner.max' => __('The shop banner must not be greater than 2 MB.'),
            'description.max' => __('The description may not be greater than 200 characters.'),
            'password_confirmation.min' => __('The password confirmation must be at least 6 characters.'),
            'password_confirmation.required' => __('The password confirmation field is required.'),
            'address.max' => __('The address may not be greater than 255 characters.'),
        ];
    }
}
