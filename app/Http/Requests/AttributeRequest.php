<?php

namespace App\Http\Requests;

use App\Models\CatalogAttribute;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AttributeRequest extends FormRequest
{
    public function authorize(): bool
    {
        if ($this->routeIs('*.update') && ! $this->hasAny(['type', 'unit', 'slug', 'attribute_id', 'required', 'filterable', 'comparable', 'position', 'options'])) {
            return $this->user()->can('edit-catalog-entries');
        }

        return $this->user()->can('manage-attributes');
    }

    public function rules(): array
    {
        $type = ['required', Rule::in(CatalogAttribute::TYPES)];
        $unit = $this->input('type') === 'number' ? ['nullable', 'string', 'max:20', 'not_regex:/\x00/'] : ['missing'];
        if ($this->routeIs('*.impact', '*.change')) {
            $id = ['bail', 'required', 'integer', 'min:1', 'max:'.PHP_INT_MAX];
            $op = $this->input('operation');
            $rules = ['operation' => ['required', 'in:structure,deleteAttribute,removeOption,attach,configure,detach,up,down']];
            if ($this->routeIs('*.change') && ! in_array($op, ['up', 'down'], true)) {
                $rules['token'] = ['required', 'string', 'size:64'];
            }

            return $rules + match ($op) {
                'structure' => compact('type', 'unit'),
                'removeOption' => ['option_id' => $id],
                'attach','configure','detach','up','down' => ['category_id' => [...$id, 'exists:categories,id']] + match ($op) {
                    'configure' => ['field' => ['required', 'in:required,filterable,comparable'], 'enabled' => ['required', 'boolean']],
                    'attach' => ['required' => ['required', 'boolean'], 'filterable' => ['required', 'boolean'], 'comparable' => ['required', 'boolean']],
                    default => [],
                },
                default => [],
            };
        }
        $option = $this->routeIs('*.options.*');
        $create = $this->routeIs('*.store');
        $slug = ['bail', 'required', 'string', 'max:80', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/D'];
        if ($option) {
            $slug[] = Rule::unique('attribute_options')->where('attribute_id', $this->route('attribute')->id);
        } else {
            $slug[] = 'not_in:category,brand,filters,q,sort,page,perpage,per-page,min,max,sale,constructor,prototype';
            $slug[] = Rule::unique('attributes');
        }

        return [
            'name' => ['required', 'array:en,es,pt-BR'],
            'name.en' => ['required', 'string', 'max:255', 'not_regex:/\x00/'],
            'name.*' => ['nullable', 'string', 'max:255', 'not_regex:/\x00/'],
            'slug' => $create ? $slug : ['missing'],
            'type' => $create && ! $option ? $type : ['missing'],
            'unit' => $create && ! $option ? $unit : ['missing'],
            'options' => ['missing'],
            'attribute_id' => ['missing'],
        ];
    }

    public function messages(): array
    {
        return [
            'slug.unique' => __('directory.duplicate'),
            'slug.not_in' => __('attribute.reserved'),
            'slug.regex' => __('directory.slug_format'),
            'slug.missing' => __('directory.fixed_slug'),
            'token.*' => __('directory.confirm'),
            'name.en.required' => __('directory.required'),
            '*.required' => __('directory.required'),
            '*.max' => __('directory.max'),
            '*.*' => __('directory.invalid'),
            'name.*.*' => __('directory.invalid'),
        ];
    }
}
