<?php

namespace Tests\Feature;

use App\Models\CafeTable;
use App\Models\Category;
use App\Models\Menu;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\User;
use Tests\TestCase;

class NavbarNavigationTest extends TestCase
{
    /**
     * Dapatkan user admin untuk pengujian.
     */
    protected function getAdminUser(): User
    {
        return User::firstOrCreate(
            ['username' => 'admin_test'],
            [
                'name' => 'Admin Tester',
                'email' => 'admin_test@dnalecaffe.com',
                'password' => bcrypt('password'),
                'role' => 'admin',
                'phone' => '081234567899',
            ]
        );
    }

    /**
     * Memastikan seluruh halaman navbar dapat diakses dengan status HTTP 200.
     */
    public function test_all_navbar_routes_are_accessible_by_authenticated_user(): void
    {
        $user = $this->getAdminUser();

        $routes = [
            'dashboard',
            'pos.index',
            'bills.index',
            'kitchen.index',
            'menus.index',
            'categories.index',
            'tables.index',
            'users.index',
            'history.index',
            'reports.index',
            'settlement.index',
            'settings.index',
        ];

        foreach ($routes as $routeName) {
            $response = $this->actingAs($user)->get(route($routeName));
            $response->assertStatus(200);
        }

        // Pastikan menu Voucher & Promo tidak ada di navbar admin
        $dashboardResponse = $this->actingAs($user)->get(route('dashboard'));
        $dashboardResponse->assertDontSee('Voucher &amp; Promo', false);

        // Pastikan kartu Omzet Bulan Ini, Omzet Hari Ini, dan Transaksi Hari Ini tampil di dashboard
        $dashboardResponse->assertSee('Omzet Hari Ini');
        $dashboardResponse->assertSee('Transaksi Hari Ini');
        $dashboardResponse->assertSee('Omzet Bulan Ini');

        // Pastikan menu History, Settlement, Terminal Kasir, dan Bills tidak muncul di sidebar admin
        $dashboardResponse->assertDontSee('<span>Terminal Kasir</span>', false);
        $dashboardResponse->assertDontSee('<span>Bills / Bill Aktif</span>', false);
        $dashboardResponse->assertDontSee('<span>Riwayat Transaksi (History)</span>', false);
        $dashboardResponse->assertDontSee('<span>Tutup Kasir (Settlement)</span>', false);

        // Pastikan pada halaman laporan penjualan (Report/Laporan Penjualan) tidak ada bagian Potongan Promo
        $reportsResponse = $this->actingAs($user)->get(route('reports.index'));
        $reportsResponse->assertStatus(200);
        $reportsResponse->assertDontSee('Potongan Promo');

        // Halaman Kategori hanya menampilkan satu tombol utama Tambah Kategori (tanpa duplikat Tambah Baru)
        $categoriesResponse = $this->actingAs($user)->get(route('categories.index'));
        $categoriesResponse->assertStatus(200);
        $categoriesResponse->assertSee('Tambah Kategori');
        $categoriesResponse->assertSee('openAddModal()', false);
        $categoriesResponse->assertDontSee('Tambah Baru');

        // Halaman Kelola Karyawan dan Pengaturan Kafe tidak menampilkan tombol Order Baru
        $this->actingAs($user)->get(route('users.index'))
            ->assertStatus(200)
            ->assertDontSee('Order Baru');

        $this->actingAs($user)->get(route('settings.index'))
            ->assertStatus(200)
            ->assertDontSee('Order Baru');
    }

    /**
     * Dapatkan user kasir untuk pengujian.
     */
    protected function getCashierUser(): User
    {
        return User::firstOrCreate(
            ['username' => 'cashier_test'],
            [
                'name' => 'Cashier Tester',
                'email' => 'cashier_test@dnalecaffe.com',
                'password' => bcrypt('password'),
                'role' => 'cashier',
                'phone' => '081234567888',
            ]
        );
    }

    /**
     * Memastikan kasir tidak dapat mengakses dashboard dan dashboard tidak ada di navbar kasir.
     */
    public function test_cashier_cannot_access_dashboard_and_dashboard_is_not_on_cashier_navbar(): void
    {
        $cashier = $this->getCashierUser();

        // Kasir mengakses dashboard akan diredirect ke pos.index
        $dashboardResponse = $this->actingAs($cashier)->get(route('dashboard'));
        $dashboardResponse->assertRedirect(route('pos.index'));

        // Di halaman kasir (POS), menu Dashboard dan Report tidak boleh muncul, tetapi menu kasir tetap muncul
        $posResponse = $this->actingAs($cashier)->get(route('pos.index'));
        $posResponse->assertStatus(200);
        $posResponse->assertDontSee('<span>Dashboard</span>', false);
        $posResponse->assertDontSee('<span>Report</span>', false);
        $posResponse->assertSee('<span>Terminal Kasir</span>', false);
        $posResponse->assertSee('<span>Bills / Bill Aktif</span>', false);
        $posResponse->assertSee('<span>History</span>', false);
        $posResponse->assertSee('<span>Settlement</span>', false);
        $posResponse->assertSee('id="sidebar-toggle"', false);
        $posResponse->assertSee('onclick="toggleSidebar()"', false);
        $posResponse->assertSee('transition-all duration-300', false);

        // Halaman operasional kasir tetap dapat diakses
        $cashierRoutes = [
            'pos.index',
            'bills.index',
            'kitchen.index',
            'menus.index',
            'tables.index',
            'history.index',
            'settlement.index',
        ];

        foreach ($cashierRoutes as $routeName) {
            $response = $this->actingAs($cashier)->get(route($routeName));
            $response->assertStatus(200);
        }

        // Halaman Report / Laporan Penjualan hanya boleh diakses Admin (Kasir diarahkan kembali)
        $cashierReportResponse = $this->actingAs($cashier)->get(route('reports.index'));
        $cashierReportResponse->assertRedirect(route('pos.index'));
    }

    /**
     * Memastikan halaman riwayat transaksi (History) menampilkan metrik, filter, dan tabel transaksi hari ini.
     */
    public function test_history_page_renders_correctly_with_metrics_filter_and_table(): void
    {
        $cashier = $this->getCashierUser();

        $response = $this->actingAs($cashier)->get(route('history.index'));
        $response->assertStatus(200);

        // Header
        $response->assertSee('Riwayat Transaksi Hari Ini');
        $response->assertSee('Rekapitulasi pesanan lunas khusus hari ini.');
        $response->assertSee('Lihat Tutup Kasir (Settlement)');
        $response->assertSee('Buka Kasir');

        // Statistik Ringkasan
        $response->assertSee('Total Transaksi Lunas');
        $response->assertSee('Total Item Terjual');
        $response->assertSee('Total Omset Hari Ini');

        // Filter
        $response->assertSee('placeholder="Cari no struk atau nama pelanggan..."', false);
        $response->assertSee('Semua Metode Pembayaran');
        $response->assertSee('Filter');
        $response->assertSee('Reset');

        // Tabel Header
        $response->assertSee('NO. STRUK');
        $response->assertSee('JAM');
        $response->assertSee('MEJA / TIPE');
        $response->assertSee('PELANGGAN');
        $response->assertSee('KASIR');
        $response->assertSee('ITEM PESANAN');
        $response->assertSee('METODE');
        $response->assertSee('TOTAL');
        $response->assertSee('CETAK');
    }

