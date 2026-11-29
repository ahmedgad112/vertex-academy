<?php

namespace App\Http\Requests\Admin;

use App\Enums\Permission;
use App\Enums\SiteSection;
use App\Models\SiteItem;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSiteItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can(Permission::ManageSiteContent->value) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $section = $this->section();
        $parent = $section->parent();

        return [
            'title_en' => ['nullable', 'required_without:title_ar', 'string', 'max:255'],
            'title_ar' => ['nullable', 'string', 'max:255'],
            'subtitle_en' => ['nullable', 'string', 'max:255'],
            'subtitle_ar' => ['nullable', 'string', 'max:255'],
            'body_en' => ['nullable', 'string', 'max:10000'],
            'body_ar' => ['nullable', 'string', 'max:10000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:10240'],
            'video_file' => [
                'nullable',
                Rule::prohibitedIf(! $section->hasField('video')),
                'file',
                'mimetypes:video/mp4,video/webm,video/quicktime,video/ogg',
                'max:204800',
            ],
            'remove_video_file' => ['nullable', 'boolean'],
            'remove_image' => ['nullable', 'boolean'],
            'link_url' => ['nullable', 'url', 'max:500'],
            'video_url' => ['nullable', 'url', 'max:500'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'is_published' => ['nullable', 'boolean'],
            'parent_id' => $parent === null
                ? ['nullable', 'prohibited']
                : ['required', Rule::exists('site_items', 'id')->where('section', $parent->value)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title_en.required_without' => 'Please enter a title in English or Arabic.',
        ];
    }

    protected function section(): SiteSection
    {
        $routeSection = $this->route('section');

        if ($routeSection instanceof SiteSection) {
            return $routeSection;
        }

        $item = $this->route('item');

        return $item instanceof SiteItem ? $item->section : SiteSection::News;
    }
}
