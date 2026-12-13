<?php

namespace App\Services\Payments;

use App\Models\Setting;

final class PaymentQrPayload
{
    /**
     * @return array<string, mixed>
     */
    public function instructions(): array
    {
        $settings = Setting::some([
            'signup_booking_amount',
            'signup_booking_currency',
            'signup_upi_id',
            'signup_account_name',
            'signup_account_number',
            'signup_payment_instructions',
        ]);

        $amount = is_numeric($settings['signup_booking_amount'] ?? null)
            ? (string) $settings['signup_booking_amount']
            : '1000';

        $currency = is_string($settings['signup_booking_currency'] ?? null) && $settings['signup_booking_currency'] !== ''
            ? strtoupper((string) $settings['signup_booking_currency'])
            : 'INR';

        return [
            'amount' => $amount,
            'currency' => $currency,
            'upi_id' => $settings['signup_upi_id'] ?? null,
            'account_name' => $settings['signup_account_name'] ?? null,
            'account_number' => $settings['signup_account_number'] ?? null,
            'instructions' => $settings['signup_payment_instructions']
                ?? 'Pay the booking fee and upload the receipt below. Your application moves to review once the receipt is received.',
        ];
    }

    /**
     * Build a scannable payment payload: a UPI intent when an UPI id is
     * configured, otherwise a plain-text block with the bank details.
     */
    public function build(
        string $amount,
        string $currency,
        ?string $reference,
        string $label = 'Booking fee',
        string $pendingReference = 'issued after you submit',
    ): string {
        $payment = $this->instructions();
        $ref = $reference ?? $pendingReference;

        if (is_string($payment['upi_id']) && $payment['upi_id'] !== '') {
            $upi = 'upi://pay?pa='.rawurlencode($payment['upi_id'])
                .'&pn='.rawurlencode($this->payeeName($payment))
                .'&am='.rawurlencode($amount)
                .'&cu='.rawurlencode($currency);

            return $reference === null ? $upi : $upi.'&tn='.rawurlencode($ref);
        }

        $lines = ["{$label}: {$currency} {$amount}", "Reference: {$ref}"];

        if (is_string($payment['account_name']) && $payment['account_name'] !== '') {
            $lines[] = 'Account: '.$payment['account_name'];
        }

        if (is_string($payment['account_number']) && $payment['account_number'] !== '') {
            $lines[] = 'Account no: '.$payment['account_number'];
        }

        return implode("\n", $lines);
    }

    /**
     * @param  array<string, mixed>  $payment
     */
    private function payeeName(array $payment): string
    {
        return is_string($payment['account_name']) && $payment['account_name'] !== ''
            ? $payment['account_name']
            : (string) config('app.name', 'Dozo Stays');
    }
}
