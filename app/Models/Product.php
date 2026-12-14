<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'name',
    'slug',
    'price',
    'stock',
    'image',
    'category',
    'description',
    'composition',
    'nutrition',
    'storage',
    'shelf_life',
    'serving_suggestion',
])]
class Product extends Model
{
    use SoftDeletes;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'stock' => 'integer',
            'composition' => 'array',
            'nutrition' => 'array',
        ];
    }
}
