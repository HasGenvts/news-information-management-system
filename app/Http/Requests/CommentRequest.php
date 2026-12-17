<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CommentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nickname' => ['required', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:120'],
            'content' => ['required', 'string', 'min:2', 'max:500'],
            'parent_id' => ['nullable', 'integer'],
        ];
    }

    public function messages(): array
    {
        return [
            'nickname.required' => '请填写昵称。',
            'content.required' => '评论内容不能为空。',
            'content.max' => '评论不能超过 500 个字。',
        ];
    }
}