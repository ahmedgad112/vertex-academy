<?php

namespace App\Http\Requests\Student;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class SimulateVisaPaymentRequest extends FormRequest
{
    /**
     * Test / demo PAN that simulates a declined Visa authorization.
     */
    public const DECLINED_CARD_NUMBER = '4000000000000002';

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'card_number' => ['required', 'string', 'max:30'],
            'cardholder_name' => ['required', 'string', 'max:80'],
            'expiry' => ['required', 'string', 'regex:/^(0[1-9]|1[0-2])\s*\/\s*\d{2}$/'],
            'cvv' => ['required', 'string', 'regex:/^\d{3,4}$/'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'card_number.required' => __('student.checkout.errors.card_number'),
            'cardholder_name.required' => __('student.checkout.errors.cardholder'),
            'expiry.required' => __('student.checkout.errors.expiry'),
            'expiry.regex' => __('student.checkout.errors.expiry'),
            'cvv.required' => __('student.checkout.errors.cvv'),
            'cvv.regex' => __('student.checkout.errors.cvv'),
        ];
    }

    public function digitsOnlyCardNumber(): string
    {
        return preg_replace('/\D+/', '', (string) $this->input('card_number')) ?? '';
    }

    public function isDeclinedSimulation(): bool
    {
        return $this->digitsOnlyCardNumber() === self::DECLINED_CARD_NUMBER;
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $digits = $this->digitsOnlyCardNumber();

            if (strlen($digits) < 13 || strlen($digits) > 19) {
                $validator->errors()->add('card_number', __('student.checkout.errors.card_number'));

                return;
            }

            if (! str_starts_with($digits, '4')) {
                $validator->errors()->add('card_number', __('student.checkout.errors.visa_only'));

                return;
            }

            if ($this->expiryIsPast()) {
                $validator->errors()->add('expiry', __('student.checkout.errors.expiry_past'));
            }
        });
    }

    protected function expiryIsPast(): bool
    {
        if (! preg_match('/^(0[1-9]|1[0-2])\s*\/\s*(\d{2})$/', (string) $this->input('expiry'), $matches)) {
            return true;
        }

        $month = (int) $matches[1];
        $year = 2000 + (int) $matches[2];
        $expiryEnd = now()->setDate($year, $month, 1)->endOfMonth();

        return $expiryEnd->isPast();
    }
}
