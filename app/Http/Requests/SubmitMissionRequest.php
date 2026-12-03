<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Shape common to every mission type; the mission's evaluator validates
 * the type-specific fields (answers, answer, file, score).
 */
class SubmitMissionRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'client_id' => ['nullable', 'uuid'],
            'answers' => ['sometimes', 'array'],
            'answer' => ['sometimes', 'nullable', 'string', 'max:500'],
            'score' => ['sometimes', 'nullable', 'integer', 'between:0,100'],
            'file' => ['sometimes', 'file'],
        ];
    }
}
