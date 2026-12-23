<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePenjualanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['metode_pembayaran'=>['required','in:e-money,mbanking,transfer'], 'items'=>['required','array','min:1'], 'items.*.idbarang'=>['required','integer'], 'items.*.jumlah'=>['required','integer','min:1']];
    }
}
