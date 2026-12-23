<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateBarangRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['jenis'=>['required','in:S,M,B,H'], 'nama'=>['required','string','max:45'], 'idsatuan'=>['required','integer']];
    }
}
