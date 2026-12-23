<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePenerimaanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['idpengadaan'=>['required','integer'], 'items'=>['required','array','min:1'], 'items.*.iddetail_pengadaan'=>['required','integer'], 'items.*.jumlah_terima'=>['required','integer','min:1']];
    }
}
