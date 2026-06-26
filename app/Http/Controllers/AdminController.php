<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;

class AdminController extends Controller
{
    public function createUser(Request $request)
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => 'user', 
        ]);

        return response()->json([
            'message' => 'Utilizator creat cu succes de către administrator!', 
            'user' => $user
        ], 201);
    }

    public function destroy($id) {
        $user = User::findOrFail($id);
    
        $adminCount = User::where('role', 'admin')->count();
        
        if ($adminCount <= 1 && $user->role === 'admin') {
            return response()->json(['message' => 'Nu poti șterge singurul cont de admin'], 403);
        }
    
        $user->delete();
        return response()->json(['message' => 'Cont sters cu succes']);
    }
}