    /**
     * Memastikan halaman settlement (Tutup Kasir) menampilkan informasi shift, metrik, metode pembayaran, dan rincian menu.
     */
    public function test_settlement_page_renders_correctly_with_shift_info_and_metrics(): void
    {
        $cashier = $this->getCashierUser();

        $response = $this->actingAs($cashier)->get(route('settlement.index'));
        $response->assertStatus(200);

        // Header
        $response->assertSee('Tutup Kasir (Settlement Shift)');
        $response->assertSee('Hari Ini');
        $response->assertSee('Rekapitulasi setoran kasir dan rincian penjualan');
        $response->assertSee('Export Excel');
        $response->assertDontSee('Cetak Bukti Settlement');
        $response->assertDontSee('Ke Laporan Penjualan');

        $admin = $this->getAdminUser();
        $adminSettlementResponse = $this->actingAs($admin)->get(route('settlement.index'));
        $adminSettlementResponse->assertStatus(200);
        $adminSettlementResponse->assertSee('Ke Laporan Penjualan');

        // Informasi Toko & Kasir
        $response->assertSee("d'nale caffe");
        $response->assertSee('Jl. Merdeka No. 12, Bandung');
        $response->assertSee('Shift Bertugas');

        // Ringkasan Statistik & Pendapatan Kotor / Bersih
        $response->assertSee('Total Omset Lunas');
        $response->assertSee('Uang masuk hari ini');
        $response->assertSee('Total Transaksi');
        $response->assertSee('Struk berhasil dibayar');
        $response->assertSee('Produk Terjual');
        $response->assertSee('Total porsi/cup menu');
        $response->assertSee('Rata-Rata Transaksi');
        $response->assertSee('Per pesanan pelanggan');
        $response->assertSee('Pendapatan Kotor');
        $response->assertSee('Total nilai transaksi sebelum pembatalan');
        $response->assertSee('Pendapatan Bersih');
        $response->assertSee('Omzet lunas setelah dikurangi pesanan dibatalkan');

        // Metode Pembayaran (hanya Tunai dan QRIS dalam grid 2 kolom)
        $response->assertSee('Rincian Penerimaan Berdasarkan Metode Pembayaran');
        $response->assertSee('Gunakan kolom Tunai untuk mencocokkan jumlah uang fisik di laci kasir (Cash Drawer).');
        $response->assertSee('grid-cols-1 md:grid-cols-2', false);
        $response->assertSee('Tunai');
        $response->assertSee('QRIS');
        $response->assertSee('Uang Fisik di Laci Kasir');
        $response->assertSee('Masuk ke Rekening / E-Wallet');
        $response->assertDontSee('Debit / Kredit');
        $response->assertDontSee('>Transfer<', false);

        // Rincian Menu
        $response->assertSee('Rincian Menu yang Berhasil Terjual Hari Ini');
        $response->assertSee('Daftar item makanan dan minuman beserta kuantitas dan total nilai penjualan.');
    }

    /**
     * Memastikan kasir melihat "Meja & Status Meja", hanya dapat mengubah status meja,
     * dan tidak dapat menambah, mengubah data, maupun menghapus meja (khusus Admin).
     */
    public function test_cashier_can_view_tables_and_update_table_status(): void
    {
        $admin = $this->getAdminUser();
        $cashier = $this->getCashierUser();

        $table = CafeTable::firstOrCreate(
            ['table_number' => 'Meja Test Kasir'],
            [
                'capacity' => 4,
                'area' => 'INDOOR',
                'status' => 'occupied',
            ]
        );
        $table->update(['status' => 'occupied']);

        // Kasir melihat judul & menu "Meja dan Status Meja", tombol ubah status, dan tidak melihat tombol CRUD meja
        $response = $this->actingAs($cashier)->get(route('tables.index'));
        $response->assertStatus(200);
        $response->assertSee('Meja dan Status Meja');
        $response->assertSee('Pantau dan perbarui status ketersediaan meja kafe secara langsung');
        $response->assertDontSee('Denah &amp; Status Meja', false);
        $response->assertSee('Meja Test Kasir');
        $response->assertSee('Tandai Sudah Kosong (Tersedia)');
        $response->assertSee('Kosong');
        $response->assertSee('Terisi');
        $response->assertSee('Reservasi');
        $response->assertSee('id="modal-confirm-empty-table"', false);
        $response->assertSee('Konfirmasi Meja Kosong');
        $response->assertSee('Ya, Tandai Kosong');
        $response->assertSee('requestEmptyTable(');
        $response->assertDontSee('Tambah Meja');
        $response->assertDontSee('openEditTable(');
        $response->assertDontSee(route('tables.destroy', $table), false);

        // Admin melihat menu & judul "Meja dan Status Meja", tombol Tambah Meja & Ubah data meja,
        // serta modal konfirmasi Ubah, Simpan Perubahan, dan Hapus Meja;
        // namun TIDAK melihat tombol Ubah Status Cepat maupun Tandai Sudah Kosong (status hanya read-only)
        $adminResponse = $this->actingAs($admin)->get(route('tables.index'));
        $adminResponse->assertStatus(200);
        $adminResponse->assertSee('Meja dan Status Meja');
        $adminResponse->assertDontSee('Denah &amp; Status Meja', false);
        $adminResponse->assertSee('Tambah Meja');
        $adminResponse->assertSee('openEditTable(');
        $adminResponse->assertSee('openEditTableConfirmModal(');
        $adminResponse->assertSee('id="modal-confirm-edit-table"', false);
        $adminResponse->assertSee('Konfirmasi Ubah Data Meja');
        $adminResponse->assertSee('Ya, Lanjutkan');
        $adminResponse->assertSee('id="modal-confirm-save-table"', false);
        $adminResponse->assertSee('Konfirmasi Simpan Perubahan');
        $adminResponse->assertSee('Ya, Simpan');
        $adminResponse->assertSee('id="modal-confirm-delete-table"', false);
        $adminResponse->assertSee('Konfirmasi Hapus Meja');
        $adminResponse->assertSee('Ya, Hapus');
        $adminResponse->assertDontSee('Ubah Status Cepat:');
        $adminResponse->assertDontSee('Tandai Sudah Kosong (Tersedia)');
        $adminResponse->assertDontSee('requestEmptyTable(');
        $adminResponse->assertDontSee('changeTableStatus(');
        $adminResponse->assertDontSee('id="edit-table-status"', false);

        // Admin diblokir (403) saat mencoba mengubah status meja lewat endpoint status maupun form Ubah
        $this->actingAs($admin)->postJson(route('tables.update-status', $table), [
            'status' => 'available',
        ])->assertStatus(403);
        $this->assertEquals('occupied', $table->fresh()->status);

        $this->actingAs($admin)->put(route('tables.update', $table), [
            'table_number' => 'Meja Test Kasir',
            'capacity' => 6,
            'area' => 'OUTDOOR',
            'status' => 'available',
        ])->assertRedirect(route('tables.index'));
        $this->assertEquals(6, $table->fresh()->capacity);
        $this->assertEquals('OUTDOOR', $table->fresh()->area);
        $this->assertEquals('occupied', $table->fresh()->status);

        // Kasir diblokir saat mencoba mengakses route CRUD data meja (store, update, destroy)
        $this->actingAs($cashier)->post(route('tables.store'), [
            'table_number' => 'Meja Ilegal',
            'capacity' => 4,
            'area' => 'INDOOR',
            'status' => 'available',
        ])->assertRedirect(route('pos.index'));

        $this->actingAs($cashier)->put(route('tables.update', $table), [
            'table_number' => 'Meja Diubah Kasir',
            'capacity' => 10,
            'area' => 'OUTDOOR',
            'status' => 'available',
        ])->assertRedirect(route('pos.index'));

        $this->actingAs($cashier)->delete(route('tables.destroy', $table))
            ->assertRedirect(route('pos.index'));

        // Kasir tetap dapat mengubah status meja menjadi available via endpoint /tables/{table}/status
        $statusResponse = $this->actingAs($cashier)->postJson(route('tables.update-status', $table), [
            'status' => 'available',
        ]);
        $statusResponse->assertStatus(200);
        $statusResponse->assertJson(['success' => true]);

        $this->assertEquals('available', $table->fresh()->status);
    }

    /**
     * Memastikan kategori area meja hanya INDOOR dan OUTDOOR.
     */
    public function test_tables_page_only_supports_indoor_and_outdoor_areas(): void
    {
        $user = $this->getAdminUser();

        $response = $this->actingAs($user)->get(route('tables.index'));
        $response->assertStatus(200);
        $response->assertSee('INDOOR');
        $response->assertSee('OUTDOOR');
        $response->assertDontSee('<option value="VIP">', false);
        $response->assertDontSee('<option value="BAR">', false);

        // Menambahkan area VIP harus gagal validasi
        $invalidResponse = $this->actingAs($user)->post(route('tables.store'), [
            'table_number' => 'Meja Test VIP',
            'capacity' => 4,
            'area' => 'VIP',
            'status' => 'available',
        ]);
        $invalidResponse->assertSessionHasErrors('area');
    }

