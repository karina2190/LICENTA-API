<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Models\User; 
use Illuminate\Auth\Events\Verified;

use App\Http\Controllers\ProductController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\PositionController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\AnalyticsController;


Route::controller(ProductController::class)->group(function () {
    Route::get('/store/products', 'index');
    Route::get('/store/categories', 'publicCategories');
});

Route::post('/store/checkout', [OrderController::class, 'storePublicOrder']);

Route::middleware(['auth:sanctum'])->get('/user', function (Request $request) {
    return $request->user();
});

Route::post('/check-email', function (Request $request) {
    $exists = User::where('email', $request->email)->exists();
    return $exists 
        ? response()->json(['message' => 'Acest email este deja folosit.'], 422)
        : response()->json(['message' => 'Email disponibil.']);
});

Route::get('/verify-email/{id}/{hash}', function (Request $request, $id, $hash) {
    $user = User::findOrFail($id);

    if (! hash_equals((string) $hash, sha1($user->getEmailForVerification()))) {
        return response()->json(['message' => 'Link invalid sau corupt.'], 403);
    }

    if ($user->hasVerifiedEmail()) {
        return response()->json(['message' => 'Emailul este deja verificat!']);
    }

    $user->markEmailAsVerified();
    event(new Verified($user));

    return response()->json(['message' => 'Email verificat cu succes!']);
})->middleware(['signed'])->name('api.verification.verify');

Route::post('/resend-verification', function (Request $request) {
    $request->validate(['email' => 'required|email']);
    $user = User::where('email', $request->email)->first();
    
    if ($user && !$user->hasVerifiedEmail()) {
        $user->sendEmailVerificationNotification();
        return response()->json(['message' => 'Un nou link a fost trimis pe emailul tău!']);
    }
    
    return response()->json(['message' => 'Email invalid sau deja validat.'], 400);
})->middleware('throttle:6,1');

Route::middleware(['auth:sanctum'])->group(function () {
    
    Route::get('/my-orders', function (Request $request) {
        return response()->json(
            \App\Models\Order::with('items.product')
                ->where('user_id', $request->user()->id)
                ->orderBy('created_at', 'desc')
                ->get()
        );
    });

    Route::put('/my-profile', function (Request $request) {
        $validated = $request->validate([
            'phone' => 'nullable|string|max:20',
            'shipping_address' => 'nullable|string',
            'billing_details' => 'nullable|string',
        ]);

        $user = $request->user();
        $user->update($validated);

        return response()->json(['message' => 'Profil actualizat cu succes!', 'user' => $user]);
    });
});

Route::middleware(['auth:sanctum', 'admin'])->group(function () {

    Route::get('/admin/analytics/kpis', [AnalyticsController::class, 'getKpis']);
    
    Route::post('/admin/users', [AdminController::class, 'createUser']);
    Route::delete('/admin/users/{id}', [AdminController::class, 'destroy']);

    Route::controller(EmployeeController::class)->group(function () {
        Route::get('/admin/employees', 'index');
        Route::post('/admin/employees', 'store');
        Route::put('/admin/employees/{id}', 'update');
        Route::delete('/admin/employees/{id}', 'destroy');
    });
    
    Route::controller(PositionController::class)->group(function () {
        Route::get('/admin/positions', 'index');
        Route::post('/admin/positions', 'store');
        Route::put('/admin/positions/{id}', 'update');
        Route::delete('/admin/positions/{id}', 'destroy');
    });

    Route::controller(InventoryController::class)->group(function () {
        Route::get('/admin/categories', 'getCategories');
        Route::post('/admin/categories', 'storeCategory');
        Route::delete('/admin/categories/{id}', 'deleteCategory');

        Route::get('/admin/materials', 'getMaterials');
        Route::post('/admin/materials', 'storeMaterial');
        Route::put('/admin/materials/{id}', 'updateMaterial');
        Route::delete('/admin/materials/{id}', 'deleteMaterial');
    });

    Route::controller(SupplierController::class)->group(function () {
        Route::get('/admin/suppliers', 'index');
        Route::post('/admin/suppliers', 'store');
        Route::delete('/admin/suppliers/{id}', 'destroy');
    });

    Route::controller(ProductController::class)->group(function () {
        Route::get('/products', 'index');
        Route::post('/products', 'store');
        Route::post('/products/{id}', 'update');
        Route::delete('/products/{id}', 'destroy');
    });

    Route::get('/product-categories', function () {
        return response()->json(\App\Models\Category::where('type', 'product')->get());
    });

    Route::controller(OrderController::class)->group(function () {
        Route::get('/orders', 'index');
        Route::put('/orders/{id}/status', 'updateStatus');
    });
});