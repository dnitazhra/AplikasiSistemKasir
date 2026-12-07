<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Menu;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class MenuController extends Controller
{
    public function index(Request $request): View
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

        $menus = $query->orderBy('name')->paginate(12)->withQueryString();
        $categories = Category::orderBy('name')->get();

        return view('menus.index', compact('menus', 'categories', 'search', 'categoryId', 'available'));
    }

    public function create(): View
    {
        $categories = Category::orderBy('name')->get();

        return view('menus.create', compact('categories'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'min:0'],
            'stock' => ['nullable', 'integer', 'min:0'],
            'image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,jpe,webp,svg', 'max:2048'],
            'is_available' => ['nullable', 'boolean'],
        ]);

        $imagePath = null;
        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $uploadDir = public_path('uploads/menus');
            if (! file_exists($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            $fileName = time().'_'.Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)).'.'.$file->getClientOriginalExtension();
            $file->move($uploadDir, $fileName);
            $imagePath = 'uploads/menus/'.$fileName;
        }

        $requestedAvailable = $request->boolean('is_available', true);
        $stock = $request->filled('stock')
            ? (int) $validated['stock']
            : ($requestedAvailable ? 10 : 0);

        Menu::create([
            'category_id' => $validated['category_id'],
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'price' => $validated['price'],
            'stock' => $stock,
            'image' => $imagePath,
            'is_available' => $stock > 0 && $requestedAvailable,
        ]);

        return redirect()->route('menus.index')->with('success', 'Menu berhasil ditambahkan!');
    }

    public function edit(Menu $menu): View
    {
        $categories = Category::orderBy('name')->get();

        return view('menus.edit', compact('menu', 'categories'));
    }

    public function update(Request $request, Menu $menu): RedirectResponse
    {
        $validated = $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'min:0'],
            'stock' => ['nullable', 'integer', 'min:0'],
            'image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,jpe,webp,svg', 'max:2048'],
            'is_available' => ['nullable', 'boolean'],
        ]);

        $imagePath = $menu->image;
        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $uploadDir = public_path('uploads/menus');
            if (! file_exists($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            $fileName = time().'_'.Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)).'.'.$file->getClientOriginalExtension();
            $file->move($uploadDir, $fileName);
            $imagePath = 'uploads/menus/'.$fileName;
        }

        $newStock = $request->filled('stock') ? (int) $validated['stock'] : $menu->stock;
        $requestedAvailable = $request->boolean('is_available');

        if ($newStock <= 0) {
            $isAvailable = false;
        } elseif ($menu->stock <= 0 && $newStock > 0) {
            $isAvailable = true;
        } else {
            $isAvailable = $requestedAvailable;
        }

        $menu->update([
            'category_id' => $validated['category_id'],
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'price' => $validated['price'],
            'stock' => $newStock,
            'image' => $imagePath,
            'is_available' => $isAvailable,
        ]);

        return redirect()->route('menus.index')->with('success', 'Data menu berhasil diperbarui!');
    }

    public function destroy(Menu $menu): RedirectResponse
    {
        $menu->delete();

        return redirect()->route('menus.index')->with('success', 'Menu berhasil dihapus!');
    }

    public function toggleAvailability(Request $request, Menu $menu): JsonResponse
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

    /**
     * Kelola stok produk (tambah, kurangi, atau atur jumlah stok) untuk Admin dan Barista.
     */
    public function updateStock(Request $request, Menu $menu): JsonResponse
    {
        if (! in_array($request->user()?->role, ['admin', 'barista'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak. Hanya Admin dan Barista yang dapat mengelola stok.',
            ], 403);
        }

        $validated = $request->validate([
            'action' => ['required', 'in:add,subtract,set'],
            'amount' => ['required', 'integer', 'min:0', 'max:100000'],
        ]);

        $action = $validated['action'];
        $amount = (int) $validated['amount'];

        if (in_array($action, ['add', 'subtract'], true) && $amount < 1) {
            return response()->json([
                'success' => false,
                'message' => 'Jumlah perubahan stok minimal 1.',
            ], 422);
        }

        $result = DB::transaction(function () use ($menu, $action, $amount) {
            $lockedMenu = Menu::lockForUpdate()->findOrFail($menu->id);

            if ($action === 'subtract' && $amount > $lockedMenu->stock) {
                return [
                    'error' => "Pengurangan ({$amount}) melebihi sisa stok saat ini ({$lockedMenu->stock}).",
                ];
            }

            $newStock = match ($action) {
                'add' => $lockedMenu->stock + $amount,
                'subtract' => $lockedMenu->stock - $amount,
                'set' => $amount,
            };

            $lockedMenu->adjustStock($newStock);

            return [
                'menu' => $lockedMenu->fresh(),
            ];
        });

        if (isset($result['error'])) {
            return response()->json([
                'success' => false,
                'message' => $result['error'],
            ], 422);
        }

        /** @var Menu $updatedMenu */
        $updatedMenu = $result['menu'];

        return response()->json([
            'success' => true,
            'stock' => $updatedMenu->stock,
            'is_available' => $updatedMenu->is_available,
            'message' => "Stok {$updatedMenu->name} berhasil diperbarui menjadi {$updatedMenu->stock}.",
        ]);
    }
}