    /**
     * Memastikan halaman POS menampilkan gambar menu dan struktur keranjang serta proses checkout berjalan bersih.
     */
    public function test_pos_displays_menu_images_and_checkout_returns_valid_receipt(): void
    {
        $cashier = $this->getCashierUser();

        $availableMenu = Menu::where('is_available', true)->whereNotNull('image')->firstOrFail();
        $this->assertFileExists(public_path($availableMenu->image));

        $posResponse = $this->actingAs($cashier)->get(route('pos.index'));
        $posResponse->assertStatus(200);
        $posResponse->assertSee(asset($availableMenu->image), false);
        $posResponse->assertSee('id="cart-items-container"', false);
        $posResponse->assertSee('id="cart-empty"', false);
        $posResponse->assertSee('id="input-customer-name"', false);
        $posResponse->assertSee('id="customer-name-warning"', false);
        $posResponse->assertSee('id="modal-customer-warning"', false);
        $posResponse->assertSee('Nama Pelanggan Belum Diisi');
        $posResponse->assertSee('openPaymentModal(method)', false);
        $posResponse->assertSee('resetTransactionState()');

        // Uji proses order Take Away dengan nama pelanggan dan hapus order uji setelah verifikasi
        $orderResponse = $this->actingAs($cashier)->postJson(route('pos.order'), [
            'order_type' => 'take_away',
            'customer_name' => 'Budi Santoso',
            'payment_method' => 'cash',
            'payment_status' => 'paid',
            'cash_given' => 50000,
            'items' => [
                [
                    'menu_id' => $availableMenu->id,
                    'quantity' => 1,
                    'notes' => 'Test checkout',
                    'variants' => [],
                ],
            ],
        ]);

        $orderResponse->assertStatus(200);
        $orderResponse->assertJson([
            'success' => true,
            'receipt' => [
                'customer_name' => 'Budi Santoso',
            ],
        ]);
        $orderResponse->assertJsonStructure([
            'success',
            'message',
            'receipt' => [
                'order_number',
                'date',
                'cashier',
                'customer_name',
                'order_type',
                'table_number',
                'formatted_subtotal',
                'formatted_total',
                'payment_method',
                'items',
            ],
        ]);

        $orderNumber = $orderResponse->json('receipt.order_number');
        $savedOrder = Order::where('order_number', $orderNumber)->firstOrFail();
        $this->assertEquals('Budi Santoso', $savedOrder->customer_name);

        // Pastikan nama pelanggan muncul dan dapat dicari di halaman History & Bills
        $this->actingAs($cashier)->get(route('history.index', ['search' => 'Budi Santoso']))
            ->assertStatus(200)
            ->assertSee('Budi Santoso');
        $this->actingAs($cashier)->get(route('bills.index'))
            ->assertStatus(200)
            ->assertSee('Budi Santoso');

        $savedOrder->delete();
    }

    /**
     * Memastikan meja berstatus Terisi / Dipesan dinonaktifkan di dropdown POS
     * dan tidak dapat dipilih untuk pesanan Dine In baru.
     */
    public function test_pos_disables_occupied_and_reserved_tables_in_dropdown_and_rejects_them_on_order(): void
    {
        $cashier = $this->getCashierUser();
        $menu = Menu::where('is_available', true)->firstOrFail();

        $availableTable = CafeTable::create([
            'table_number' => 'Meja Uji Kosong',
            'capacity' => 4,
            'area' => 'INDOOR',
            'status' => 'available',
        ]);
        $occupiedTable = CafeTable::create([
            'table_number' => 'Meja Uji Terisi',
            'capacity' => 4,
            'area' => 'INDOOR',
            'status' => 'occupied',
        ]);
        $reservedTable = CafeTable::create([
            'table_number' => 'Meja Uji Dipesan',
            'capacity' => 4,
            'area' => 'OUTDOOR',
            'status' => 'reserved',
        ]);

        try {
            $posResponse = $this->actingAs($cashier)->get(route('pos.index', ['table' => $occupiedTable->id]));
            $posResponse->assertStatus(200);
            $content = $posResponse->getContent();

            $this->assertMatchesRegularExpression(
                '/<option\s+value="'.$occupiedTable->id.'"[^>]*\bdisabled\b/s',
                $content
            );
            $this->assertDoesNotMatchRegularExpression(
                '/<option\s+value="'.$occupiedTable->id.'"[^>]*\bselected\b/s',
                $content
            );
            $this->assertMatchesRegularExpression(
                '/<option\s+value="'.$reservedTable->id.'"[^>]*\bdisabled\b/s',
                $content
            );
            $this->assertDoesNotMatchRegularExpression(
                '/<option\s+value="'.$availableTable->id.'"[^>]*\bdisabled\b/s',
                $content
            );

            // Backend menolak pesanan baru ke meja Terisi atau Dipesan
            foreach ([$occupiedTable, $reservedTable] as $blockedTable) {
                $this->actingAs($cashier)->postJson(route('pos.order'), [
                    'order_type' => 'dine_in',
                    'cafe_table_id' => $blockedTable->id,
                    'customer_name' => 'Test Pelanggan',
                    'payment_method' => 'cash',
                    'payment_status' => 'paid',
                    'cash_given' => 50000,
                    'items' => [
                        ['menu_id' => $menu->id, 'quantity' => 1, 'variants' => []],
                    ],
                ])->assertStatus(422);
            }

            // Pesanan baru ke meja Tersedia tetap berhasil dan mengubah status meja menjadi Terisi
            $okResponse = $this->actingAs($cashier)->postJson(route('pos.order'), [
                'order_type' => 'dine_in',
                'cafe_table_id' => $availableTable->id,
                'customer_name' => 'Pelanggan Meja Kosong',
                'payment_method' => 'cash',
                'payment_status' => 'paid',
                'cash_given' => 50000,
                'items' => [
                    ['menu_id' => $menu->id, 'quantity' => 1, 'variants' => []],
                ],
            ]);
            $okResponse->assertStatus(200);
            $this->assertEquals('occupied', $availableTable->fresh()->status);

            $createdOrder = Order::where('order_number', $okResponse->json('receipt.order_number'))->first();
            $createdOrder?->delete();
        } finally {
            $availableTable->delete();
            $occupiedTable->delete();
            $reservedTable->delete();
        }
    }

