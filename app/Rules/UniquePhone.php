<?php

namespace App\Rules;

use App\Repositories\UserRepository;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * The number is not on another account, however either was typed:
 * "01835924457" is taken when "1835924457" with the same code exists.
 */
class UniquePhone implements ValidationRule
{
    public function __construct(private ?string $phoneCode = null, private ?int $ignoreId = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (filled($value) && UserRepository::phoneTaken((string) $value, $this->phoneCode, $this->ignoreId)) {
            $fail(__('validation.unique'));
        }
    }
}
