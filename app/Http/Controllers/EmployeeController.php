<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use Illuminate\Http\Request;

class EmployeeController extends Controller
{
    public function index()
    {
        $employees = Employee::orderBy('created_at', 'desc')->get();
        return response()->json($employees);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'first_name' => 'required|string|max:255',
            'last_name'  => 'required|string|max:255',
            'email'      => 'nullable|email|max:255',
            'phone'      => 'nullable|string|max:20',
            'job_title'  => 'required|string|max:255',
            'salary'     => 'required|numeric|min:0',
            'hire_date'  => 'required|date',
            'is_active'  => 'boolean',
        ]);

        $employee = Employee::create($validated);
        return response()->json(['message' => 'Angajatul a fost adăugat!', 'employee' => $employee], 201);
    }

    public function update(Request $request, $id)
    {
        $employee = Employee::findOrFail($id); 
        
        $validated = $request->validate([
            'first_name' => 'required|string|max:255',
            'last_name'  => 'required|string|max:255',
            'email'      => 'nullable|email|max:255',
            'phone'      => 'nullable|string|max:20',
            'job_title'  => 'required|string|max:255',
            'salary'     => 'required|numeric|min:0',
            'hire_date'  => 'required|date',
            'is_active'  => 'boolean',
        ]);

        $employee->update($validated);
        return response()->json(['message' => 'Datele angajatului au fost actualizate!']);
    }

    public function destroy($id)
    {
        $employee = Employee::findOrFail($id); 
        $employee->delete(); 
        return response()->json(['message' => 'Angajatul a fost șters din sistem!']);
    }
}