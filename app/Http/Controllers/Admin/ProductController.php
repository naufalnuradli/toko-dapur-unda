<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class ProductController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $categoryOptions = $this->categoryOptions();
        $search = $request->query('search');
        $search = is_string($search) ? mb_substr(trim($search), 0, 100) : '';
        $category = $request->query('category');
        $stockStatus = $request->query('stock_status');
        $sort = $request->query('sort');

        $productsQuery = Product::query();

        if ($search !== '') {
            $productsQuery->where(function ($query) use ($search): void {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%");
            });
        }

        if (is_string($category) && $categoryOptions->contains($category)) {
            $productsQuery->where('category', $category);
        } else {
            $category = null;
        }

        if ($stockStatus === 'low') {
            $productsQuery->where('stock', '>', 0)->where('stock', '<', 5);
        } elseif ($stockStatus === 'out') {
            $productsQuery->where('stock', 0);
        } elseif ($stockStatus === 'available') {
            $productsQuery->where('stock', '>=', 5);
        } else {
            $stockStatus = null;
        }

        match ($sort) {
            'stock_asc' => $productsQuery->orderBy('stock')->orderBy('name'),
            'stock_desc' => $productsQuery->orderByDesc('stock')->orderBy('name'),
            'price_asc' => $productsQuery->orderBy('price')->orderBy('name'),
            'price_desc' => $productsQuery->orderByDesc('price')->orderBy('name'),
            default => $productsQuery->orderBy('name'),
        };

        if (! in_array($sort, ['name_asc', 'stock_asc', 'stock_desc', 'price_asc', 'price_desc'], true)) {
            $sort = 'name_asc';
        }

        $products = $productsQuery
            ->paginate(10)
            ->withQueryString();

        $totalVariants = Product::query()->count();
        $categoryCounts = Product::query()
            ->select('category', DB::raw('COUNT(*) as aggregate'))
            ->whereNotNull('category')
            ->groupBy('category')
            ->pluck('aggregate', 'category');

        $categoryTabs = collect([
            [
                'category' => null,
                'label' => 'Semua',
                'count' => $totalVariants,
            ],
        ])->merge($categoryOptions->map(fn (string $option): array => [
            'category' => $option,
            'label' => $option,
            'count' => (int) $categoryCounts->get($option, 0),
        ]))->values();

        $viewData = [
            'products' => $products,
            'categoryOptions' => $categoryOptions,
            'categoryTabs' => $categoryTabs,
            'selectedCategory' => $category,
            'selectedStockStatus' => $stockStatus,
            'selectedSort' => $sort,
            'search' => $search,
            'totalVariants' => $totalVariants,
            'totalStock' => Product::query()->sum('stock'),
            'lowStockCount' => Product::query()->where('stock', '>', 0)->where('stock', '<', 5)->count(),
            'outOfStockCount' => Product::query()->where('stock', 0)->count(),
        ];

        if ($request->ajax() || $request->boolean('partial')) {
            return response()->json([
                'html' => view('admin.products.partials.product-list', $viewData)->render(),
                'selectedCategory' => $category ?? '',
                'selectedStockStatus' => $stockStatus ?? '',
                'counts' => $categoryTabs->mapWithKeys(fn (array $tab): array => [
                    (string) ($tab['category'] ?? '') => $tab['count'],
                ])->all(),
            ]);
        }

        return view('admin.products.index', $viewData);
    }

    public function create(): View
    {
        return view('admin.products.form', [
            'product' => null,
            'categoryOptions' => $this->categoryOptions(),
        ]);
    }

    public function store(StoreProductRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $image = $validated['image'] ?? null;
        unset($validated['image']);

        if (($validated['category'] ?? null) === '__new__') {
            $validated['category'] = trim((string) ($validated['new_category'] ?? ''));
        }
        unset($validated['new_category']);

        $validated['slug'] = $this->uniqueSlug($validated['name']);
        $validated['image'] = $this->storeImage($image);
        $validated = $this->normalizeDetailFields($validated);

        Product::query()->create($validated);

        return redirect()
            ->route('admin.products.index')
            ->with('status', 'Produk berhasil ditambahkan.');
    }

    public function edit(Product $product): View
    {
        return view('admin.products.form', [
            'product' => $product,
            'categoryOptions' => $this->categoryOptions(),
        ]);
    }

    public function update(UpdateProductRequest $request, Product $product): RedirectResponse
    {
        $validated = $request->validated();
        $image = $validated['image'] ?? null;
        unset($validated['image']);

        if (($validated['category'] ?? null) === '__new__') {
            $validated['category'] = trim((string) ($validated['new_category'] ?? ''));
        }
        unset($validated['new_category']);

        $oldImage = $product->image;
        $validated['slug'] = $this->uniqueSlug($validated['name'], $product);

        if ($image instanceof UploadedFile) {
            $validated['image'] = $this->storeImage($image);
        }

        $validated = $this->normalizeDetailFields($validated);

        $product->update($validated);

        if (isset($validated['image'])) {
            $this->deleteStoredImage($oldImage);
        }

        return redirect()
            ->route('admin.products.index')
            ->with('status', 'Produk berhasil diperbarui.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        $image = DB::transaction(function () use ($product): ?string {
            $lockedProduct = Product::query()->lockForUpdate()->findOrFail($product->id);
            $hasOrderItems = OrderItem::query()->where('product_id', $lockedProduct->id)->exists();

            $imagePath = $lockedProduct->image;
            $lockedProduct->delete();

            return $hasOrderItems ? null : $imagePath;
        }, attempts: 3);

        $this->deleteStoredImage($image);

        return redirect()
            ->route('admin.products.index')
            ->with('status', 'Produk berhasil dihapus.');
    }

    /**
     * @return Collection<int, string>
     */
    private function categoryOptions(): Collection
    {
        return Product::query()
            ->whereNotNull('category')
            ->distinct()
            ->orderBy('category')
            ->pluck('category');
    }

    private function uniqueSlug(string $name, ?Product $except = null): string
    {
        $baseSlug = trim(mb_substr(Str::slug($name), 0, 240), '-');
        $baseSlug = $baseSlug !== '' ? $baseSlug : 'produk';
        $slug = $baseSlug;
        $suffix = 2;

        while (Product::withTrashed()
            ->where('slug', $slug)
            ->when($except !== null, fn ($query) => $query->where('id', '!=', $except->id))
            ->exists()) {
            $slug = mb_substr($baseSlug, 0, 250 - mb_strlen((string) $suffix)).'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }

    private function storeImage(?UploadedFile $image): ?string
    {
        if ($image === null) {
            return null;
        }

        $path = $image->store('products', 'public');

        if ($path === false) {
            throw new RuntimeException('Gambar produk gagal disimpan.');
        }

        return $path;
    }

    private function deleteStoredImage(?string $path): void
    {
        if ($path !== null && str_starts_with($path, 'products/')) {
            Storage::disk('public')->delete($path);
        }
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function normalizeDetailFields(array $validated): array
    {
        foreach (['description', 'storage', 'shelf_life', 'serving_suggestion'] as $field) {
            if (array_key_exists($field, $validated)) {
                $value = is_string($validated[$field]) ? trim($validated[$field]) : '';
                $validated[$field] = $value !== '' ? $value : null;
            }
        }

        if (array_key_exists('composition', $validated)) {
            $validated['composition'] = $this->parseComposition(
                is_string($validated['composition']) ? $validated['composition'] : null
            );
        }

        if (array_key_exists('nutrition', $validated)) {
            $validated['nutrition'] = $this->parseNutrition(
                is_string($validated['nutrition']) ? $validated['nutrition'] : null
            );
        }

        return $validated;
    }

    /**
     * @return list<string>|null
     */
    private function parseComposition(?string $raw): ?array
    {
        if ($raw === null) {
            return null;
        }

        $lines = preg_split('/\r\n|\r|\n/', $raw) ?: [];
        $items = array_values(array_filter(
            array_map('trim', $lines),
            fn (string $line): bool => $line !== ''
        ));

        return $items !== [] ? $items : null;
    }

    /**
     * @return array<string, string>|null
     */
    private function parseNutrition(?string $raw): ?array
    {
        if ($raw === null) {
            return null;
        }

        $lines = preg_split('/\r\n|\r|\n/', $raw) ?: [];
        $result = [];

        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '') {
                continue;
            }

            if (str_contains($trimmed, ':')) {
                [$key, $value] = explode(':', $trimmed, 2);
                $key = trim($key);
                $value = trim($value);

                if ($key !== '') {
                    $result[$key] = $value !== '' ? $value : '-';
                }
            } else {
                $result[$trimmed] = '-';
            }
        }

        return $result !== [] ? $result : null;
    }
}
