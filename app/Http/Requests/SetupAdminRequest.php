<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SetupAdminRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['username'=>['required','alpha_dash','max:45'], 'password'=>['required','string','min:8','confirmed']];
    }
}
