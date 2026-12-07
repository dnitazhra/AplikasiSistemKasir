<?php

namespace App\Http\Controllers;

use App\Models\CafeTable;
use App\Models\Category;
use App\Models\Menu;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class KitchenController extends Controller
{
    public function products(Request $request): View
    {
        $search = $request->query('search', '');
        $categoryId = $request->query('category_id', '');
        $available = $request->query('available', '');

        $query = Menu::with('category');

        if ($search !== '') {
            $query->where('name', 'like', "%{$search}%");
        }

        if ($categoryId !== '') {
            $query->where('category_id', (int) $categoryId);
        }

        if ($available !== '') {
            $query->where('is_available', $available === '1');
        }

        $menus = $query->orderBy('name')->get();
        $categories = Category::orderBy('name')->get();

        $totalMenus = Menu::count();
        $totalAvailable = Menu::where('is_available', true)->count();
        $totalHabis = Menu::where('is_available', false)->count();

        return view('kitchen.products', compact(
            'menus', 'categories',
            'totalMenus', 'totalAvailable', 'totalHabis',
            'search', 'categoryId', 'available'
        ));
    }

    public function toggleProduct(Request $request, Menu $menu): JsonResponse
    {
        if (! in_array($request->user()?->role, ['admin', 'barista'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak. Hanya Admin dan Barista yang dapat mengubah status ketersediaan menu.',
            ], 403);
        }

        if (! $menu->is_available && $menu->stock <= 0) {
            return response()->json([
                'success' => false,
                'message' => "Stok {$menu->name} saat ini 0 (Habis). Tambah stok terlebih dahulu agar produk tersedia.",
            ], 422);
        }

        $menu->update(['is_available' => ! $menu->is_available]);

        return response()->json([
            'success' => true,
            'is_available' => $menu->is_available,
            'stock' => $menu->stock,
            'message' => $menu->is_available ? 'Menu diaktifkan (Tersedia)' : 'Menu ditandai Habis',
        ]);
    }

    public function index(Request $request): View
    {
        $statusFilter = $request->query('status', 'active');

        $query = Order::with(['user', 'cafeTable', 'orderDetails.menu', 'orderDetails.variants'])
            ->whereDate('created_at', today());

        if ($statusFilter === 'active') {
            $query->whereIn('kitchen_status', ['pending', 'cooking', 'ready']);
        } elseif (in_array($statusFilter, ['pending', 'cooking', 'ready', 'served', 'cancelled'])) {
            $query->where('kitchen_status', $statusFilter);
        }

        $orders = $query->orderBy('created_at', 'asc')->get();

        $counts = [
            'pending' => Order::whereDate('created_at', today())->where('kitchen_status', 'pending')->count(),
            'cooking' => Order::whereDate('created_at', today())->where('kitchen_status', 'cooking')->count(),
            'ready' => Order::whereDate('created_at', today())->where('kitchen_status', 'ready')->count(),
            'served' => Order::whereDate('created_at', today())->where('kitchen_status', 'served')->count(),
            'cancelled' => Order::whereDate('created_at', today())->where('kitchen_status', 'cancelled')->count(),
        ];

        return view('kitchen.index', compact('orders', 'counts', 'statusFilter'));
    }

    public function ordersJson(): JsonResponse
    {
        $orders = Order::with(['user', 'cafeTable', 'orderDetails.menu', 'orderDetails.variants'])
            ->whereDate('created_at', today())
            ->whereIn('kitchen_status', ['pending', 'cooking', 'ready'])
            ->orderBy('created_at', 'asc')
            ->get()
            ->map(function ($order) {
                return [
                    'id' => $order->id,
                    'order_number' => $order->order_number,
                    'order_type' => $order->order_type,
                    'table_number' => $order->cafeTable ? $order->cafeTable->table_number : null,
                    'cashier_name' => $order->user ? $order->user->name : '-',
                    'created_at_time' => $order->created_at->format('d/m/Y • H:i'),
                    'kitchen_status' => $order->kitchen_status,
                    'payment_status' => $order->payment_status,
                    'items' => $order->orderDetails->map(function ($detail) {
                        return [
                            'name' => $detail->menu->name,
                            'quantity' => $detail->quantity,
                            'notes' => $detail->notes,
                            'variants' => $detail->variants->pluck('variant_option_name')->toArray(),
                        ];
                    }),
                ];
            });

        $counts = [
            'pending' => Order::whereDate('created_at', today())->where('kitchen_status', 'pending')->count(),
            'cooking' => Order::whereDate('created_at', today())->where('kitchen_status', 'cooking')->count(),
            'ready' => Order::whereDate('created_at', today())->where('kitchen_status', 'ready')->count(),
            'cancelled' => Order::whereDate('created_at', today())->where('kitchen_status', 'cancelled')->count(),
        ];

        return response()->json([
            'success' => true,
            'orders' => $orders,
            'counts' => $counts,
            'server_time' => now()->format('H:i:s'),
        ]);
    }

    public function updateStatus(Request $request, Order $order): JsonResponse
    {
        // Admin is read-only on kitchen — only barista can update status
        if ($request->user()->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak. Admin hanya dapat memantau pesanan, bukan mengubah status.',
            ], 403);
        }

        if ($order->kitchen_status === 'cancelled' || $order->payment_status === 'cancelled') {
            return response()->json([
                'success' => false,
                'message' => 'Pesanan yang sudah dibatalkan tidak dapat diproses lagi.',
            ], 422);
        }

        $validated = $request->validate([
            'kitchen_status' => ['required', 'in:pending,cooking,ready,served'],
        ]);

        $allowedNextStatus = match ($order->kitchen_status) {
            'pending' => 'cooking',
            'cooking' => 'ready',
            'ready' => 'served',
            default => null,
        };

        if ($allowedNextStatus !== $validated['kitchen_status']) {
            return response()->json([
                'success' => false,
                'message' => 'Perubahan status harus dilakukan secara bertahap sesuai urutan proses pesanan.',
            ], 422);
        }

        $order->update([
            'kitchen_status' => $validated['kitchen_status'],
        ]);

        // If served and paid, check if table can be released
        if ($validated['kitchen_status'] === 'served' && $order->cafe_table_id && $order->payment_status === 'paid') {
            $this->releaseTableIfNoActiveOrders($order->cafe_table_id, $order->id);
        }

        return response()->json([
            'success' => true,
            'message' => 'Status pesanan berhasil diubah menjadi '.ucfirst($validated['kitchen_status']),
            'new_status' => $validated['kitchen_status'],
        ]);
    }

    /**
     * Batalkan pesanan dari modal detail (khusus Kasir).
     */
    public function cancelOrder(Request $request, Order $order): JsonResponse
    {
        if (! $request->user()->isCashier()) {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak. Hanya Kasir yang dapat membatalkan pesanan.',
            ], 403);
        }

        if ($order->kitchen_status === 'cancelled' || $order->payment_status === 'cancelled') {
            return response()->json([
                'success' => false,
                'message' => 'Pesanan ini sudah dibatalkan sebelumnya.',
            ], 422);
        }

        DB::transaction(function () use ($order) {
            $order->loadMissing('orderDetails');

            $qtyByMenu = [];
            foreach ($order->orderDetails as $detail) {
                $qtyByMenu[$detail->menu_id] = ($qtyByMenu[$detail->menu_id] ?? 0) + (int) $detail->quantity;
            }

            if (! empty($qtyByMenu)) {
                $menuIds = array_keys($qtyByMenu);
                sort($menuIds);
                $lockedMenus = Menu::whereIn('id', $menuIds)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                foreach ($qtyByMenu as $menuId => $qtyToRestore) {
                    $menu = $lockedMenus->get($menuId);
                    if ($menu) {
                        $menu->restoreStock($qtyToRestore);
                    }
                }
            }

            $order->update([
                'kitchen_status' => 'cancelled',
                'payment_status' => 'cancelled',
            ]);

            if ($order->cafe_table_id) {
                $this->releaseTableIfNoActiveOrders($order->cafe_table_id, $order->id);
            }
        });

        return response()->json([
            'success' => true,
            'message' => 'Pesanan #'.$order->order_number.' berhasil dibatalkan.',
        ]);
    }

    /**
     * Kembalikan status meja ke available apabila tidak ada pesanan aktif atau bill pending lainnya.
     */
    protected function releaseTableIfNoActiveOrders(int $tableId, int $excludeOrderId): void
    {
        $hasOtherActiveOrders = Order::where('cafe_table_id', $tableId)
            ->where('id', '!=', $excludeOrderId)
            ->where(function ($query) {
                $query->where('payment_status', 'pending')
                    ->orWhereIn('kitchen_status', ['pending', 'cooking', 'ready']);
            })
            ->exists();

        if (! $hasOtherActiveOrders) {
            $table = CafeTable::find($tableId);
            if ($table && $table->status === 'occupied') {
                $table->update(['status' => 'available']);
            }
        }
    }
}
