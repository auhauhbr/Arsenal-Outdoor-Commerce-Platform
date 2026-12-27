<?php

namespace App\Http\Requests;

use App\Models\Category;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CatalogEntryRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if ($this->routeIs('*.impact')) {
            return $user->can(match ($this->input('operation')) {
                'move' => 'move-category',
                'delete' => 'delete-catalog-entry',
                default => 'change-catalog-status',
            });
        }
        if ($this->routeIs('*.destroy')) {
            return $user->can('delete-catalog-entry');
        }
        if ($this->routeIs('*.status') || $this->has('active')) {
            if ($user->cannot('change-catalog-status')) {
                return false;
            }
        }

        return $user->can('edit-catalog-entries')
            && (! $this->routeIs('*.update') || ! $this->has('parent_id') || $user->can('move-category'));
    }

    public function rules(): array
    {
        $category = $this->routeIs('admin.categories.*');
        $create = $this->routeIs('*.store');
        $parent = ['bail', 'nullable', 'integer', 'min:1', 'max:'.PHP_INT_MAX, 'exists:categories,id'];
        $token = ['required', 'string', 'size:64'];

        if ($this->routeIs('*.impact')) {
            return [
                'operation' => ['required', $category ? 'in:activate,deactivate,move,delete' : 'in:activate,deactivate,delete'],
                'parent_id' => $this->input('operation') === 'move' ? ['present', ...$parent] : ['missing'],
            ];
        }
        if ($this->routeIs('*.destroy')) {
            return ['token' => $token];
        }
        if ($this->routeIs('*.status')) {
            return ['active' => ['required', 'boolean'], 'token' => $token];
        }

        $rules = [
            'slug' => $create ? ['bail', 'required', 'string', 'max:120', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/D',
                Rule::unique($category ? 'categories' : 'brands')] : ['missing'],
            'active' => $create ? ['sometimes', 'boolean'] : ['missing'],
            'parent_id' => $category ? $parent : ['missing'],
        ];
        if (! $category) {
            return $rules + ['name' => ['required', 'string', 'max:120', 'not_regex:/\x00/']];
        }

        return $rules + [
            'name' => ['required', 'array:en,es,pt-BR'],
            'name.en' => ['required', 'string', 'max:255', 'not_regex:/\x00/'],
            'name.*' => ['nullable', 'string', 'max:255', 'not_regex:/\x00/'],
            'description' => ['sometimes', 'array:en,es,pt-BR'],
            'description.*' => ['nullable', 'string', 'max:5000', 'not_regex:/\x00/'],
            'position' => ['required', 'integer', 'between:0,2147483647'],
            'image' => ['sometimes', 'required', 'string', Rule::in(Category::images())],
            'highlight_image' => ['nullable', 'string', Rule::in(Category::highlights())],
            'token' => ! $create && $this->has('parent_id') ? $token : ['missing'],
        ];
    }

    public function messages(): array
    {
        return [
            'slug.unique' => __('directory.duplicate'),
            'slug.regex' => __('directory.slug_format'),
            'slug.missing' => __('directory.fixed_slug'),
            'parent_id.*' => __('directory.invalid_parent'),
            'token.*' => __('directory.confirm'),
            'image.*' => __('directory.image'),
            'highlight_image.*' => __('directory.image'),
            '*.required' => __('directory.required'),
            '*.max' => __('directory.max'),
            '*.*' => __('directory.invalid'),
            'name.*.*' => __('directory.invalid'),
            'description.*.*' => __('directory.invalid'),
        ];
    }
}
