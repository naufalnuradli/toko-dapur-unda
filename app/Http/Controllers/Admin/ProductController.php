<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Contracts\View\View;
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
    public function index(Request $request): View
    {
        $categoryOptions = $this->categoryOptions();
        $search = $request->query('search');
        $search = is_string($search) ? mb_substr(trim($search), 0, 100) : '';
        $category = $request->query('category');
        $stockStatus = $request->query('stock_status');

        $productsQuery = Product::query();

        if ($search !== '') {
            $productsQuery->where(function ($query) use ($search): void {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%");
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

        $products = $productsQuery
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('admin.products.index', [
            'products' => $products,
            'categoryOptions' => $categoryOptions,
            'selectedCategory' => $category,
            'selectedStockStatus' => $stockStatus,
            'search' => $search,
            'totalVariants' => Product::query()->count(),
            'totalStock' => Product::query()->sum('stock'),
            'lowStockCount' => Product::query()->where('stock', '>', 0)->where('stock', '<', 5)->count(),
            'outOfStockCount' => Product::query()->where('stock', 0)->count(),
        ]);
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

        $validated['slug'] = $this->uniqueSlug($validated['name']);
        $validated['image'] = $this->storeImage($image);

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

        $oldImage = $product->image;
        $validated['slug'] = $this->uniqueSlug($validated['name'], $product);

        if ($image instanceof UploadedFile) {
            $validated['image'] = $this->storeImage($image);
        }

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

            if (OrderItem::query()->where('product_id', $lockedProduct->id)->exists()) {
                throw ValidationException::withMessages([
                    'product' => 'Produk yang sudah tercatat dalam pesanan tidak dapat dihapus.',
                ]);
            }

            $imagePath = $lockedProduct->image;
            $lockedProduct->delete();

            return $imagePath;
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

        while (Product::query()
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
}
