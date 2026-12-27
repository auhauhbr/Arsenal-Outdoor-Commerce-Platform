<?php

namespace App\Http\Controllers\Admin;

use App\AttributeImpact;
use App\AttributeQuery;
use App\CatalogDirectoryQuery;
use App\Http\Controllers\Controller;
use App\Http\Requests\AttributeRequest;
use App\Http\Requests\CatalogDirectoryRequest;
use App\Models\CatalogAttribute;
use App\Models\Category;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AttributeController extends Controller
{
    public function __construct(private AttributeImpact $impact) {}

    private function shared(CatalogDirectoryRequest $request): array
    {
        return ['staff' => $request->user()->staffIdentity(), 'directory' => 'attributes',
            'selection' => (object) $request->validated(), 'manage' => $request->user()->can('manage-attributes'),
            'notice' => session('notice')];
    }

    public function index(CatalogDirectoryRequest $request, AttributeQuery $query, CatalogDirectoryQuery $directory, string $language): Response|RedirectResponse
    {
        $page = $query->page($request->validated());
        if ($page['current'] > $page['last']) {
            return to_route('admin.attributes.index', ['language' => $language, ...$request->validated(), 'page' => $page['last']])->with('notice', session('notice'));
        }

        return Inertia::render('Admin/Attributes', $this->shared($request) + ['entries' => $page, 'categories' => $directory->parents(null)]);
    }

    public function form(CatalogDirectoryRequest $request, string $language, ?CatalogAttribute $attribute = null): Response
    {
        $attribute?->load(['options' => fn ($q) => $q->withCount('values')->orderBy('id'),
            'categories' => fn ($q) => $q->select('categories.id', 'categories.name')->orderBy('categories.id')])->loadCount('values');

        return Inertia::render('Admin/Attribute', $this->shared($request) + ['item' => $attribute, 'readonly' => $request->routeIs('*.show')]);
    }

    public function save(AttributeRequest $request, string $language, ?CatalogAttribute $attribute = null, ?string $option = null): RedirectResponse
    {
        $data = $request->validated();
        try {
            $id = DB::transaction(function () use ($request, $attribute, $option, $data) {
                $item = $attribute ? CatalogAttribute::lockForUpdate()->findOrFail($attribute->id) : new CatalogAttribute;
                if ($request->routeIs('*.options.*')) {
                    if ($item->type !== 'select') {
                        throw ValidationException::withMessages(['name' => __('attribute.select_only')]);
                    }
                    $record = $option ? $item->options()->lockForUpdate()->findOrFail($option) : $item->options()->make();
                } else {
                    $record = $item;
                    if (! $item->exists) {
                        $item->type = $data['type'];
                        $item->unit = $data['unit'] ?? null;
                    }
                }
                if (! $record->exists) {
                    $record->slug = $data['slug'];
                }
                $record->name = array_filter(array_replace($record->name ?? [], $data['name']), fn ($value) => filled($value));
                $record->save();

                return $item->id;
            }, 3);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['slug' => __('directory.duplicate')]);
        }

        return to_route('admin.attributes.show', ['language' => $language, 'attribute' => $id, ...$this->filters($request)])
            ->with('notice', __('directory.'.($request->routeIs('*.store') ? 'created' : 'edit')));
    }

    private function filters(AttributeRequest $request): array
    {
        return Arr::only($request->query(), ['q', 'kind', 'category', 'linked', 'used', 'sort', 'direction', 'page']);
    }

    public function preview(AttributeRequest $request, string $language, CatalogAttribute $attribute): JsonResponse
    {
        return response()->json($this->impact->preview($attribute, $request->validated()));
    }

    public function change(AttributeRequest $request, string $language, CatalogAttribute $attribute): RedirectResponse
    {
        $data = $request->validated();
        $op = $data['operation'];
        DB::transaction(function () use ($attribute, $op, $data) {
            if (in_array($op, ['up', 'down'], true)) {
                DB::statement('LOCK TABLE category_attributes IN SHARE ROW EXCLUSIVE MODE');
                $this->move(Category::findOrFail($data['category_id']), $attribute, $op);

                return;
            }

            // Use the catalog lock order so publication inputs cannot change during confirmation.
            DB::statement('LOCK TABLE brands, categories IN SHARE MODE');
            DB::statement('LOCK TABLE products, product_images IN SHARE MODE');
            DB::statement('LOCK TABLE category_attributes IN SHARE ROW EXCLUSIVE MODE');
            DB::statement('LOCK TABLE product_attribute_values IN SHARE MODE');
            $item = CatalogAttribute::lockForUpdate()->findOrFail($attribute->id);
            $category = isset($data['category_id']) ? Category::findOrFail($data['category_id']) : null;
            $this->impact->confirm($item, $data);
            switch ($op) {
                case 'structure':
                    $item->type = $data['type'];
                    $item->unit = $data['unit'] ?? null;
                    $item->save();
                    break;
                case 'deleteAttribute':
                    $item->delete();
                    break;
                case 'removeOption':
                    $item->options()->findOrFail($data['option_id'])->delete();
                    break;
                case 'attach':
                    $position = DB::table('category_attributes')->where('category_id', $category->id)->max('position');
                    $category->specifications()->attach($item->id, Arr::only($data, ['required', 'filterable', 'comparable']) + ['position' => min(2147483647, ($position ?? -1) + 1)]);
                    break;
                case 'configure':
                    $category->specifications()->updateExistingPivot($item->id, [$data['field'] => (bool) $data['enabled']]);
                    break;
                case 'detach':
                    $category->specifications()->detach($item->id);
                    break;
            }
        }, 3);

        if ($op === 'deleteAttribute') {
            return to_route('admin.attributes.index', ['language' => $language, ...$this->filters($request)])->with('notice', __('directory.delete'));
        }

        return back()->with('notice', __('directory.'.($op === 'removeOption' ? 'delete' : 'edit')));
    }

    private function move(Category $category, CatalogAttribute $item, string $op): void
    {
        $ids = $category->specifications()->pluck('attributes.id')->all();
        $i = array_search($item->id, $ids, true);
        $j = $i + ($op === 'up' ? -1 : 1);
        if ($i === false || ! isset($ids[$j])) {
            throw ValidationException::withMessages(['impact' => __('directory.changed')]);
        }
        [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]];
        DB::update('UPDATE category_attributes ca SET position = ordered.n - 1
            FROM unnest(?::bigint[]) WITH ORDINALITY ordered(id,n)
            WHERE ca.category_id=? AND ca.attribute_id=ordered.id AND ca.position <> ordered.n - 1',
            ['{'.implode(',', $ids).'}', $category->id]);
    }
}
