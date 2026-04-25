<?php

namespace App\Http\Requests\Facebook;

use Illuminate\Foundation\Http\FormRequest;

class BulkReplyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'comment_ids'   => 'required|array|min:1|max:50',
            'comment_ids.*' => 'integer|exists:fb_comments,id',
            'message'       => 'required|string|max:8000',
        ];
    }
}