    /**
     * Memastikan Kasir hanya dapat melihat daftar produk & toggle status ketersediaan,
     * dan tidak dapat menambah, mengubah, maupun menghapus produk.
     */
    public function test_cashier_can_only_toggle_menu_availability_and_cannot_crud_menus(): void
    {
        $admin = $this->getAdminUser();
        $cashier = $this->getCashierUser();
        $menu = Menu::where('stock', '>', 0)->orderBy('name')->firstOrFail();
        $originalAvailability = $menu->is_available;

        // Pada halaman Daftar Produk, kasir hanya melihat informasi baca-saja (status, stok, harga, modal/margin), tanpa tombol ubah/toggle/kelola stok
        $cashierMenusResponse = $this->actingAs($cashier)->get(route('menus.index'));
        $cashierMenusResponse->assertStatus(200);
        $cashierMenusResponse->assertSee($menu->name);
        $cashierMenusResponse->assertSee('Stok: '.$menu->stock);
        $cashierMenusResponse->assertSee($originalAvailability ? 'Tersedia' : 'Habis');
        $cashierMenusResponse->assertSee('Modal Rp');
        $cashierMenusResponse->assertSee('Margin Rp');
        $cashierMenusResponse->assertDontSee('Tambah Menu');
        $cashierMenusResponse->assertDontSee('Kelola Varian');
        $cashierMenusResponse->assertDontSee('Kelola Stok');
        $cashierMenusResponse->assertDontSee('Tandai Habis');
        $cashierMenusResponse->assertDontSee('Tandai Tersedia');
        $cashierMenusResponse->assertDontSee('toggleAvail(', false);
        $cashierMenusResponse->assertDontSee(route('menus.edit', $menu), false);
        $cashierMenusResponse->assertDontSee(route('menus.destroy', $menu), false);

        // Pada halaman Daftar Produk, admin melihat tombol Tambah Menu, Ubah, Hapus, serta modal konfirmasi Ubah & Hapus
        $adminMenusResponse = $this->actingAs($admin)->get(route('menus.index'));
        $adminMenusResponse->assertStatus(200);
        $adminMenusResponse->assertSee('Tambah Menu');
        $adminMenusResponse->assertSee('Kelola harga, stok, dan ketersediaan menu');
        $adminMenusResponse->assertDontSee('Kelola Varian');
        $adminMenusResponse->assertDontSee('Tidak ada varian');
        $adminMenusResponse->assertSee(route('menus.edit', $menu), false);
        $adminMenusResponse->assertSee(route('menus.destroy', $menu), false);
        $adminMenusResponse->assertSee('id="modal-confirm-edit-menu"', false);
        $adminMenusResponse->assertSee('Konfirmasi Ubah Menu');
        $adminMenusResponse->assertSee('Ya, Ubah');
        $adminMenusResponse->assertSee('id="modal-confirm-delete-menu"', false);
        $adminMenusResponse->assertSee('Konfirmasi Hapus Menu');
        $adminMenusResponse->assertSee('Ya, Hapus');

        // Form Tambah & Edit Menu Admin tidak menampilkan bagian Variasi / Opsi Menu; form Edit memiliki modal konfirmasi Simpan
        $this->actingAs($admin)->get(route('menus.create'))
            ->assertStatus(200)
            ->assertDontSee('Variasi / Opsi Menu')
            ->assertDontSee('Tambah Grup Variasi');

        $this->actingAs($admin)->get(route('menus.edit', $menu))
            ->assertStatus(200)
            ->assertDontSee('Variasi / Opsi Menu')
            ->assertDontSee('Tambah Grup Variasi')
            ->assertSee('id="modal-confirm-save-menu"', false)
            ->assertSee('Konfirmasi Simpan Perubahan')
            ->assertSee('Ya, Simpan');

        // Admin dapat menambah, mengubah, dan menghapus menu tanpa varian dan sinkron dengan POS
        $createRes = $this->actingAs($admin)->post(route('menus.store'), [
            'category_id' => $menu->category_id,
            'name' => 'Menu Uji Tanpa Varian',
            'price' => 22000,
            'is_available' => '1',
        ]);
        $createRes->assertRedirect(route('menus.index'));

        $createdMenu = Menu::where('name', 'Menu Uji Tanpa Varian')->firstOrFail();
        $this->actingAs($cashier)->get(route('pos.index'))
            ->assertStatus(200)
            ->assertSee('Menu Uji Tanpa Varian');

        $this->actingAs($admin)->put(route('menus.update', $createdMenu), [
            'category_id' => $menu->category_id,
            'name' => 'Menu Uji Tanpa Varian Diedit',
            'price' => 24000,
            'is_available' => '1',
        ])->assertRedirect(route('menus.index'));
        $this->assertEquals('Menu Uji Tanpa Varian Diedit', $createdMenu->fresh()->name);

        $this->actingAs($admin)->delete(route('menus.destroy', $createdMenu))
            ->assertRedirect(route('menus.index'));
        $this->assertNull(Menu::find($createdMenu->id));

        // Kasir diblokir saat mencoba mengakses route CRUD produk secara langsung
        $this->actingAs($cashier)->get(route('menus.create'))->assertRedirect(route('pos.index'));
        $this->actingAs($cashier)->post(route('menus.store'), [
            'category_id' => $menu->category_id,
            'name' => 'Unauthorized Menu',
            'price' => 10000,
        ])->assertRedirect(route('pos.index'));
        $this->actingAs($cashier)->get(route('menus.edit', $menu))->assertRedirect(route('pos.index'));
        $this->actingAs($cashier)->put(route('menus.update', $menu), [
            'category_id' => $menu->category_id,
            'name' => 'Modified Name',
            'price' => 99999,
        ])->assertRedirect(route('pos.index'));
        $this->actingAs($cashier)->delete(route('menus.destroy', $menu))->assertRedirect(route('pos.index'));

        // Kasir ditolak saat mencoba mengubah status ketersediaan menu (baik via daftar produk maupun dapur)
        $this->actingAs($cashier)->postJson(route('menus.toggle', $menu))
            ->assertStatus(403)
            ->assertJson(['success' => false]);
        $this->actingAs($cashier)->post(route('menus.toggle', $menu))
            ->assertRedirect(route('pos.index'));
        $this->actingAs($cashier)->postJson(route('kitchen.products.toggle', $menu))
            ->assertStatus(403)
            ->assertJson(['success' => false]);
        $this->assertSame($originalAvailability, (bool) $menu->fresh()->is_available);

        // Admin tetap diizinkan toggle status ketersediaan menu
        $toggleResponse = $this->actingAs($admin)->postJson(route('menus.toggle', $menu));
        $toggleResponse->assertStatus(200);
        $toggleResponse->assertJson([
            'success' => true,
            'is_available' => ! $originalAvailability,
        ]);

        // Kembalikan status ketersediaan awal
        $menu->update(['is_available' => $originalAvailability]);
    }

    /**
     * Memastikan urutan transaksi pada halaman Bills Aktif, History, dan Report/Laporan Penjualan
     * tersusun berurutan dari atas ke bawah (ascending sesuai waktu/nomor order).
     */
    public function test_bills_history_and_reports_display_orders_in_ascending_order(): void
    {
        $admin = $this->getAdminUser();
        $cashier = $this->getCashierUser();

        $firstOrder = Order::create([
            'order_number' => 'DNC-TEST-0001',
            'user_id' => $cashier->id,
            'order_type' => 'take_away',
            'subtotal' => 22000,
            'discount_amount' => 0,
            'total_amount' => 22000,
            'payment_method' => 'cash',
            'payment_status' => 'paid',
            'kitchen_status' => 'pending',
            'created_at' => now()->startOfDay()->addSeconds(10),
        ]);

        $secondOrder = Order::create([
            'order_number' => 'DNC-TEST-0002',
            'user_id' => $cashier->id,
            'order_type' => 'take_away',
            'subtotal' => 25000,
            'discount_amount' => 0,
            'total_amount' => 25000,
            'payment_method' => 'qris',
            'payment_status' => 'paid',
            'kitchen_status' => 'pending',
            'created_at' => now()->startOfDay()->addSeconds(20),
        ]);

        try {
            // 1. Halaman Bills Aktif (Kasir)
            $billsResponse = $this->actingAs($cashier)->get(route('bills.index'));
            $billsResponse->assertStatus(200);
            $billsResponse->assertSeeInOrder(['DNC-TEST-0001', 'DNC-TEST-0002']);

            // 2. Halaman History (Kasir)
            $historyResponse = $this->actingAs($cashier)->get(route('history.index'));
            $historyResponse->assertStatus(200);
            $historyResponse->assertSeeInOrder(['DNC-TEST-0001', 'DNC-TEST-0002']);

            // 3. Halaman Report tidak boleh diakses Kasir (hanya Admin)
            $cashierReportResponse = $this->actingAs($cashier)->get(route('reports.index'));
            $cashierReportResponse->assertRedirect(route('pos.index'));

            // 4. Halaman Laporan Penjualan (Admin)
            $adminReportResponse = $this->actingAs($admin)->get(route('reports.index'));
            $adminReportResponse->assertStatus(200);
            $adminReportResponse->assertSeeInOrder(['DNC-TEST-0001', 'DNC-TEST-0002']);
        } finally {
            $firstOrder->delete();
            $secondOrder->delete();
        }
    }

    /**
     * Memastikan halaman Order List meringkas daftar item menjadi jumlah item + tombol Detail
     * dan mempertahankan tombol aksi Barista serta Mode Pantau untuk Kasir & Admin.
     */
    public function test_order_list_cards_show_compact_item_summary_and_detail_modal_for_all_roles(): void
    {
        $admin = $this->getAdminUser();
        $cashier = $this->getCashierUser();
        $barista = User::firstOrCreate(
            ['username' => 'barista_test'],
            [
                'name' => 'Barista Tester',
                'email' => 'barista_test@dnalecaffe.com',
                'password' => bcrypt('password'),
                'role' => 'barista',
                'phone' => '081234567877',
            ]
        );

        $menu = Menu::firstOrFail();

        $order = Order::create([
            'order_number' => 'DNC-KITCHEN-TEST-01',
            'user_id' => $cashier->id,
            'order_type' => 'take_away',
            'subtotal' => (float) $menu->price * 3,
            'discount_amount' => 0,
            'total_amount' => (float) $menu->price * 3,
            'payment_method' => 'cash',
            'payment_status' => 'paid',
            'kitchen_status' => 'pending',
        ]);

        OrderDetail::create([
            'order_id' => $order->id,
            'menu_id' => $menu->id,
            'quantity' => 3,
            'unit_price' => $menu->price,
            'subtotal' => (float) $menu->price * 3,
            'notes' => 'Test Ringkas',
        ]);

        $expectedFormattedTime = $order->created_at->format('d/m/Y • H:i');

        try {
            // Kasir & Admin melihat ringkasan "3 Item", format waktu bersih (d/m/Y • HH:mm), tombol Detail, modal detail, dan Mode Pantau
            foreach ([$cashier, $admin] as $observer) {
                $res = $this->actingAs($observer)->get(route('kitchen.index'));
                $res->assertStatus(200);
                $res->assertSee('DNC-KITCHEN-TEST-01');
                $res->assertSee($expectedFormattedTime);
                $res->assertDontSee('m lalu');
                $res->assertSee('3 Item');
                $res->assertSee('1 menu pesanan');
                $res->assertSee('openOrderDetailModal(');
                $res->assertSee('id="modal-order-detail"', false);
                $res->assertSee('Mode Pantau');
                $res->assertDontSee('Mulai Proses');
            }

            // Barista melihat ringkasan "3 Item", format waktu bersih, tombol Detail, modal detail, dan tombol aksi status
            $baristaRes = $this->actingAs($barista)->get(route('kitchen.index'));
            $baristaRes->assertStatus(200);
            $baristaRes->assertSee('DNC-KITCHEN-TEST-01');
            $baristaRes->assertSee($expectedFormattedTime);
            $baristaRes->assertDontSee('m lalu');
            $baristaRes->assertSee('3 Item');
            $baristaRes->assertSee('openOrderDetailModal(');
            $baristaRes->assertSee('Mulai Proses');
            $baristaRes->assertDontSee('Mode Pantau');
        } finally {
            $order->delete();
        }
    }

