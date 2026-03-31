<?php

namespace App\Http\Requests\ProjectAssignments;

use Illuminate\Foundation\Http\FormRequest;

class AssignProjectUsersRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'user_ids' => ['required', 'array', 'min:1'],
            'user_ids.*' => ['uuid', 'exists:users,id'],
        ];
    }
}
