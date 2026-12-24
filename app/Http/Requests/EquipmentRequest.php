<?php

namespace App\Http\Requests;

use App\Enums\EquipmentKind;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EquipmentRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'kind' => ['required', Rule::enum(EquipmentKind::class)],
            'serial' => ['nullable', 'string', 'max:100', Rule::unique('equipment')->ignore($this->route('equipment'))],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
