<?php

namespace App\Rules;

use App\Support\ContactInfo;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A phone number (digits, optionally starting with +), or — with
 * `orEmail` — a phone number or an email address.
 */
class PhoneNumber implements ValidationRule
{
    public function __construct(private readonly bool $orEmail = false) {}

    public static function orEmail(): self
    {
        return new self(orEmail: true);
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $value = is_scalar($value) ? trim((string) $value) : '';

        if ($this->orEmail && ContactInfo::isEmail($value)) {
            if (ContactInfo::normalizeContact($value) === null) {
                $fail(__('Enter a valid email address.'));
            }

            return;
        }

        if (ContactInfo::normalizePhone($value) === null) {
            $fail($this->orEmail
                ? __('Enter a phone number (digits only, e.g. 081234567890) or an email address.')
                : __('Enter a phone number using digits only, e.g. 081234567890 or +6281234567890.'));
        }
    }
}
