<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'admin';
    }

    protected function prepareForValidation(): void
    {
        $category = $this->input('category');
        $newCategory = $this->input('new_category');

        $this->merge([
            'category' => is_string($category) ? trim($category) : $category,
            'new_category' => is_string($newCategory) ? trim($newCategory) : $newCategory,
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'price' => ['required', 'integer', 'min:1'],
            'stock' => ['required', 'integer', 'min:0', 'max:4294967295'],
            'category' => ['required', 'string', 'max:100'],
            'new_category' => ['nullable', 'required_if:category,__new__', 'string', 'max:100'],
            'description' => ['nullable', 'string'],
            'composition' => ['nullable', 'string'],
            'nutrition' => ['nullable', 'string'],
            'storage' => ['nullable', 'string'],
            'shelf_life' => ['nullable', 'string', 'max:255'],
            'serving_suggestion' => ['nullable', 'string'],
            'image' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'extensions:jpg,jpeg,png,webp',
                'max:2048',
                'dimensions:max_width=4000,max_height=4000',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama produk wajib diisi.',
            'name.string' => 'Nama produk harus berupa teks.',
            'name.max' => 'Nama produk maksimal 255 karakter.',
            'price.required' => 'Harga produk wajib diisi.',
            'price.integer' => 'Harga harus berupa bilangan rupiah tanpa desimal.',
            'price.min' => 'Harga produk minimal Rp 1.',
            'stock.required' => 'Stok produk wajib diisi.',
            'stock.integer' => 'Stok harus berupa bilangan bulat.',
            'stock.min' => 'Stok tidak boleh kurang dari nol.',
            'stock.max' => 'Stok melebihi batas yang dapat disimpan.',
            'category.required' => 'Kategori produk wajib diisi.',
            'category.string' => 'Kategori produk harus berupa teks.',
            'category.max' => 'Kategori produk maksimal 100 karakter.',
            'new_category.required_if' => 'Nama kategori baru wajib diisi.',
            'new_category.string' => 'Nama kategori baru harus berupa teks.',
            'new_category.max' => 'Nama kategori baru maksimal 100 karakter.',
            'image.image' => 'File yang diunggah harus berupa gambar.',
            'image.mimes' => 'Format gambar harus JPG, PNG, atau WebP.',
            'image.extensions' => 'Ekstensi gambar harus JPG, PNG, atau WebP.',
            'image.max' => 'Ukuran gambar maksimal 2 MB.',
            'image.dimensions' => 'Dimensi gambar maksimal 4000 × 4000 piksel.',
            'description.string' => 'Deskripsi produk harus berupa teks.',
            'composition.string' => 'Komposisi produk harus berupa teks.',
            'nutrition.string' => 'Informasi nutrisi harus berupa teks.',
            'storage.string' => 'Informasi penyimpanan harus berupa teks.',
            'shelf_life.string' => 'Masa konsumsi harus berupa teks.',
            'shelf_life.max' => 'Masa konsumsi maksimal 255 karakter.',
            'serving_suggestion.string' => 'Saran penyajian harus berupa teks.',
        ];
    }
}
