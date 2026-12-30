<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCourseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => [
                'bail',
                'required',
                'string',
                'max:255',
                // 同じコーチ内でのタイトル重複を禁止する
                Rule::unique('courses', 'title')->where('user_id', $this->user()->id),
            ],
            'category_id' => ['required', 'exists:categories,id'],
            'description' => ['required', 'string'],
            'difficulty' => ['required', 'in:beginner,intermediate,advanced'],
            'status' => ['required', 'in:draft,published'],
            'image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif', 'max:2048'],
            'tags' => ['nullable', 'array'],
            'tags.*' => ['exists:tags,id'],
            'new_tags' => ['nullable', 'string'], // カンマ区切りで新規タグを指定可能
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'コースタイトルは必須です。',
            'title.string' => 'コースタイトルは文字列で入力してください。',
            'title.max' => 'コースタイトルは255文字以内で入力してください。',
            'title.unique' => '同じタイトルのコースが既に存在します。',
            'category_id.required' => 'カテゴリは必須です。',
            'category_id.exists' => '選択されたカテゴリは存在しません。',
            'description.required' => 'コースの概要は必須です。',
            'description.string' => 'コースの概要は文字列で入力してください。',
            'difficulty.required' => '難易度は必須です。',
            'difficulty.in' => '選択された難易度は不正です。',
            'status.required' => 'ステータスは必須です。',
            'status.in' => '選択されたステータスは不正です。',
            'image.uploaded' => '画像のアップロードに失敗しました。',
            'image.image' => '画像ファイルを指定してください。',
            'image.mimes' => '画像はjpeg、png、jpg、gif形式で指定してください。',
            'image.max' => '画像は2048KB以下にしてください。',
            'tags.array' => 'タグの指定が不正です。',
            'tags.*.exists' => '選択されたタグは存在しません。',
            'new_tags.string' => '新規タグは文字列で入力してください。',
        ];
    }
}