    /**
     * Memastikan aplikasi menggunakan zona waktu Asia/Jakarta (WIB) untuk penyimpanan dan tampilan waktu pesanan.
     */
    public function test_application_uses_wib_timezone_for_orders_and_displays(): void
    {
        $this->assertEquals('Asia/Jakarta', config('app.timezone'));
        $this->assertEquals('Asia/Jakarta', date_default_timezone_get());

        $cashier = $this->getCashierUser();
        $menu = Menu::where('is_available', true)->firstOrFail();

        $expectedWibDate = now('Asia/Jakarta')->format('d/m/Y');
        $expectedWibHour = now('Asia/Jakarta')->format('H');

        $orderResponse = $this->actingAs($cashier)->postJson(route('pos.order'), [
            'order_type' => 'take_away',
            'payment_method' => 'cash',
            'payment_status' => 'paid',
            'cash_given' => 50000,
            'items' => [
                [
                    'menu_id' => $menu->id,
                    'quantity' => 1,
                    'variants' => [],
                ],
            ],
        ]);

        $orderResponse->assertStatus(200);
        $orderNumber = $orderResponse->json('receipt.order_number');
        $savedOrder = Order::where('order_number', $orderNumber)->firstOrFail();

        try {
            $this->assertEquals('Asia/Jakarta', $savedOrder->created_at->timezoneName);
            $this->assertEquals($expectedWibDate, $savedOrder->created_at->format('d/m/Y'));
            $this->assertEquals($expectedWibHour, $savedOrder->created_at->format('H'));

            $formattedTime = $savedOrder->created_at->format('d/m/Y • H:i');

            $this->actingAs($cashier)->get(route('kitchen.index'))
                ->assertStatus(200)
                ->assertSee($formattedTime);

            $this->actingAs($cashier)->get(route('history.index'))
                ->assertStatus(200)
                ->assertSee($savedOrder->created_at->format('H:i'));
        } finally {
            $savedOrder->delete();
        }
    }

    /**
     * Memastikan Kasir dapat membatalkan pesanan dari modal detail Order List,
     * meja & omzet/bill aktif ikut diperbarui, dan Barista/Admin hanya melihat status Dibatalkan.
     */
    public function test_cashier_can_cancel_order_from_order_list_and_barista_admin_see_cancelled_status(): void
    {
        $admin = $this->getAdminUser();
        $cashier = $this->getCashierUser();
        $barista = User::where('username', 'barista_test')->firstOrFail();
        $menu = Menu::where('is_available', true)->firstOrFail();

        $table = CafeTable::firstOrCreate(
            ['table_number' => 'Meja Cancel Test'],
            [
                'capacity' => 4,
                'area' => 'INDOOR',
                'status' => 'available',
            ]
        );
        $table->update(['status' => 'occupied']);

        $order = Order::create([
            'order_number' => 'DNC-CANCEL-TEST-01',
            'user_id' => $cashier->id,
            'cafe_table_id' => $table->id,
            'customer_name' => 'Pelanggan Batal',
            'order_type' => 'dine_in',
            'subtotal' => 98765,
            'discount_amount' => 0,
            'total_amount' => 98765,
            'payment_method' => 'cash',
            'payment_status' => 'paid',
            'kitchen_status' => 'pending',
        ]);

        OrderDetail::create([
            'order_id' => $order->id,
            'menu_id' => $menu->id,
            'quantity' => 1,
            'unit_price' => 98765,
            'subtotal' => 98765,
        ]);

        try {
            // Kasir melihat tombol Batalkan Pesanan & modal konfirmasi di Order List
            $cashierList = $this->actingAs($cashier)->get(route('kitchen.index'));
            $cashierList->assertStatus(200);
            $cashierList->assertSee('Batalkan Pesanan');
            $cashierList->assertSee('id="modal-confirm-cancel-order"', false);

            // Barista & Admin TIDAK melihat tombol Batalkan Pesanan
            foreach ([$barista, $admin] as $otherRole) {
                $otherList = $this->actingAs($otherRole)->get(route('kitchen.index'));
                $otherList->assertStatus(200);
                $otherList->assertDontSee('id="btn-cancel-order-modal"', false);
                $otherList->assertDontSee('id="modal-confirm-cancel-order"', false);

                // Barista & Admin diblokir jika mencoba endpoint cancel
                $this->actingAs($otherRole)
                    ->patchJson(route('kitchen.cancel', $order))
                    ->assertStatus(403);
            }

            $revenueBeforeCancel = (float) Order::whereDate('created_at', today())
                ->where('payment_status', 'paid')
                ->sum('total_amount');
            $cancelledBeforeCancel = (float) Order::whereDate('created_at', today())
                ->where('payment_status', 'cancelled')
                ->sum('total_amount');

            // Kasir membatalkan pesanan
            $cancelResponse = $this->actingAs($cashier)
                ->patchJson(route('kitchen.cancel', $order));
            $cancelResponse->assertStatus(200);
            $cancelResponse->assertJson(['success' => true]);

            $order->refresh();
            $this->assertEquals('cancelled', $order->kitchen_status);
            $this->assertEquals('cancelled', $order->payment_status);

            // Meja kembali tersedia karena tidak ada bill aktif lain
            $this->assertEquals('available', $table->fresh()->status);

            // Omzet hari ini berkurang sebesar nominal order yang dibatalkan
            $revenueAfterCancel = (float) Order::whereDate('created_at', today())
                ->where('payment_status', 'paid')
                ->sum('total_amount');
            $this->assertEquals($revenueBeforeCancel - 98765, $revenueAfterCancel);

            // Bill aktif tidak lagi memuat order yang dibatalkan
            $this->actingAs($cashier)->get(route('bills.index'))
                ->assertStatus(200)
                ->assertDontSee('DNC-CANCEL-TEST-01');

            // Pesanan dibatalkan TIDAK muncul pada tab default "Semua Aktif", tetapi masuk ke tab "Dibatalkan"
            foreach ([$cashier, $barista, $admin] as $observer) {
                $activeRes = $this->actingAs($observer)->get(route('kitchen.index'));
                $activeRes->assertStatus(200);
                $activeRes->assertSee('Semua Aktif');
                $activeRes->assertSee('Dibatalkan');
                $activeRes->assertDontSee('DNC-CANCEL-TEST-01');

                $cancelledRes = $this->actingAs($observer)->get(route('kitchen.index', ['status' => 'cancelled']));
                $cancelledRes->assertStatus(200);
                $cancelledRes->assertSee('DNC-CANCEL-TEST-01');
                $cancelledRes->assertSee('Dibatalkan');
            }

            $this->actingAs($barista)->getJson(route('kitchen.orders-json'))
                ->assertStatus(200)
                ->assertDontSee('DNC-CANCEL-TEST-01');

            $this->actingAs($barista)->patchJson(route('kitchen.update-status', $order), [
                'kitchen_status' => 'cooking',
            ])->assertStatus(422);

            // Admin juga melihat status Dibatalkan secara read-only di Laporan Penjualan
            $this->actingAs($admin)->get(route('reports.index'))
                ->assertStatus(200)
                ->assertSee('DNC-CANCEL-TEST-01')
                ->assertSee('Dibatalkan');

            // Halaman History menampilkan jejak transaksi yang dibatalkan beserta badge Dibatalkan,
            // tetapi tidak menghitungnya ke dalam Total Omset Hari Ini maupun Total Transaksi Lunas
            $historyRes = $this->actingAs($cashier)->get(route('history.index'));
            $historyRes->assertStatus(200);
            $historyRes->assertSee('DNC-CANCEL-TEST-01');
            $historyRes->assertSee('Dibatalkan');
            $historyRes->assertSee($order->created_at->format('H:i').' WIB');
            $historyRes->assertSee('Rp 98.765');

            // Filter status 'cancelled' pada History tetap menampilkan transaksi batal
            $this->actingAs($cashier)->get(route('history.index', ['status' => 'cancelled']))
                ->assertStatus(200)
                ->assertSee('DNC-CANCEL-TEST-01');

            // Halaman Settlement tidak menghitung nominal pesanan batal ke Total Omset Lunas (Pendapatan Bersih),
            // namun menampilkan ringkasan Pesanan Dibatalkan serta Pendapatan Kotor (Bersih + Dibatalkan)
            $expectedCancelledTotal = $cancelledBeforeCancel + 98765.0;
            $expectedGrossRevenue = $revenueAfterCancel + $expectedCancelledTotal;
            $settlementRes = $this->actingAs($cashier)->get(route('settlement.index'));
            $settlementRes->assertStatus(200);
            $settlementRes->assertSee('Pesanan Dibatalkan:');
            $settlementRes->assertSee('Pendapatan Kotor');
            $settlementRes->assertSee('Pendapatan Bersih');
            $settlementRes->assertSee('Rp '.number_format($expectedCancelledTotal, 0, ',', '.'));
            $settlementRes->assertSee('Rp '.number_format($expectedGrossRevenue, 0, ',', '.'));
            $settlementRes->assertViewHas('totalRevenue', function ($val) use ($revenueAfterCancel) {
                return (float) $val === $revenueAfterCancel;
            });
            $settlementRes->assertViewHas('netRevenue', function ($val) use ($revenueAfterCancel) {
                return (float) $val === $revenueAfterCancel;
            });
            $settlementRes->assertViewHas('grossRevenue', function ($val) use ($expectedGrossRevenue) {
                return (float) $val === $expectedGrossRevenue;
            });
            $settlementRes->assertViewHas('cancelledTotal', function ($val) use ($expectedCancelledTotal) {
                return (float) $val === $expectedCancelledTotal;
            });
        } finally {
            $order->delete();
            $table->delete();
        }
    }

