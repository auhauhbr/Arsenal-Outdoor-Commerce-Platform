<?php

namespace App\Http\Controllers\Admin;

use App\AttributeQuery;
use App\CatalogDirectoryQuery;
use App\CatalogImpact;
use App\Http\Controllers\Controller;
use App\Http\Requests\CatalogDirectoryRequest;
use App\Http\Requests\CatalogEntryRequest;
use App\Models\Brand;
use App\Models\Category;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class CatalogDirectoryController extends Controller
{
    public function __construct(private CatalogDirectoryQuery $directory, private CatalogImpact $impact) {}

    public function index(CatalogDirectoryRequest $request, string $language): Response|RedirectResponse
    {
        $categories = $request->routeIs('admin.categories.*');
        $filters = $request->validated();
        $entries = $this->directory->page($categories, $filters);
        if ($entries['current'] > $entries['last']) {
            return to_route($request->route()->getName(), ['language' => $language, ...$filters, 'page' => $entries['last']])
                ->with('notice', session('notice'));
        }

        return Inertia::render('Admin/Directory', [
            'staff' => $request->user()->staffIdentity(),
            'directory' => $categories ? 'categories' : 'brands',
            'selection' => (object) $filters,
            'entries' => $entries,
            'notice' => session('notice'),
            'canChangeStatus' => Gate::allows('change-catalog-status'),
            'canDelete' => Gate::allows('delete-catalog-entry'),
        ]);
    }

    public function form(CatalogDirectoryRequest $request, string $language, Brand|Category|null $entry = null): Response
    {
        $categories = $request->routeIs('admin.categories.*');
        $show = $request->routeIs('*.show');

        return Inertia::render('Admin/CatalogEntry', [
            'staff' => $request->user()->staffIdentity(),
            'directory' => $categories ? 'categories' : 'brands',
            'selection' => (object) $request->validated(),
            'entry' => $entry ? $this->directory->detail($entry) : null,
            'readonly' => $show,
            'notice' => session('notice'),
            'manage' => Gate::allows('manage-attributes'),
            'specifications' => $categories && $show ? app(AttributeQuery::class)->category($entry) : null,
            'canChangeStatus' => Gate::allows('change-catalog-status'),
            'canMove' => Gate::allows('move-category'),
            'parents' => $categories && ! $show ? $this->directory->parents($entry) : [],
            'images' => $categories ? Category::images() : [],
            'highlights' => $categories ? Category::highlights() : [],
        ]);
    }

    public function preview(CatalogEntryRequest $request, string $language, Brand|Category $entry): JsonResponse
    {
        return response()->json($this->impact->preview($entry, $request->validated('operation'), $request->validated('parent_id')));
    }

    public function store(CatalogEntryRequest $request, string $language): RedirectResponse
    {
        $entry = $request->routeIs('admin.categories.*') ? new Category : new Brand;
        $data = $request->validated();
        try {
            DB::transaction(function () use ($entry, $data) {
                $entry->slug = $data['slug'];
                $entry->active = (bool) ($data['active'] ?? false);
                if ($entry instanceof Category) {
                    if (isset($data['parent_id'])) {
                        // Keep the parent in place between ancestry validation and insertion.
                        DB::statement('LOCK TABLE categories IN ROW EXCLUSIVE MODE');
                        $entry->parent_id = $data['parent_id'];
                    }
                }
                $this->save($entry, $data);
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['slug' => __('directory.duplicate')]);
        }

        return $this->backToList($request, $language, 'created');
    }

    private function save(Brand|Category $entry, array $data): void
    {
        if ($entry instanceof Category) {
            $entry->name = array_filter($data['name'], fn ($text) => filled($text));
            $entry->description = (object) array_filter($data['description'] ?? $entry->description ?? [], fn ($text) => filled($text));
            $entry->position = $data['position'];
            $entry->image = $data['image'] ?? $entry->image ?? Category::DEFAULT_IMAGE;
            if (array_key_exists('highlight_image', $data)) {
                $entry->highlight_image = $data['highlight_image'];
            }
        } else {
            $entry->name = $data['name'];
        }
        $entry->save();
    }

    public function change(CatalogEntryRequest $request, string $language, Brand|Category $entry): RedirectResponse
    {
        $data = $request->validated();
        $operation = match (true) {
            $request->routeIs('*.destroy') => 'delete',
            $request->routeIs('*.status') => $data['active'] ? 'activate' : 'deactivate',
            array_key_exists('parent_id', $data) => 'move',
            default => 'edit',
        };

        DB::transaction(function () use ($entry, $data, $operation) {
            if ($operation !== 'edit') {
                // Serialize hierarchy changes and keep the visibility inputs stable through confirmation.
                DB::statement('LOCK TABLE brands, categories IN SHARE ROW EXCLUSIVE MODE');
                DB::statement('LOCK TABLE products, product_images, category_attributes, product_attribute_values IN SHARE MODE');
            }
            $current = $entry->newQuery()->lockForUpdate()->findOrFail($entry->id);
            if ($operation !== 'edit') {
                $this->impact->confirm($current, $operation, $data['parent_id'] ?? null, $data['token']);
            }

            if ($operation === 'delete') {
                $current->delete();
            } elseif ($operation === 'activate' || $operation === 'deactivate') {
                $current->active = $operation === 'activate';
                $current->save();
            } else {
                if ($operation === 'move') {
                    $current->parent_id = $data['parent_id'];
                }
                $this->save($current, $data);
            }
        }, 3);

        return $this->backToList($request, $language, $operation);
    }

    private function backToList(CatalogEntryRequest $request, string $language, string $operation): RedirectResponse
    {
        $route = $request->routeIs('admin.categories.*') ? 'admin.categories.index' : 'admin.brands.index';

        return to_route($route, ['language' => $language, ...$request->only(CatalogDirectoryRequest::FILTERS)])
            ->with('notice', __('directory.'.$operation));
    }
}
