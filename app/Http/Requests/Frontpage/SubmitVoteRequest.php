<?php

namespace App\Http\Requests\Frontpage;

use Illuminate\Foundation\Http\FormRequest;

class SubmitVoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'nim' => trim((string) $this->input('nim', '')),
            'token' => strtoupper(trim((string) $this->input('token', ''))),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'nim' => ['required', 'digits:12'],
            'token' => ['required', 'string', 'max:64'],
            'candidate_id' => ['required', 'integer'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nim.required' => 'NIM harus diisi.',
            'nim.digits' => 'NIM harus terdiri dari 12 digit angka.',
            'token.required' => 'Token harus diisi.',
            'candidate_id.required' => 'Anda harus memilih seorang kandidat.',
        ];
    }
}
