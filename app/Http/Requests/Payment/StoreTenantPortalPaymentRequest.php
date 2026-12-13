<?php

namespace App\Http\Requests\Payment;

use Illuminate\Validation\Rule;

class StoreTenantPortalPaymentRequest extends StorePaymentRequest
{
    public function rules(): array
    {
        return [
            'invoice_id' => ['required', 'integer', Rule::exists('invoices', 'id')],
            ...$this->paymentRules(),
            // A tenant reports a payment already made. "tomorrow" leaves room
            // for timezones ahead of the server's.
            'paid_at' => ['required', 'date', 'before_or_equal:tomorrow'],
            // Portal submissions always include a payment proof (UPI QR flow):
            // staff review the uploaded image before the payment is applied.
            'proof' => ['required', 'file', 'max:10240', 'mimes:jpg,jpeg,png,pdf'],
        ];
    }
}
