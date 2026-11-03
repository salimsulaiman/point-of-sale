<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Attribute;
use App\Models\Product;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Storage;

class ProductController extends Controller
{
    /**
     * Display a listing of products.
     */
    public function index(Request $request)
    {
        $query = Product::with(['category', 'attributeOptions.attribute']);

        if ($request->has('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->has('is_available')) {
            $query->where('is_available', filter_var($request->is_available, FILTER_VALIDATE_BOOLEAN));
        }

        $products = $query->get();

        // Format the products to make it easy for frontend to display variants
        $formattedProducts = $products->map(function ($product) {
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

        return Inertia::render('Admin/Products/Index', [
            'products' => $formattedProducts
        ]);
    }

    /**
     * Show the form for creating a new product.
     */
    public function create()
    {
        $categories = Category::all();
        $attributes = Attribute::with('options')->get()->map(function ($attr) {
            return [
                'id' => $attr->id,
                'name' => $attr->name,
                'options' => $attr->options->map(function ($opt) {
                    return [
                        'id' => $opt->id,
                        'attribute_id' => $opt->attribute_id,
                        'option_value' => $opt->option_value,
                        'additional_price' => floatval($opt->additional_price)
                    ];
                })
            ];
        });

        return Inertia::render('Admin/Products/Form', [
            'isEdit' => false,
            'categories' => $categories,
            'attributes' => $attributes,
        ]);
    }

    /**
     * Store a newly created product.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'base_price' => 'required|numeric|min:0',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048', // diubah: dari string jadi file gambar
            'is_available' => 'boolean',
            'attribute_option_ids' => 'nullable|array',
            'attribute_option_ids.*' => 'exists:attribute_options,id',
        ]);

        // Simpan gambar ke storage/app/public/products
        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('products', 'public');
        }

        $product = Product::create([
            'category_id' => $validated['category_id'],
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'base_price' => $validated['base_price'],
            'image' => $imagePath, // contoh: products/abc123.jpg
            'is_available' => $validated['is_available'] ?? true,
        ]);

        if (!empty($validated['attribute_option_ids'])) {
            $product->attributeOptions()->sync($validated['attribute_option_ids']);
        }

        return redirect('/admin/products')->with('success', 'Product created successfully');
    }

    /**
     * Show the form for editing the specified product.
     */

    public function edit($id)
    {
        $product = Product::with(['category', 'attributeOptions.attribute'])->findOrFail($id);
        $categories = Category::all();

        $attributes = Attribute::with('options')->get()->map(function ($attr) {
            return [
                'id' => $attr->id,
                'name' => $attr->name,
                'options' => $attr->options->map(function ($opt) {
                    return [
                        'id' => $opt->id,
                        'attribute_id' => $opt->attribute_id,
                        'option_value' => $opt->option_value,
                        'additional_price' => floatval($opt->additional_price),
                    ];
                }),
            ];
        });

        $formattedProduct = [
            'id' => $product->id,
            'category_id' => $product->category_id,
            'name' => $product->name,
            'description' => $product->description,
            'base_price' => floatval($product->base_price),
            'image' => $product->image,
            'image_url' => $product->image ? Storage::url($product->image) : null,
            'is_available' => (bool) $product->is_available,
            'attribute_options' => $product->attributeOptions->map(function ($opt) {
                return ['id' => $opt->id];
            }),
        ];

        return Inertia::render('Admin/Products/Form', [
            'isEdit' => true,
            'id' => $id,
            'product' => $formattedProduct,
            'categories' => $categories,
            'attributes' => $attributes,
        ]);
    }

    /**
     * Update the specified product.
     */
    public function update(Request $request, Product $product)
    {
        $validated = $request->validate([
            'category_id' => 'sometimes|required|exists:categories,id',
            'name' => 'sometimes|required|string|max:255',
            'description' => 'nullable|string',
            'base_price' => 'sometimes|required|numeric|min:0',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'is_available' => 'boolean',
            'attribute_option_ids' => 'nullable|array',
            'attribute_option_ids.*' => 'exists:attribute_options,id',
        ]);

        if ($request->hasFile('image')) {
            if ($product->image) {
                Storage::disk('public')->delete($product->image);
            }
            $validated['image'] = $request->file('image')->store('products', 'public');
        } else {
            unset($validated['image']);
        }

        $product->update(array_diff_key($validated, ['attribute_option_ids' => 1]));

        if (isset($validated['attribute_option_ids'])) {
            $product->attributeOptions()->sync($validated['attribute_option_ids']);
        }

        return redirect('/admin/products')->with('success', 'Product updated successfully');
    }

    /**
     * Remove the specified product from storage.
     */
    public function destroy(Product $product)
    {
        $product->delete();
        return redirect()->back()->with('success', 'Product deleted successfully');
    }
}