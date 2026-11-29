<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\User;
use Illuminate\Http\Request;

class MCPController extends Controller
{
    /**
     * List all orders for the authenticated user
     */
    public function listOrders(Request $request)
    {
        $user = $request->user();
        $limit = min($request->query('limit', 50), 100); // Max 100
        $offset = $request->query('offset', 0);

        $query = Order::query();

        // Filter by tenant
        if ($user->tenant_id) {
            $query->where('tenant_id', $user->tenant_id);
        }

        // Filter by user permissions
        if ($user->role === 'sales') {
            $query->where('created_by', $user->id);
        } elseif ($user->role === 'reseller') {
            $query->where('reseller_id', $user->id);
        }
        // admin and operator see all

        $total = $query->count();
        $orders = $query->orderByDesc('created_at')
            ->offset($offset)
            ->limit($limit)
            ->get()
            ->map(function ($order) {
                return [
                    'id' => $order->id,
                    'reference' => $order->reference,
                    'client_id' => $order->client_id,
                    'client_name' => $order->client?->name,
                    'status' => $order->status,
                    'total_amount' => $order->total_amount,
                    'created_at' => $order->created_at->toIso8601String(),
                    'updated_at' => $order->updated_at->toIso8601String(),
                ];
            });

        return response()->json([
            'success' => true,
            'total' => $total,
            'limit' => $limit,
            'offset' => $offset,
            'data' => $orders,
        ]);
    }

    /**
     * Get specific order
     */
    public function getOrder(Request $request, $id)
    {
        $user = $request->user();

        $query = Order::where('id', $id);

        if ($user->tenant_id) {
            $query->where('tenant_id', $user->tenant_id);
        }

        $order = $query->first();

        if (!$order) {
            return response()->json(['error' => 'Order not found'], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $order,
        ]);
    }

    /**
     * List all clients
     */
    public function listClients(Request $request)
    {
        $user = $request->user();
        $limit = min($request->query('limit', 50), 100);
        $offset = $request->query('offset', 0);

        $query = User::where('role', '!=', 'admin')
            ->where('role', '!=', 'operator');

        if ($user->tenant_id) {
            $query->where('tenant_id', $user->tenant_id);
        }

        $total = $query->count();
        $clients = $query->orderByDesc('created_at')
            ->offset($offset)
            ->limit($limit)
            ->get()
            ->map(function ($client) {
                return [
                    'id' => $client->id,
                    'name' => $client->nomComplet,
                    'email' => $client->email,
                    'phone' => $client->phone ?? null,
                    'total_orders' => $client->orders()->count(),
                    'total_spent' => $client->orders()->sum('total_amount'),
                    'created_at' => $client->created_at->toIso8601String(),
                ];
            });

        return response()->json([
            'success' => true,
            'total' => $total,
            'data' => $clients,
        ]);
    }

