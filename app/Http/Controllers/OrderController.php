<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\OrderItem; 
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash; 
use Illuminate\Support\Str; 
use Illuminate\Support\Facades\Mail;
use App\Mail\OrderStatusMail;

class OrderController extends Controller
{
    public function index()
    {
        $orders = Order::with(['user', 'items.product'])->orderBy('created_at', 'desc')->get();
        return response()->json($orders);
    }

    public function updateStatus(Request $request, $id)
    {
        $validated = $request->validate([
            'status' => 'required|string', 
            'force'  => 'nullable' 
        ]);

        $order = Order::with('items.product.materials', 'user')->findOrFail($id);
        $oldStatus = $order->status;
        $newStatus = $validated['status'];
        
        $force = filter_var($request->input('force', false), FILTER_VALIDATE_BOOLEAN);

        if ($oldStatus === 'in asteptare' && $newStatus === 'in lucru') {
            $materialsNeeded = [];
            foreach ($order->items as $item) {
                $product = $item->product;
                $quantityOrdered = $item->quantity;

                if ($product && $product->materials) {
                    foreach ($product->materials as $material) {
                        $qtyNeeded = $material->pivot->quantity_needed * $quantityOrdered;
                        
                        if (!isset($materialsNeeded[$material->id])) {
                            $materialsNeeded[$material->id] = ['model' => $material, 'needed' => 0];
                        }
                        $materialsNeeded[$material->id]['needed'] += $qtyNeeded;
                    }
                }
            }

            if (!$force) {
                $missingMaterials = [];
                foreach ($materialsNeeded as $matId => $data) {
                    $material = $data['model'];
                    $needed = $data['needed'];
                    
                    if ($material->current_stock < $needed) {
                        $lipsa = $needed - $material->current_stock;
                        $missingMaterials[] = "• {$material->name} (Necesar: {$needed} {$material->unit} | Lipsă: {$lipsa} {$material->unit})";
                    }
                }

                if (count($missingMaterials) > 0) {
                    $message = "ATENTIE! Lipsa stoc pentru aceasta comanda:\n\n" . 
                               implode("\n", $missingMaterials) . 
                               "\n\nDaca fortezi preluarea, materialele lipsa se vor epuiza (stocul va ajunge la 0). Continui?";
                    
                    return response()->json(['warning' => true, 'message' => $message], 409);
                }
            }

            DB::transaction(function () use ($materialsNeeded, $order) {
                foreach ($materialsNeeded as $matId => $data) {
                    $material = $data['model'];
                    $needed = $data['needed'];
                    
                    $newStock = $material->current_stock - $needed;
                    if ($newStock < 0) $newStock = 0;

                    $material->update(['current_stock' => $newStock]);

                    StockMovement::create([
                        'material_id' => $material->id,
                        'type' => 'out',
                        'quantity' => $needed,
                        'reason' => "Consum producție pentru Comanda #" . $order->id . ($newStock === 0 ? " (Stoc Epuizat)" : "")
                    ]);
                }
            });
        }

        if ($oldStatus === 'in lucru' && str_starts_with($newStatus, 'anulata')) {
            
            $materialsToReturn = [];
            foreach ($order->items as $item) {
                $product = $item->product;
                $quantityOrdered = $item->quantity;

                if ($product && $product->materials) {
                    foreach ($product->materials as $material) {
                        $qtyReturn = $material->pivot->quantity_needed * $quantityOrdered;
                        
                        if (!isset($materialsToReturn[$material->id])) {
                            $materialsToReturn[$material->id] = ['model' => $material, 'return_qty' => 0];
                        }
                        $materialsToReturn[$material->id]['return_qty'] += $qtyReturn;
                    }
                }
            }

            DB::transaction(function () use ($materialsToReturn, $order) {
                foreach ($materialsToReturn as $matId => $data) {
                    $material = $data['model'];
                    $returnQty = $data['return_qty'];
                    
                    $newStock = $material->current_stock + $returnQty;
                    $material->update(['current_stock' => $newStock]);

                    StockMovement::create([
                        'material_id' => $material->id,
                        'type' => 'in',
                        'quantity' => $returnQty,
                        'reason' => "Stornare materiale (Comanda #" . $order->id . " a fost anulată din producție)"
                    ]);
                }
            });
        }

        $order->update(['status' => $newStatus]);

        if (in_array($newStatus, ['in lucru', 'finalizat'])) {
            $emailClient = $order->customer_email ?? ($order->user->email ?? null);
            
            if ($emailClient) {
                $statusMessage = ($newStatus === 'in lucru') 
                    ? 'Comanda ta a intrat în producție!' 
                    : 'Comanda ta este finalizată și gata de livrare!';

                try {
                    Mail::to($emailClient)->send(new OrderStatusMail($order, $statusMessage));
                } catch (\Exception $e) {
                    \Log::error("Eroare trimitere mail comanda: " . $e->getMessage());
                }
            }
        }

        return response()->json([
            'message' => 'Status actualizat cu succes!', 
            'order' => $order
        ]);
    }

    public function storePublicOrder(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => 'required|string|max:20',
            'shipping_address' => 'required|string',
            'billing_address' => 'required|string',
            'total_amount' => 'required|numeric',
            'items' => 'required|array',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.price' => 'required|numeric',
        ]);

        DB::beginTransaction();

        try {
            $user = User::firstOrCreate(
                ['email' => $validated['email']],
                [
                    'name' => $validated['name'],
                    'password' => Hash::make(Str::random(16)), 
                    'role' => 'client',
                    'phone' => $validated['phone'],
                ]
            );

            $order = Order::create([
                'user_id' => $user->id,
                'status' => 'in asteptare',
                'total_amount' => $validated['total_amount'],
                'billing_address' => $validated['billing_address'],
                'shipping_address' => $validated['shipping_address'],
                'customer_phone' => $validated['phone'],
            ]);

            foreach ($validated['items'] as $item) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $item['product_id'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['price'],
                ]);
            }

            DB::commit();

            return response()->json([
                'message' => 'Comanda a fost trimisă cu succes către atelier!',
                'order' => $order
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Eroare la salvarea comenzii.',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}