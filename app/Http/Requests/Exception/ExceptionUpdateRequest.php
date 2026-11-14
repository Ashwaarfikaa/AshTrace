<?php

namespace App\Http\Requests\Exception;

use App\Enums\ExceptionSeverity;
use App\Enums\ExceptionStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ExceptionUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('exception'));
    }

    public function rules(): array
    {
        return [
            'status' => ['sometimes', 'required', Rule::enum(ExceptionStatus::class)],
            'severity' => ['sometimes', 'required', Rule::enum(ExceptionSeverity::class)],
            'resolution_notes' => ['nullable', 'string', 'max:2000', 'required_if:status,RESOLVED'],
        ];
    }
}
