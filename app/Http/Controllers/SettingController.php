<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    /**
     * Update the tax rate setting.
     */
    public function updateTaxRate(Request $request)
    {
        $validated = $request->validate([
            'tax_rate' => 'required|numeric|min:0|max:100',
        ]);

        Setting::setVal('tax_rate', strval($validated['tax_rate']));

        if ($request->wantsJson()) {
            return response()->json([
                'message' => 'Tax rate updated successfully',
                'tax_rate' => floatval($validated['tax_rate'])
            ]);
        }

        return redirect()->back()->with('success', 'Tax rate updated successfully');
    }
}
