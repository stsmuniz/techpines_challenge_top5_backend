<?php

namespace App\Http\Requests;

use App\Rules\YoutubeUrl;
use Illuminate\Foundation\Http\FormRequest;

class AdminStoreSongRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'youtube_url' => ['required', 'url', new YoutubeUrl()],
        ];
    }

    public function messages(): array
    {
        return [
            'youtube_url.required' => 'The YouTube URL is required.',
            'youtube_url.url' => 'The YouTube URL must be a valid URL.',
        ];
    }
}
