<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateVendorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['nama_vendor'=>['required','string','max:100'], 'badan_hukum'=>['required','in:P,C,U,N']];
    }
}
