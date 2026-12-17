<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ArticleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isStaff();
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:180'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'author' => ['required', 'string', 'max:60'],
            'excerpt' => ['nullable', 'string', 'max:300'],
            'content' => ['required', 'string', 'min:10', 'max:100000'],
            'cover_image' => ['nullable', 'string', 'max:255'],
            'cover_file' => ['nullable', 'file', 'max:5120', 'mimes:jpg,jpeg,png,webp,gif', 'dimensions:min_width=300,min_height=150'],
            'status' => ['required', 'in:published,draft'],
            'published_at' => ['nullable', 'date'],
            'is_pinned' => ['nullable', 'boolean'],
            'tags' => ['nullable', 'string', 'max:200'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => '请填写文章标题。',
            'category_id.exists' => '所选栏目不存在。',
            'content.min' => '正文至少需要 10 个字。',
            'status.in' => '状态只能是已发布或草稿。',
            'cover_file.max' => '封面图不能超过 5MB。',
            'cover_file.mimes' => '封面图只支持 JPG / PNG / WEBP / GIF。',
            'cover_file.dimensions' => '封面图至少 300×150 像素。',
        ];
    }

    public function tags(): array
    {
        return collect(explode(',', (string) $this->input('tags')))
            ->map(fn ($tag) => trim($tag))
            ->filter(fn ($tag) => $tag !== '')
            ->unique()
            ->take(8)
            ->values()
            ->all();
    }
}