    /**
     * Get specific client
     */
    public function getClient(Request $request, $id)
    {
        $user = $request->user();

        $query = User::where('id', $id);

        if ($user->tenant_id) {
            $query->where('tenant_id', $user->tenant_id);
        }

        $client = $query->first();

        if (!$client) {
            return response()->json(['error' => 'Client not found'], 404);
        }

        $orders = $client->orders()
            ->orderByDesc('created_at')
            ->limit(10)
            ->get()
            ->map(function ($order) {
                return [
                    'id' => $order->id,
                    'reference' => $order->reference,
                    'amount' => $order->total_amount,
                    'status' => $order->status,
                    'date' => $order->created_at->toIso8601String(),
                ];
            });

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $client->id,
                'name' => $client->nomComplet,
                'email' => $client->email,
                'phone' => $client->phone,
                'total_orders' => $client->orders()->count(),
                'total_spent' => $client->orders()->sum('total_amount'),
                'recent_orders' => $orders,
                'created_at' => $client->created_at->toIso8601String(),
            ]
        ]);
    }

    /**
     * List products
     */
    public function listProducts(Request $request)
    {
        $user = $request->user();
        $limit = min($request->query('limit', 50), 100);
        $offset = $request->query('offset', 0);

        $query = \App\Models\Product::query();

        if ($user->tenant_id) {
            $query->where('tenant_id', $user->tenant_id);
        }

        $total = $query->count();
        $products = $query->offset($offset)
            ->limit($limit)
            ->get()
            ->map(function ($product) {
                return [
                    'id' => $product->id,
                    'name' => $product->name,
                    'description' => $product->description,
                    'price' => $product->price,
                    'stock' => $product->stock ?? 0,
                    'category' => $product->category,
                ];
            });

        return response()->json([
            'success' => true,
            'total' => $total,
            'data' => $products,
        ]);
    }

    /**
     * Revenue report
     */
    public function revenueReport(Request $request)
    {
        $user = $request->user();
        $period = $request->query('period', 'month'); // day, week, month, year

        // Calculate date range
        $now = now();
        $from = match($period) {
            'day' => $now->copy()->startOfDay(),
            'week' => $now->copy()->startOfWeek(),
            'month' => $now->copy()->startOfMonth(),
            'year' => $now->copy()->startOfYear(),
            default => $now->copy()->startOfMonth(),
        };

        $query = Order::whereBetween('created_at', [$from, $now]);

        if ($user->tenant_id) {
            $query->where('tenant_id', $user->tenant_id);
        }

        $totalRevenue = $query->sum('total_amount');
        $orderCount = $query->count();
        $avgOrderValue = $orderCount > 0 ? $totalRevenue / $orderCount : 0;

        // Revenue by status
        $byStatus = Order::whereBetween('created_at', [$from, $now])
            ->where('tenant_id', $user->tenant_id)
            ->groupBy('status')
            ->selectRaw('status, count(*) as count, sum(total_amount) as total')
            ->get();

        return response()->json([
            'success' => true,
            'period' => $period,
            'from' => $from->toIso8601String(),
            'to' => $now->toIso8601String(),
            'total_revenue' => $totalRevenue,
            'order_count' => $orderCount,
            'avg_order_value' => round($avgOrderValue, 2),
            'by_status' => $byStatus->map(function ($item) {
                return [
                    'status' => $item->status,
                    'count' => $item->count,
                    'total' => $item->total,
                ];
            }),
        ]);
    }

    /**
     * Sales report
     */
    public function salesReport(Request $request)
    {
        $user = $request->user();
        $period = $request->query('period', 'month');

        $now = now();
        $from = match($period) {
            'day' => $now->copy()->startOfDay(),
            'week' => $now->copy()->startOfWeek(),
            'month' => $now->copy()->startOfMonth(),
            'year' => $now->copy()->startOfYear(),
            default => $now->copy()->startOfMonth(),
        };

        $query = Order::whereBetween('created_at', [$from, $now]);

        if ($user->tenant_id) {
            $query->where('tenant_id', $user->tenant_id);
        }

        // Top clients
        $topClients = $query->groupBy('client_id')
            ->selectRaw('client_id, count(*) as count, sum(total_amount) as total')
            ->orderByDesc('total')
            ->limit(10)
            ->get();

        return response()->json([
            'success' => true,
            'period' => $period,
            'top_clients' => $topClients,
        ]);
    }

    /**
     * Analytics report
     */
    public function analyticsReport(Request $request)
    {
        $user = $request->user();

        $query = Order::query();
        if ($user->tenant_id) {
            $query->where('tenant_id', $user->tenant_id);
        }

        $thirtyDaysAgo = now()->subDays(30);
        $recentOrders = $query->where('created_at', '>=', $thirtyDaysAgo)->count();
        $recentRevenue = Order::where('tenant_id', $user->tenant_id)
            ->where('created_at', '>=', $thirtyDaysAgo)
            ->sum('total_amount');

        return response()->json([
            'success' => true,
            'summary' => [
                'total_orders' => $query->count(),
                'total_clients' => User::where('tenant_id', $user->tenant_id)->count(),
                'total_revenue' => $query->sum('total_amount'),
                'orders_30_days' => $recentOrders,
                'revenue_30_days' => $recentRevenue,
            ]
        ]);
    }
}
