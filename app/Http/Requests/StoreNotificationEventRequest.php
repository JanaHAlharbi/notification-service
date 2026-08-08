<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * R-2: validates an incoming notification event. Anything invalid is
 * rejected with a clear 422 + field-level errors before it ever touches
 * the database.
 */
class StoreNotificationEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Source-system auth already happened in the middleware; this is
        // just payload shape validation.
        return true;
    }

    public function rules(): array
    {
        return [
            // The event_id is chosen by the SOURCE system. Combined with
            // the (authenticated) source system, it is the idempotency key.
            'event_id' => ['required', 'string', 'max:255'],
            'event_type' => ['required', 'string', 'max:100'],
            'recipients' => ['required', 'array', 'min:1'],
            'recipients.*' => ['required', 'string', 'max:255'],
            'channels' => ['required', 'array', 'min:1'],
            'channels.*' => ['required', 'string', 'in:in_app,email'],
            'data' => ['required', 'array'],
            'simulate_failure' => ['sometimes', 'boolean'],
            'simulate_failure_recipients' => ['sometimes', 'array'],
        ];
    }

    protected function failedValidation(ValidatorContract $validator): void
    {
        throw new HttpResponseException(response()->json([
            'error' => 'validation_failed',
            'message' => 'The notification event payload is invalid.',
            'errors' => $validator->errors(),
        ], 422));
    }
}
