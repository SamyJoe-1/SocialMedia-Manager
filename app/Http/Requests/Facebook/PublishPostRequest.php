<?php

namespace App\Http\Requests\Facebook;

use Illuminate\Foundation\Http\FormRequest;

class PublishPostRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'message'        => 'required_without:media_urls|string|max:63206',
            'post_type'      => 'required|in:text,photo,video,link,carousel',
            'media_urls'     => 'nullable|array|max:10',
            'media_urls.*'   => 'url|max:1000',
            'link_url'       => 'nullable|url|max:1000',
            'scheduled_at'   => 'nullable|date|after:now',
        ];
    }
}
