<?php

namespace App\Http\Controllers;

use App\Models\Position;
use Illuminate\Http\Request;

class PositionController extends Controller
{
    public function index()
    {
        $positions = Position::orderBy('name', 'asc')->get();
        return response()->json($positions);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:positions,name',
            'description' => 'nullable|string',
            'schedule' => 'nullable|string|max:255',
            'responsibilities' => 'nullable|string',
            'skills' => 'nullable|string',
            'base_salary' => 'required|numeric|min:0',
            'performance_bonus' => 'nullable|numeric|min:0',
            'benefits' => 'nullable|string',
        ]);

        $position = Position::create($validated);
        return response()->json(['message' => 'Funcția a fost adăugată!', 'position' => $position], 201);
    }

    public function update(Request $request, $id)
    {
        $position = Position::findOrFail($id);
        
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:positions,name,' . $id,
            'description' => 'nullable|string',
            'schedule' => 'nullable|string|max:255',
            'responsibilities' => 'nullable|string',
            'skills' => 'nullable|string',
            'base_salary' => 'required|numeric|min:0',
            'performance_bonus' => 'nullable|numeric|min:0',
            'benefits' => 'nullable|string',
        ]);

        $position->update($validated);
        return response()->json(['message' => 'Postul a fost actualizat!']);
    }

    public function destroy($id)
    {
        $position = Position::findOrFail($id);
        $position->delete();
        return response()->json(['message' => 'Postul a fost șters!']);
    }
}