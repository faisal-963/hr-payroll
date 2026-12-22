<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ImportRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            // The extension decides how it is read: devices send their text logs with all kinds of types.
            'file' => ['required', 'file', 'extensions:dat,txt,csv,xlsx', 'max:10240'],
            'month_first' => ['nullable', 'boolean'],
        ];
    }

    /** Null: let the file decide. */
    public function monthFirst(): ?bool
    {
        return $this->filled('month_first') ? $this->boolean('month_first') : null;
    }
}