    /**
     * Memastikan perubahan status pesanan di halaman Barista memiliki modal konfirmasi bertahap
     * dan backend menolak loncatan status (harus Menunggu -> Diproses -> Siap Antar -> Selesai).
     */
    public function test_barista_kitchen_status_transitions_require_step_by_step_confirmation(): void
    {
        $barista = User::where('username', 'barista_test')->firstOrFail();
        $cashier = $this->getCashierUser();
        $menu = Menu::firstOrFail();

        $order = Order::create([
            'order_number' => 'DNC-STEP-TEST-01',
            'user_id' => $cashier->id,
            'order_type' => 'take_away',
            'subtotal' => 25000,
            'discount_amount' => 0,
            'total_amount' => 25000,
            'payment_method' => 'cash',
            'payment_status' => 'paid',
            'kitchen_status' => 'pending',
        ]);

        OrderDetail::create([
            'order_id' => $order->id,
            'menu_id' => $menu->id,
            'quantity' => 1,
            'unit_price' => 25000,
            'subtotal' => 25000,
        ]);

        try {
            // 1. Halaman Barista memuat tombol pemicu modal konfirmasi & modal bertahap
            $pagePending = $this->actingAs($barista)->get(route('kitchen.index'));
            $pagePending->assertStatus(200);
            $pagePending->assertSee('id="modal-confirm-kitchen-status"', false);
            $pagePending->assertSee('openKitchenStatusModal(', false);
            $pagePending->assertSee('Konfirmasi Mulai Proses');
            $pagePending->assertSee('Ya, Mulai Proses');
            $pagePending->assertSee('Konfirmasi Siap Antar');
            $pagePending->assertSee('Konfirmasi Pesanan Selesai');
            $pagePending->assertSee('Mulai Proses');

            // 2. Backend menolak loncat status langsung dari pending ke ready atau served
            $this->actingAs($barista)->patchJson(route('kitchen.update-status', $order), [
                'kitchen_status' => 'ready',
            ])->assertStatus(422);
            $this->assertEquals('pending', $order->fresh()->kitchen_status);

            // 3. Step 1: Menunggu -> Diproses
            $this->actingAs($barista)->patchJson(route('kitchen.update-status', $order), [
                'kitchen_status' => 'cooking',
            ])->assertStatus(200)->assertJson(['new_status' => 'cooking']);

            $pageCooking = $this->actingAs($barista)->get(route('kitchen.index'));
            $pageCooking->assertStatus(200);
            $pageCooking->assertSee('DNC-STEP-TEST-01');
            $pageCooking->assertSee('Tandai Siap');

            // 4. Backend menolak loncat status dari cooking langsung ke served
            $this->actingAs($barista)->patchJson(route('kitchen.update-status', $order), [
                'kitchen_status' => 'served',
            ])->assertStatus(422);
            $this->assertEquals('cooking', $order->fresh()->kitchen_status);

            // 5. Step 2: Diproses -> Siap Antar
            $this->actingAs($barista)->patchJson(route('kitchen.update-status', $order), [
                'kitchen_status' => 'ready',
            ])->assertStatus(200)->assertJson(['new_status' => 'ready']);

            $pageReady = $this->actingAs($barista)->get(route('kitchen.index'));
            $pageReady->assertStatus(200);
            $pageReady->assertSee('DNC-STEP-TEST-01');
            $pageReady->assertSee('Sudah Disajikan');

            // 6. Step 3: Siap Antar -> Selesai
            $this->actingAs($barista)->patchJson(route('kitchen.update-status', $order), [
                'kitchen_status' => 'served',
            ])->assertStatus(200)->assertJson(['new_status' => 'served']);

            $pageServed = $this->actingAs($barista)->get(route('kitchen.index', ['status' => 'served']));
            $pageServed->assertStatus(200);
            $pageServed->assertSee('DNC-STEP-TEST-01');
        } finally {
            $order->delete();
        }
    }

