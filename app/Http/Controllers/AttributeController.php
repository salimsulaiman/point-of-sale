<?php

namespace App\Http\Controllers;

use App\Models\Attribute;
use App\Models\AttributeOption;
use Illuminate\Http\Request;
use Inertia\Inertia;

class AttributeController extends Controller
{
    /**
     * Display a listing of attributes.
     */
    public function index()
    {
        $attributes = Attribute::with('options')->get();
        return Inertia::render('Admin/Attributes/Index', [
            'attributes' => $attributes
        ]);
    }

    /**
     * Store a newly created attribute.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:attributes,name',
            'options' => 'nullable|array',
            'options.*.option_value' => 'required|string',
            'options.*.additional_price' => 'nullable|numeric|min:0',
        ]);

        $attribute = Attribute::create([
            'name' => $validated['name']
        ]);

        if (!empty($validated['options'])) {
            foreach ($validated['options'] as $optionData) {
                $attribute->options()->create([
                    'option_value' => $optionData['option_value'],
                    'additional_price' => $optionData['additional_price'] ?? 0.00
                ]);
            }
        }

        return redirect()->back()->with('success', 'Attribute created successfully');
    }

    /**
     * Update the specified attribute.
     */
    public function update(Request $request, Attribute $attribute)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:attributes,name,' . $attribute->id,
        ]);

        $attribute->update($validated);

        return redirect()->back()->with('success', 'Attribute updated successfully');
    }

    /**
     * Remove the specified attribute from storage.
     */
    public function destroy(Attribute $attribute)
    {
        $attribute->delete();
        return redirect()->back()->with('success', 'Attribute deleted successfully');
    }

    /**
     * Add options to an existing attribute.
     */
    public function addOptions(Request $request, Attribute $attribute)
    {
        $validated = $request->validate([
            'options' => 'required|array',
            'options.*.option_value' => 'required|string',
            'options.*.additional_price' => 'nullable|numeric|min:0',
        ]);

        foreach ($validated['options'] as $optionData) {
            $attribute->options()->create([
                'option_value' => $optionData['option_value'],
                'additional_price' => $optionData['additional_price'] ?? 0.00
            ]);
        }

        return redirect()->back()->with('success', 'Options added successfully');
    }

    /**
     * Update an attribute option.
     */
    public function updateOption(Request $request, AttributeOption $option)
    {
        $validated = $request->validate([
            'option_value' => 'sometimes|required|string',
            'additional_price' => 'sometimes|required|numeric|min:0',
        ]);

        $option->update($validated);

        return redirect()->back()->with('success', 'Option updated successfully');
    }

    /**
     * Delete an attribute option.
     */
    public function destroyOption(AttributeOption $option)
    {
        $option->delete();
        return redirect()->back()->with('success', 'Option deleted successfully');
    }
}
