<?php

namespace App\Http\Requests;

use App\Models\User;
use App\Models\VerifyManage;
use App\Repositories\UserRepository;
use App\Rules\UniquePhone;
use App\Support\PhoneNumber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;

class RegistrationRequest extends FormRequest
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
        $verifyManage = Cache::rememberForever('verify_manage', function () {
            return VerifyManage::first();
        });

        // Optional email: allowed to be empty, but required when there is no phone.
        $emailRequired = ['nullable', 'required_if:phone,null'];

        if ($verifyManage?->register_otp_type == 'email' || $verifyManage?->forgot_otp_type == 'email') {
            $emailRequired = ['required'];
        }

        $phoneRequired = $verifyManage?->phone_required ? 'required' : 'nullable';
        $phoneRequired = $verifyManage ? $phoneRequired : 'required';

        // OTP codes sent by SMS need a phone number to go to.
        if ($verifyManage?->register_otp_type == 'phone' || $verifyManage?->forgot_otp_type == 'phone') {
            $phoneRequired = 'required';
        }

        $min = $verifyManage?->phone_min_length ?? 7;
        $max = $verifyManage?->phone_max_length ?? 16;

        // A guest checkout account may be registered over; any other account keeps its number and email.
        $guestId = $this->guest()?->id;

        $phoneValidate = [$phoneRequired, 'min_digits:'.$min, 'max_digits:'.$max, new UniquePhone($this->phone_code, $guestId)];
        $countryRequired = $this->routeIs('admin.customer.store') ? 'nullable' : 'nullable';
        $required = $this->routeIs('admin.customer.store') ? 'required' : 'nullable';
        $confirmed = $this->routeIs('admin.customer.store') ? 'confirmed' :'' ;

        return [
            'name' => ['required', 'string', 'max:255'],
            'phone' => $phoneValidate,
            'email' => [...$emailRequired, 'email:rfc,dns', 'max:150', Rule::unique('users', 'email')->ignore($guestId)],
            'password' => ['required','string','min:6', $confirmed],
            'password_confirmation' => [$required,'min:6'],
            'country' => [$countryRequired, 'string', 'max:100'],
            'gender' => ['nullable', 'string'],
            'profile_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,svg', 'max:2048'],
        ];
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
            'name.required' => __('The name field is required.'),
            'phone.required' => __('The phone field is required.'),
            'phone.unique' => __('The phone has already been taken.'),
            'password.required' => __('The password field is required.'),
            'password.min' => __('The password must be at least 6 characters.'),
            'email.required' => __('The email field is required.'),
            'email.email' => __('The email must be a valid email address.'),
            'email.unique' => __('The email has already been taken.'),
        ];
    }

    private ?string $typedPhone = null;

    private User|false|null $guest = false;

    /**
     * The guest checkout account this registration completes. Admins adding a
     * customer always create a new account, so none is looked up for them.
     */
    public function guest(): ?User
    {
        if ($this->guest === false) {
            $this->guest = $this->routeIs('admin.customer.store')
                ? null
                : UserRepository::findGuest($this->phone, $this->phone_code, $this->email);
        }

        return $this->guest;
    }

    /** Spaces, dashes and "+" are fine to type; the digit limits count digits. */
    protected function prepareForValidation(): void
    {
        if (filled($this->phone) && ! PhoneNumber::isEmail($this->phone)) {
            $this->typedPhone = (string) $this->phone;
            $this->merge(['phone' => preg_replace('/\D+/', '', $this->typedPhone)]);
        }
    }

    /**
     * Store the number the same way login looks it up. The limits above are
     * checked on the digits as typed, so they keep meaning what customers enter.
     */
    protected function passedValidation(): void
    {
        if ($this->typedPhone === null) {
            return;
        }

        [$code, $phone] = PhoneNumber::normalize($this->phone_code, $this->typedPhone);
        $this->merge(['phone' => $phone, 'phone_code' => $code]);
    }
}
