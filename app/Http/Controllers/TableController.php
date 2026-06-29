<?php

namespace App\Http\Controllers;

use App\Models\Table;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class TableController extends Controller
{
    /**
     * Display a listing of tables.
     */
    public function index()
    {
        $tables = Table::all();
        return Inertia::render('Admin/Tables/Index', [
            'tables' => $tables
        ]);
    }

    /**
     * Store a newly created table.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'table_number' => 'required|string|unique:tables,table_number',
            'status' => [Rule::in(['empty', 'occupied'])],
        ]);

        // Auto-generate initial QR token
        $validated['qr_code_token'] = Str::random(32);

        Table::create($validated);

        return redirect()->back()->with('success', 'Table created successfully');
    }

    /**
     * Update the specified table.
     */
    public function update(Request $request, Table $table)
    {
        $validated = $request->validate([
            'table_number' => ['sometimes', 'required', 'string', Rule::unique('tables')->ignore($table->id)],
            'status' => ['sometimes', 'required', Rule::in(['empty', 'occupied'])],
        ]);

        $table->update($validated);

        return redirect()->back()->with('success', 'Table updated successfully');
    }

    /**
     * Remove the specified table from storage.
     */
    public function destroy(Table $table)
    {
        $table->delete();
        return redirect()->back()->with('success', 'Table deleted successfully');
    }

    /**
     * Regenerate the dynamic QR code token for a table.
     */
    public function regenerateToken(Table $table)
    {
        $table->update([
            'qr_code_token' => Str::random(32)
        ]);

        return redirect()->back()->with('success', 'QR Code token regenerated successfully');
    }

    /**
     * Update table status (empty/occupied).
     */
    public function updateStatus(Request $request, Table $table)
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['empty', 'occupied'])],
        ]);

        $table->update([
            'status' => $validated['status']
        ]);

        return redirect()->back()->with('success', 'Table status updated successfully');
    }
}
