<?php

namespace App\Http\Controllers;

use App\Models\StockMovement;
use App\Models\Category;
use App\Models\Material;
use Illuminate\Http\Request;

class InventoryController extends Controller
{
    public function getCategories()
    {
        $categories = \App\Models\Category::where('type', 'material')
                                          ->orWhereNull('type') 
                                          ->get();
                                          
        return response()->json($categories);
    }

    public function storeCategory(Request $request) 
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|string|in:material,product',
            'description' => 'nullable|string'
        ]);
        
        $exists = \App\Models\Category::where('name', $validated['name'])
                                      ->where('type', $validated['type'])
                                      ->first();
                                      
        if ($exists) {
            return response()->json([
                'message' => 'Această categorie (' . $validated['type'] . ') există deja.'
            ], 422);
        }

        $category = \App\Models\Category::create($validated);
        
        return response()->json($category, 201); 
    }

    public function deleteCategory($id) {
        Category::destroy($id);
        return response()->json(['message' => 'Categorie ștearsă']);
    }

    public function getMaterials() {
        return response()->json(Material::with(['category', 'movements', 'supplier'])->get());
    }

    public function storeMaterial(Request $request) {
        $validated = $request->validate([
            'category_id'   => 'required|exists:categories,id',
            'supplier_id'   => 'nullable|exists:suppliers,id',
            'name'          => 'required',
            'unit'          => 'required',
            'current_stock' => 'required|numeric',
            'min_stock'     => 'required|numeric',
            'unit_price'    => 'required|numeric',
        ]);

        $material = Material::create($validated);

        StockMovement::create([
            'material_id' => $material->id,
            'type'        => 'in',
            'quantity'    => $material->current_stock,
            'reason'      => 'Stoc inițial la adăugare sistem'
        ]);

        return response()->json($material->load(['category', 'movements', 'supplier']));
    }

    public function updateMaterial(Request $request, $id) {
        $material = Material::findOrFail($id);
        
        $oldStock = $material->current_stock;

        $material->update($request->all());

        $newStock = $material->current_stock;
        
        $difference = $newStock - $oldStock;

        if ($difference > 0) {
            StockMovement::create([
                'material_id' => $material->id,
                'type'        => 'in',
                'quantity'    => abs($difference), 
                'reason'      => 'Intrare stoc'
            ]);
        } elseif ($difference < 0) {
            StockMovement::create([
                'material_id' => $material->id,
                'type'        => 'out',
                'quantity'    => abs($difference),
                'reason'      => 'Ieșire stoc'
            ]);
        }

        return response()->json($material->load(['category', 'movements', 'supplier']));
    }

    public function deleteMaterial($id) {
        Material::destroy($id);
        return response()->json(['message' => 'Material șters']);
    }
}