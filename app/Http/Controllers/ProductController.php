<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProductController extends Controller
{
    public function index()
    {
        $products = Product::with(['category', 'materials'])->get();
        return response()->json($products);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'category_id' => 'nullable|exists:categories,id',
            'description' => 'nullable|string',
            'sale_price' => 'required|numeric|min:0',
            'labor_cost' => 'required|numeric|min:0',
            'indirect_costs' => 'required|numeric|min:0',
            'image' => 'nullable|image|max:2048', 
            'materials' => 'nullable|json', 
        ]);

        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('products', 'public');
        }

        $product = Product::create([
            'name' => $validated['name'],
            'category_id' => $validated['category_id'],
            'description' => $validated['description'],
            'sale_price' => $validated['sale_price'],
            'labor_cost' => $validated['labor_cost'],
            'indirect_costs' => $validated['indirect_costs'],
            'image_path' => $imagePath,
        ]);

        if (!empty($validated['materials'])) {
            $materialsArray = json_decode($validated['materials'], true);
            $syncData = [];
            
            foreach ($materialsArray as $material) {
                $syncData[$material['material_id']] = ['quantity_needed' => $material['quantity_needed']];
            }
            
            $product->materials()->sync($syncData);
        }

        return response()->json(['message' => 'Produs creat cu succes!', 'product' => $product->load(['category', 'materials'])], 201);
    }

    public function update(Request $request, $id)
    {
        $product = Product::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'category_id' => 'nullable|exists:categories,id',
            'description' => 'nullable|string',
            'sale_price' => 'required|numeric|min:0',
            'labor_cost' => 'required|numeric|min:0',
            'indirect_costs' => 'required|numeric|min:0',
            'image' => 'nullable|image|max:2048',
            'materials' => 'nullable|json',
        ]);

        if ($request->hasFile('image')) {
            if ($product->image_path) {
                Storage::disk('public')->delete($product->image_path);
            }
            $product->image_path = $request->file('image')->store('products', 'public');
        }

        $product->update([
            'name' => $validated['name'],
            'category_id' => $validated['category_id'],
            'description' => $validated['description'],
            'sale_price' => $validated['sale_price'],
            'labor_cost' => $validated['labor_cost'],
            'indirect_costs' => $validated['indirect_costs'],
        ]);

        if (!empty($validated['materials'])) {
            $materialsArray = json_decode($validated['materials'], true);
            $syncData = [];
            foreach ($materialsArray as $material) {
                $syncData[$material['material_id']] = ['quantity_needed' => $material['quantity_needed']];
            }
            $product->materials()->sync($syncData);
        }

        return response()->json(['message' => 'Produs actualizat!', 'product' => $product->load(['category', 'materials'])]);
    }

    public function destroy($id)
    {
        $product = Product::findOrFail($id);

        if ($product->image_path) {
            Storage::disk('public')->delete($product->image_path);
        }

        $product->delete();

        return response()->json(['message' => 'Produs șters cu succes!']);
    }

    public function publicCategories()
    {
        $categories = \App\Models\Category::where('type', 'product')->get();
        return response()->json($categories);
    }
}