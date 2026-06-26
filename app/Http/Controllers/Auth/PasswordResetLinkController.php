<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;

class PasswordResetLinkController extends Controller
{
    /**
     * Handle an incoming password reset link request.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(Request $request): \Illuminate\Http\JsonResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        \Illuminate\Support\Facades\Password::broker()->sendResetLink(
            $request->only('email')
        );

        return response()->json([
            'status' => 'Dacă adresa introdusă există în sistemul nostru, vei primi un link de resetare în scurt timp.'
        ]);
    }
}
