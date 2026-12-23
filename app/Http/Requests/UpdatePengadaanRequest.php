<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePengadaanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['vendor_idvendor'=>['required','integer'], 'items'=>['required','array','min:1'], 'items.*.iddetail_pengadaan'=>['nullable','integer'], 'items.*.idbarang'=>['required','integer'], 'items.*.jumlah'=>['required','integer','min:1'], 'items.*.harga_satuan'=>['required','integer','min:0']];
    }
}
