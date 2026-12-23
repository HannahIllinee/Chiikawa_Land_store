<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreReturRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['idpenerimaan'=>['required','integer'], 'items'=>['required','array','min:1'], 'items.*.iddetail_penerimaan'=>['required','integer'], 'items.*.jumlah'=>['required','integer','min:1'], 'items.*.alasan'=>['required','string','max:200']];
    }
}