    /**
     * Memastikan tampilan stok, hak akses kelola stok (Admin & Barista saja),
     * sinkronisasi stok <-> ketersediaan, pengurangan saat order, dan pengembalian saat dibatalkan.
     */
    public function test_stock_management_permissions_and_automatic_sync_on_order_and_cancellation(): void
    {
        $admin = $this->getAdminUser();
        $cashier = $this->getCashierUser();
        $barista = User::where('username', 'barista_test')->firstOrFail();
        $category = Category::firstOrFail();

        $menu = Menu::create([
            'category_id' => $category->id,
            'name' => 'Kopi Uji Stok Sinkron',
            'price' => 18000,
            'stock' => 3,
            'is_available' => true,
        ]);

        try {
            // 1. Admin, Barista, dan Kasir melihat sisa stok; hanya Admin & Barista punya tombol Kelola Stok & modal ringkas (- / angka / +)
            $adminPage = $this->actingAs($admin)->get(route('menus.index', ['search' => 'Kopi Uji Stok Sinkron']));
            $adminPage->assertStatus(200);
            $adminPage->assertSee('Stok: 3');
            $adminPage->assertSee('Kelola Stok');
            $adminPage->assertSee('id="btn-stock-minus"', false);
            $adminPage->assertSee('id="btn-stock-plus"', false);
            $adminPage->assertSee('id="stock-modal-amount"', false);
            $adminPage->assertDontSee('= Atur Stok');

            $baristaPage = $this->actingAs($barista)->get(route('kitchen.products', ['search' => 'Kopi Uji Stok Sinkron']));
            $baristaPage->assertStatus(200);
            $baristaPage->assertSee('Stok: 3');
            $baristaPage->assertSee('Kelola Stok');
            $baristaPage->assertSee('id="btn-stock-minus"', false);
            $baristaPage->assertSee('id="btn-stock-plus"', false);
            $baristaPage->assertSee('id="stock-modal-amount"', false);
            $baristaPage->assertDontSee('= Atur Stok');

            $cashierPage = $this->actingAs($cashier)->get(route('menus.index', ['search' => 'Kopi Uji Stok Sinkron']));
            $cashierPage->assertStatus(200);
            $cashierPage->assertSee('Stok: 3');
            $cashierPage->assertSee('Tersedia');
            $cashierPage->assertDontSee('Kelola Stok');
            $cashierPage->assertDontSee('Tandai Tersedia');
            $cashierPage->assertDontSee('Tandai Habis');
            $cashierPage->assertDontSee('toggleAvail(', false);
            $cashierPage->assertDontSee('id="modal-manage-stock"', false);

            // 2. Kasir diblokir saat mencoba mengubah stok; Barista & Admin diizinkan
            $this->actingAs($cashier)->patch(route('menus.stock', $menu), [
                'action' => 'add',
                'amount' => 5,
            ])->assertRedirect(route('pos.index'));
            $this->assertEquals(3, $menu->fresh()->stock);

            // Barista menambah stok (+2 -> 5)
            $this->actingAs($barista)->patchJson(route('menus.stock', $menu), [
                'action' => 'add',
                'amount' => 2,
            ])->assertStatus(200)->assertJson([
                'success' => true,
                'stock' => 5,
                'is_available' => true,
            ]);
            $this->assertEquals(5, $menu->fresh()->stock);

            // Admin mengatur stok menjadi 0 -> otomatis menjadi Habis & tidak tampil/bisa dipilih di POS
            $this->actingAs($admin)->patchJson(route('menus.stock', $menu), [
                'action' => 'set',
                'amount' => 0,
            ])->assertStatus(200)->assertJson([
                'success' => true,
                'stock' => 0,
                'is_available' => false,
            ]);
            $this->assertFalse($menu->fresh()->is_available);

            $this->actingAs($cashier)->get(route('pos.index'))
                ->assertStatus(200)
                ->assertDontSee('Kopi Uji Stok Sinkron');

            // Kasir tetap ditolak (403) saat toggle; Admin & Barista ditolak (422) jika stok = 0
            $this->actingAs($cashier)->postJson(route('menus.toggle', $menu))->assertStatus(403);
            $this->actingAs($cashier)->postJson(route('kitchen.products.toggle', $menu))->assertStatus(403);
            $this->actingAs($admin)->postJson(route('menus.toggle', $menu))->assertStatus(422);
            $this->actingAs($barista)->postJson(route('kitchen.products.toggle', $menu))->assertStatus(422);

            // Order ke menu stok 0 ditolak backend
            $this->actingAs($cashier)->postJson(route('pos.order'), [
                'order_type' => 'take_away',
                'customer_name' => 'Pelanggan Uji',
                'payment_method' => 'cash',
                'payment_status' => 'paid',
                'cash_given' => 20000,
                'items' => [
                    ['menu_id' => $menu->id, 'quantity' => 1, 'variants' => []],
                ],
            ])->assertStatus(422);

            // Barista restock 2 -> otomatis tersedia kembali (stock = 2, is_available = true)
            $this->actingAs($barista)->patchJson(route('menus.stock', $menu), [
                'action' => 'add',
                'amount' => 2,
            ])->assertStatus(200)->assertJson([
                'success' => true,
                'stock' => 2,
                'is_available' => true,
            ]);

            // Memesan melebihi sisa stok (minta 3 saat stok 2) ditolak
            $this->actingAs($cashier)->postJson(route('pos.order'), [
                'order_type' => 'take_away',
                'customer_name' => 'Pelanggan Uji',
                'payment_method' => 'cash',
                'payment_status' => 'paid',
                'cash_given' => 60000,
                'items' => [
                    ['menu_id' => $menu->id, 'quantity' => 3, 'variants' => []],
                ],
            ])->assertStatus(422);

            // Memesan 2 unit berhasil -> stok otomatis berkurang menjadi 0 dan is_available = false
            $orderRes = $this->actingAs($cashier)->postJson(route('pos.order'), [
                'order_type' => 'take_away',
                'customer_name' => 'Pelanggan Uji',
                'payment_method' => 'cash',
                'payment_status' => 'paid',
                'cash_given' => 40000,
                'items' => [
                    ['menu_id' => $menu->id, 'quantity' => 2, 'variants' => []],
                ],
            ]);
            $orderRes->assertStatus(200);
            $this->assertEquals(0, $menu->fresh()->stock);
            $this->assertFalse($menu->fresh()->is_available);

            $order = Order::where('order_number', $orderRes->json('receipt.order_number'))->firstOrFail();

            // Pembatalan pesanan oleh Kasir otomatis mengembalikan stok (+2) dan mengaktifkan status Tersedia
            $this->actingAs($cashier)->patchJson(route('kitchen.cancel', $order))->assertStatus(200);
            $this->assertEquals(2, $menu->fresh()->stock);
            $this->assertTrue($menu->fresh()->is_available);

            $order->delete();
        } finally {
            $menu->delete();
        }
    }

    /**
     * Memastikan Laporan Penjualan Admin menampilkan Pemasukan Kotor, Pemasukan Bersih,
     * dan Pesanan Dibatalkan dalam grid 3 kolom sesuai filter periode, metode bayar, dan tipe pesanan.
     */
    public function test_admin_reports_page_displays_gross_net_and_cancelled_summaries_matching_filters(): void
    {
        $admin = $this->getAdminUser();
        $cashier = $this->getCashierUser();
        $targetDate = now()->create(2021, 5, 10);

        $paidCashDineIn = Order::forceCreate([
            'order_number' => 'DNC-RPT-TEST-01',
            'user_id' => $cashier->id,
            'order_type' => 'dine_in',
            'subtotal' => 70000,
            'discount_amount' => 0,
            'total_amount' => 70000,
            'payment_method' => 'cash',
            'payment_status' => 'paid',
            'kitchen_status' => 'served',
            'created_at' => $targetDate->copy()->setTime(10, 15),
        ]);

        $paidQrisTakeAway = Order::forceCreate([
            'order_number' => 'DNC-RPT-TEST-02',
            'user_id' => $cashier->id,
            'order_type' => 'take_away',
            'subtotal' => 53000,
            'discount_amount' => 0,
            'total_amount' => 53000,
            'payment_method' => 'qris',
            'payment_status' => 'paid',
            'kitchen_status' => 'served',
            'created_at' => $targetDate->copy()->setTime(11, 20),
        ]);

        $cancelledCashDineIn = Order::forceCreate([
            'order_number' => 'DNC-RPT-TEST-03',
            'user_id' => $cashier->id,
            'order_type' => 'dine_in',
            'subtotal' => 60000,
            'discount_amount' => 0,
            'total_amount' => 60000,
            'payment_method' => 'cash',
            'payment_status' => 'cancelled',
            'kitchen_status' => 'cancelled',
            'created_at' => $targetDate->copy()->setTime(12, 30),
        ]);

        try {
            $dateStr = $targetDate->format('Y-m-d');

            // 1. Semua metode & tipe pada rentang tanggal uji: Bersih 123.000, Batal 60.000, Kotor 183.000
            $allRes = $this->actingAs($admin)->get(route('reports.index', [
                'start_date' => $dateStr,
                'end_date' => $dateStr,
            ]));
            $allRes->assertStatus(200);
            $allRes->assertSee('grid-cols-1 md:grid-cols-3', false);
            $allRes->assertSee('Pemasukan Kotor');
            $allRes->assertSee('Pemasukan Bersih');
            $allRes->assertSee('Pesanan Dibatalkan');
            $allRes->assertSee('Rp 183.000');
            $allRes->assertSee('Rp 123.000');
            $allRes->assertSee('Rp 60.000');
            $allRes->assertViewHas('netRevenue', fn ($val) => (float) $val === 123000.0);
            $allRes->assertViewHas('cancelledRevenue', fn ($val) => (float) $val === 60000.0);
            $allRes->assertViewHas('cancelledOrdersCount', 1);
            $allRes->assertViewHas('grossRevenue', fn ($val) => (float) $val === 183000.0);

            // 2. Filter Metode Bayar = cash & Tipe = dine_in: Bersih 70.000, Batal 60.000, Kotor 130.000
            $filteredRes = $this->actingAs($admin)->get(route('reports.index', [
                'start_date' => $dateStr,
                'end_date' => $dateStr,
                'payment_method' => 'cash',
                'order_type' => 'dine_in',
            ]));
            $filteredRes->assertStatus(200);
            $filteredRes->assertViewHas('netRevenue', fn ($val) => (float) $val === 70000.0);
            $filteredRes->assertViewHas('cancelledRevenue', fn ($val) => (float) $val === 60000.0);
            $filteredRes->assertViewHas('cancelledOrdersCount', 1);
            $filteredRes->assertViewHas('grossRevenue', fn ($val) => (float) $val === 130000.0);
            $filteredRes->assertViewHas('totalPaidOrders', 1);
        } finally {
            $paidCashDineIn->delete();
            $paidQrisTakeAway->delete();
            $cancelledCashDineIn->delete();
        }
    }

    /**
     * Ekstrak konten file di dalam arsip ZIP (.xlsx) untuk verifikasi pengujian tanpa ext-zip.
     */
    protected function extractXlsxEntry(string $zipBinary, string $targetPath): ?string
    {
        $offset = 0;
        $length = strlen($zipBinary);

        while ($offset + 30 <= $length) {
            $sig = unpack('Vsig', substr($zipBinary, $offset, 4))['sig'] ?? 0;
            if ($sig !== 0x04034B50) {
                break;
            }

            $header = unpack('vver/vflag/vmethod/vmtime/vmdate/Vcrc/Vcsize/Vusize/vnlen/velen', substr($zipBinary, $offset + 4, 26));
            $nameStart = $offset + 30;
            $name = substr($zipBinary, $nameStart, $header['nlen']);
            $dataStart = $nameStart + $header['nlen'] + $header['elen'];
            $compressed = substr($zipBinary, $dataStart, $header['csize']);

            if ($name === $targetPath) {
                return $header['method'] === 8 ? gzinflate($compressed) : $compressed;
            }

            $offset = $dataStart + $header['csize'];
        }

        return null;
    }

