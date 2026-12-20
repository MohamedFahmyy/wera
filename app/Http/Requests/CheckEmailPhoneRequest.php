<?php

namespace App\Http\Requests;

use App\Models\VerifyManage;
use App\Rules\EmailRule;
use App\Rules\UniquePhone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Cache;

class CheckEmailPhoneRequest extends FormRequest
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
        $verifyManage = Cache::rememberForever('verify_manage', fn () => VerifyManage::first());

        // the same email rules sign-up checks at the end, so a bad email is caught on the first step
        return [
            'email' => [ShopCreateRequest::emailRequired($verifyManage), 'string', 'email:rfc,dns', 'max:255', new EmailRule, 'unique:users,email'],
            'phone' => ['required', new UniquePhone($this->phone_code)],
            'phone_code' => ['nullable', 'string', 'max:8'],
        ];
    }
}
