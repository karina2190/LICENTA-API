<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

class AuthenticatedSessionController extends Controller
{
    public function store(LoginRequest $request): \Illuminate\Http\Response|\Illuminate\Http\JsonResponse
    {
        $request->authenticate(); 

        if (! $request->user()->hasVerifiedEmail()) {
            Auth::guard('web')->logout(); 
            $request->session()->invalidate();
            $request->session()->regenerateToken(); 

            return response()->json([
                'error_type' => 'unverified_email',
                'message' => 'Trebuie să îți validezi adresa de email înainte de a te conecta!'
            ], 403);
        }

        $request->session()->regenerate(); 
        return response()->noContent(); 
    }

    public function destroy(Request $request): Response
    {
        Auth::guard('web')->logout(); 

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return response()->noContent();
    }
}