    /**
     * Memastikan Export Excel (.xlsx) tersedia pada Laporan Penjualan (Admin saja) dan Settlement (Kasir),
     * menghasilkan file .xlsx yang valid serta mematuhi filter dan hak akses.
     */
    public function test_excel_exports_on_reports_and_settlement_respect_filters_and_roles(): void
    {
        $admin = $this->getAdminUser();
        $cashier = $this->getCashierUser();
        $barista = User::where('username', 'barista_test')->firstOrFail();

        $reportDate = now()->create(2021, 6, 15);
        $reportCashOrder = Order::forceCreate([
            'order_number' => 'DNC-XLS-RPT-01',
            'user_id' => $cashier->id,
            'customer_name' => 'Pelanggan Excel Cash',
            'order_type' => 'dine_in',
            'subtotal' => 45000,
            'discount_amount' => 0,
            'total_amount' => 45000,
            'payment_method' => 'cash',
            'payment_status' => 'paid',
            'kitchen_status' => 'served',
            'created_at' => $reportDate->copy()->setTime(10, 0),
        ]);
        $reportQrisOrder = Order::forceCreate([
            'order_number' => 'DNC-XLS-RPT-02',
            'user_id' => $cashier->id,
            'customer_name' => 'Pelanggan Excel QRIS',
            'order_type' => 'take_away',
            'subtotal' => 30000,
            'discount_amount' => 0,
            'total_amount' => 30000,
            'payment_method' => 'qris',
            'payment_status' => 'paid',
            'kitchen_status' => 'served',
            'created_at' => $reportDate->copy()->setTime(11, 0),
        ]);
        $reportCancelledOrder = Order::forceCreate([
            'order_number' => 'DNC-XLS-RPT-03',
            'user_id' => $cashier->id,
            'customer_name' => 'Pelanggan Excel Batal',
            'order_type' => 'dine_in',
            'subtotal' => 20000,
            'discount_amount' => 0,
            'total_amount' => 20000,
            'payment_method' => 'cash',
            'payment_status' => 'cancelled',
            'kitchen_status' => 'cancelled',
            'created_at' => $reportDate->copy()->setTime(12, 0),
        ]);

        $todayOrder = Order::create([
            'order_number' => 'DNC-XLS-SET-01',
            'user_id' => $cashier->id,
            'customer_name' => 'Pelanggan Settlement',
            'order_type' => 'take_away',
            'subtotal' => 35000,
            'discount_amount' => 0,
            'total_amount' => 35000,
            'payment_method' => 'qris',
            'payment_status' => 'paid',
            'kitchen_status' => 'served',
        ]);

        try {
            // 1. Tombol Export Excel tampil di Laporan Penjualan Admin & Settlement Kasir (tanpa tombol cetak)
            $this->actingAs($admin)->get(route('reports.index'))
                ->assertStatus(200)
                ->assertSee('Export Excel')
                ->assertDontSee('Cetak Laporan')
                ->assertSee(route('reports.export'), false);

            $this->actingAs($cashier)->get(route('settlement.index'))
                ->assertStatus(200)
                ->assertSee('Export Excel')
                ->assertDontSee('Cetak Bukti Settlement')
                ->assertSee(route('settlement.export'), false);

            // 2. Hak akses endpoint Export Excel Laporan Penjualan hanya Admin
            $this->actingAs($cashier)->get(route('reports.export'))->assertRedirect(route('pos.index'));
            $this->actingAs($barista)->get(route('reports.export'))->assertRedirect(route('kitchen.index'));

            // Hak akses endpoint Export Excel Settlement ditolak untuk Barista
            $this->actingAs($barista)->get(route('settlement.export'))->assertRedirect(route('kitchen.index'));

            // 3. Unduh Export Excel Laporan Penjualan dengan filter metode cash & rentang tanggal
            $dateStr = $reportDate->format('Y-m-d');
            $reportExport = $this->actingAs($admin)->get(route('reports.export', [
                'start_date' => $dateStr,
                'end_date' => $dateStr,
                'payment_method' => 'cash',
            ]));
            $reportExport->assertStatus(200);
            $reportExport->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            $this->assertStringContainsString("laporan-penjualan-{$dateStr}.xlsx", (string) $reportExport->headers->get('Content-Disposition'));

            $reportBinary = $reportExport->streamedContent();
            $this->assertStringStartsWith("PK\x03\x04", $reportBinary);

            $reportSheetXml = $this->extractXlsxEntry($reportBinary, 'xl/worksheets/sheet1.xml');
            $this->assertNotNull($reportSheetXml);
            $this->assertNotFalse(simplexml_load_string($reportSheetXml));
            $this->assertStringContainsString('LAPORAN PENJUALAN', $reportSheetXml);
            $this->assertStringContainsString('Pemasukan Kotor (Gross)', $reportSheetXml);
            $this->assertStringContainsString('Pemasukan Bersih (Net)', $reportSheetXml);
            $this->assertStringContainsString('Pesanan Dibatalkan (Nominal)', $reportSheetXml);
            $this->assertStringContainsString('DNC-XLS-RPT-01', $reportSheetXml);
            $this->assertStringContainsString('DNC-XLS-RPT-03', $reportSheetXml);
            $this->assertStringNotContainsString('DNC-XLS-RPT-02', $reportSheetXml);

            // 4. Unduh Export Excel Bukti Settlement sebagai Kasir
            $todayStr = now()->format('Y-m-d');
            $settlementExport = $this->actingAs($cashier)->get(route('settlement.export'));
            $settlementExport->assertStatus(200);
            $settlementExport->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            $this->assertStringContainsString("settlement-kasir-{$todayStr}.xlsx", (string) $settlementExport->headers->get('Content-Disposition'));

            $settlementBinary = $settlementExport->streamedContent();
            $this->assertStringStartsWith("PK\x03\x04", $settlementBinary);

            $settlementSheetXml = $this->extractXlsxEntry($settlementBinary, 'xl/worksheets/sheet1.xml');
            $this->assertNotNull($settlementSheetXml);
            $this->assertNotFalse(simplexml_load_string($settlementSheetXml));
            $this->assertStringContainsString('BUKTI SETTLEMENT SHIFT', $settlementSheetXml);
            $this->assertStringContainsString($cashier->name, $settlementSheetXml);
            $this->assertStringContainsString('Tunai (Laci Kasir)', $settlementSheetXml);
            $this->assertStringContainsString('QRIS (Rekening / E-Wallet)', $settlementSheetXml);
            $this->assertStringContainsString('DNC-XLS-SET-01', $settlementSheetXml);
        } finally {
            $reportCashOrder->delete();
            $reportQrisOrder->delete();
            $reportCancelledOrder->delete();
            $todayOrder->delete();
        }
    }

    /**
     * Memastikan tampilan preview & cetak struk di POS, Tagihan Aktif, dan Riwayat Transaksi
     * menggunakan kontainer ringkas (320px / 80mm), perataan tabular-nums, dan helper cetak monokrom.
     */
    public function test_receipt_preview_and_print_layout_are_compact_monochrome_and_consistent(): void
    {
        $cashier = $this->getCashierUser();

        foreach ([
            ['route' => 'pos.index', 'elementId' => 'printable-receipt'],
            ['route' => 'bills.index', 'elementId' => 'printable-bill-receipt'],
            ['route' => 'history.index', 'elementId' => 'history-receipt-content'],
        ] as $page) {
            $response = $this->actingAs($cashier)->get(route($page['route']));
            $response->assertStatus(200);
            $response->assertSee($page['elementId'], false);
            $response->assertSee('max-w-[320px]', false);
            $response->assertSee('tabular-nums', false);
            $response->assertSee("openMonochromeReceiptPrintWindow('{$page['elementId']}'", false);
            $response->assertSee('max-width: 80mm !important;', false);
            $response->assertSee('max-width: 310px', false);
            $response->assertSee('.hidden { display: none !important; }', false);

            $html = $response->getContent();
            $this->assertSame(1, substr_count($html, '</head>'));
            $this->assertSame(1, substr_count($html, '</body>'));
            $this->assertSame(
                preg_match_all('/<script\b/i', $html),
                preg_match_all('/<\/script>/i', $html)
            );
            $htmlWithoutScripts = (string) preg_replace('/<script\b[^>]*>.*?<\/script>/is', '', $html);
            $this->assertStringNotContainsString('doc.close();', $htmlWithoutScripts);
            $this->assertStringNotContainsString('style.textContent =', $htmlWithoutScripts);
            $this->assertStringNotContainsString('win.print();', $htmlWithoutScripts);
        }
    }
}
