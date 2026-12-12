<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SubmitTicketPaymentProofRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $maxUploadKb = max(1, (int) config('event.payment.max_upload_mb', 5)) * 1024;

        return [
            'method' => ['required', 'string', Rule::in(['Bank Transfer', 'GCash / E-Wallet', 'Over-the-Counter'])],
            'reference' => ['required', 'string', 'min:2', 'max:120'],
            'payment_proof' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:'.$maxUploadKb],
        ];
    }
}
