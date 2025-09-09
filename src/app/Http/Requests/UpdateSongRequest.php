<?php

namespace App\Http\Requests;

use App\Enums\SongStatus;
use App\Rules\EnumValue;
use Illuminate\Foundation\Http\FormRequest;

class UpdateSongRequest extends FormRequest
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
            'title' => 'sometimes|string|max:255',
            'youtube_id' => 'sometimes|string|max:11|unique:songs,youtube_id,' . $this->route('song')->id,
            'play_count' => 'sometimes|integer|min:0',
            'status' => ['sometimes', new EnumValue(SongStatus::class)],
        ];
    }

    public function messages(): array
    {
        return [
            'title.string' => 'The title must be a string.',
            'title.max' => 'The title may not be greater than 255 characters.',
            'youtube_id.string' => 'The YouTube ID must be a string.',
            'youtube_id.max' => 'The YouTube ID may not be greater than 11 characters.',
            'youtube_id.unique' => 'The YouTube ID has already been taken.',
            'play_count.integer' => 'The play count must be an integer.',
            'play_count.min' => 'The play count must be at least 0.',
        ];
    }
}
