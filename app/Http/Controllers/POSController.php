<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\Table;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class POSController extends Controller
{
    public function index()
    {
        $categories = Category::all();
        
        $products = Product::with(['category', 'attributeOptions.attribute'])->get()->map(function ($product) {
            $groupedAttributes = [];
            foreach ($product->attributeOptions as $option) {
                $attributeName = $option->attribute->name;
                if (!isset($groupedAttributes[$attributeName])) {
                    $groupedAttributes[$attributeName] = [
                        'attribute_id' => $option->attribute_id,
                        'name' => $attributeName,
                        'options' => []
                    ];
                }
                $groupedAttributes[$attributeName]['options'][] = [
                    'id' => $option->id,
                    'value' => $option->option_value,
                    'additional_price' => floatval($option->additional_price)
                ];
            }

            return [
                'id' => $product->id,
                'category_id' => $product->category_id,
                'category_name' => $product->category->name ?? null,
                'name' => $product->name,
                'description' => $product->description,
                'base_price' => floatval($product->base_price),
                'image_url' => $product->image ? Storage::url($product->image) : null,
                'is_available' => (bool)$product->is_available,
                'variants' => array_values($groupedAttributes),
                'created_at' => $product->created_at,
            ];
        });

        $tables = Table::all();

        return Inertia::render('Cashier/POS', [
            'initialCategories' => $categories,
            'initialProducts' => $products,
            'initialTables' => $tables,
        ]);
    }
}
