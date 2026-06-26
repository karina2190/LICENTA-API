<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Order;
use App\Models\Material;
use App\Models\Employee;
use Illuminate\Support\Facades\DB;

class AnalyticsController extends Controller
{
    public function getKpis()
    { 
        $completedOrders = Order::with(['items.product.materials']) 
        ->where('status', 'finalizat')
        ->get();

        $revenue = 0;
        $totalCosts = 0;

        foreach ($completedOrders as $order) {
            $revenue += $order->total_amount;

            foreach ($order->items as $item) {
                $product = $item->product;

                if ($product) {
                    $materialsCost = 0;
                    foreach ($product->materials as $material) {
                        $materialsCost += $material->unit_price * $material->pivot->quantity_needed;
                    }

                    $productCost = $product->labor_cost + $product->indirect_costs + $materialsCost;

                    $totalCosts += ($productCost * $item->quantity);
                }
            }
        }

        $netProfit = $revenue - $totalCosts;
-
        $stockValue = Material::selectRaw('SUM(current_stock * unit_price) as total_value')->value('total_value');

        $hrCosts = Employee::where('is_active', 1)->sum('salary');

        $salesData = Order::selectRaw("SUM(total_amount) as total, to_char(created_at, 'YYYY-MM') as month")
        ->where('status', 'finalizat')
            ->where('created_at', '>=', now()->subMonths(6)) 
            ->groupBy('month')
            ->orderBy('month', 'asc')
            ->get();

        $topProducts = DB::table('order_items')
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->join('products', 'order_items.product_id', '=', 'products.id')
            ->select('products.name', DB::raw('SUM(order_items.quantity) as total_sold'))
            ->where('status', 'finalizat')
            ->groupBy('products.name')
            ->orderByDesc('total_sold')
            ->limit(5)
            ->get();

        return response()->json([
            'kpis' => [
                'revenue' => round((float) $revenue, 2),
                'netProfit' => round((float) $netProfit, 2),
                'stockValue' => round((float) $stockValue, 2),
                'hrCosts' => round((float) $hrCosts, 2),
            ],
            'charts' => [
                'salesData' => $salesData,
                'topProducts' => $topProducts,
            ]
        ]);
    }
}