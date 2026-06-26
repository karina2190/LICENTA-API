<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Supplier;

class SupplierController extends Controller
{
    public function index() {
        return response()->json(Supplier::all());
    }

    public function store(Request $request) {
        $validated = $request->validate([
            'name' => 'required|unique:suppliers,name',
            'contact_person' => 'nullable|string',
            'phone' => 'nullable|string',
            'email' => 'nullable|email',
            'address' => 'nullable|string',
        ]);

        $supplier = Supplier::create($validated);
        return response()->json($supplier);
    }

    public function destroy($id) {
        Supplier::destroy($id);
        return response()->json(['message' => 'Furnizor șters']);
    }
}