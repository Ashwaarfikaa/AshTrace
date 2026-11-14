<?php

namespace App\Http\Requests\Exception;

use App\Enums\ExceptionSeverity;
use App\Enums\ExceptionType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ExceptionStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manageExceptions', $this->route('shipment'));
    }

    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(ExceptionType::class)],
            'severity' => ['required', Rule::enum(ExceptionSeverity::class)],
            'title' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string', 'max:2000'],
            'detected_at' => ['nullable', 'date', 'before_or_equal:now'],
            'new_estimated_arrival' => ['nullable', 'date', 'after:now'],
        ];
    }
}
