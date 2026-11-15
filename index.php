<?php
/**
 * =========================================================================
 * SUNDARA COFFEE & RESTO — FULL PHP POS DASHBOARD (21ST STYLE)
 * =========================================================================
 * Fitur:
 * - Full PHP Native OOP (MenuItem, MinumanKopi, MakananResto, Pesanan)
 * - State Management: PHP Session
 * - Visual System: Modern 21st.dev Style + Mode Terang & Mode Malam (Dark Mode)
 * - Struk Thermal Digital Printable
 * =========================================================================
 */

// Memuat kelas-kelas OOP sebelum session_start untuk kelancaran serialisasi objek
require_once __DIR__ . '/classes/MenuItem.php';
require_once __DIR__ . '/classes/MinumanKopi.php';
require_once __DIR__ . '/classes/MakananResto.php';
require_once __DIR__ . '/classes/Pesanan.php';
require_once __DIR__ . '/data/menu.php';

session_start();

// --- 1. INISIALISASI SESSION STOK & KERANJANG ---
if (!isset($_SESSION['stok'])) {
    $_SESSION['stok'] = [
        'KOP-01' => 30,
        'KOP-02' => 45,
        'KOP-03' => 40,
        'KOP-04' => 20,
        'NKP-01' => 25,
        'NKP-02' => 35,
        'MKN-01' => 20,
        'MKN-02' => 15,
        'MKN-03' => 22,
        'MKN-04' => 18,
    ];
}

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}
if (!isset($_SESSION['customer_name']) || $_SESSION['customer_name'] === 'Sanz Rivaldi') {
    $_SESSION['customer_name'] = '';
}
if (!isset($_SESSION['table_number']) || $_SESSION['table_number'] === '04') {
    $_SESSION['table_number'] = '';
}
if (!isset($_SESSION['flash_message'])) {
    $_SESSION['flash_message'] = null;
}

// Inisialisasi katalog menu dan sinkronkan stok dari session
$katalog = getMenuCatalog();
foreach ($katalog as $kode => &$itemData) {
    if (isset($_SESSION['stok'][$kode])) {
        $itemData['objek']->setStok($_SESSION['stok'][$kode]);
    }
}
unset($itemData);

// Inisialisasi objek Pesanan dari data session
$pesanan = new Pesanan($_SESSION['customer_name'], $_SESSION['table_number']);
foreach ($_SESSION['cart'] as $cartItem) {
    if (isset($cartItem['objek']) && $cartItem['objek'] instanceof MenuItem) {
        $pesanan->tambahItem($cartItem['objek'], $cartItem['qty']);
    }
}

// Format Rupiah helper
function rupiah(float $angka): string {
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

// Deteksi apakah request AJAX
$isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') 
          || (isset($_GET['format']) && $_GET['format'] === 'json')
          || (strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false);

// --- 2. CONTROLLER / AKSI TRANSAKSI SERVER PHP ---
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $action = $_POST['action'] ?? '';

    // Aksi 1: Tambah Item ke Keranjang (Instansiasi Objek OOP Dinamis)
    if ($action === 'add') {
        $kode = $_POST['kode'] ?? '';
        $qty = max(1, (int)($_POST['qty'] ?? 1));

        if (isset($katalog[$kode])) {
            $baseObj = $katalog[$kode]['objek'];
            $newObj = null;

            // Cek ketersediaan stok
            $currentStock = $baseObj->getStok();
            if ($currentStock < $qty) {
                if ($isAjax) {
                    header('Content-Type: application/json');
                    echo json_encode(['success' => false, 'message' => "Stok {$baseObj->getNama()} tidak mencukupi (Tersisa: {$currentStock})"]);
                    exit;
                }
                $_SESSION['flash_message'] = ['type' => 'error', 'text' => "Stok {$baseObj->getNama()} tidak mencukupi!"];
                header("Location: index.php");
                exit;
            }

            // Instansiasi berdasarkan tipe kelas anak (Polimorfisme)
            if ($baseObj instanceof MinumanKopi) {
                $ukuran = $_POST['ukuran'] ?? 'M';
                $suhu = $_POST['suhu'] ?? 'Dingin';
                $levelGula = (int)($_POST['levelGula'] ?? 100);
                $tambahanShot = (int)($_POST['tambahanShot'] ?? 0);
                $topping = $_POST['topping'] ?? 'Tidak Ada';

                $newObj = new MinumanKopi(
                    $baseObj->getKode(),
                    $baseObj->getNama(),
                    $baseObj->getHarga(),
                    $baseObj->getStok(),
                    $ukuran,
                    $suhu,
                    $levelGula,
                    $tambahanShot,
                    $topping
                );
            } elseif ($baseObj instanceof MakananResto) {
                $porsi = $_POST['porsi'] ?? 'Regular';
                $levelPedas = (int)($_POST['levelPedas'] ?? 0);
                $catatanKoki = trim($_POST['catatanKoki'] ?? '');

                $newObj = new MakananResto(
                    $baseObj->getKode(),
                    $baseObj->getNama(),
                    $baseObj->getHarga(),
                    $baseObj->getStok(),
                    $porsi,
                    $levelPedas,
                    15,
                    true,
                    $catatanKoki
                );
            } else {
                $newObj = new MenuItem(
                    $baseObj->getKode(),
                    $baseObj->getNama(),
                    $baseObj->getHarga(),
                    $baseObj->getStok(),
                    $baseObj->getKategori()
                );
            }

            // Tambahkan ke Pesanan
            $pesanan->tambahItem($newObj, $qty);
            $_SESSION['cart'] = $pesanan->getItems();

            if ($isAjax) {
                header('Content-Type: application/json');
                echo json_encode([
                    'success' => true,
                    'message' => "Berhasil menambahkan {$newObj->getNama()}",
                    'cart_count' => count($pesanan->getItems()),
                    'subtotal' => $pesanan->hitungSubtotal(),
                    'pajak' => $pesanan->hitungPajak(),
                    'total' => $pesanan->hitungTotal(),
                    'items' => $pesanan->getItems()
                ]);
                exit;
            }

            header("Location: index.php");
            exit;
        }
    }

    // Aksi 2: Ubah Kuantitas Item di Keranjang
    if ($action === 'update_qty') {
        $key = $_POST['key'] ?? '';
        $delta = (int)($_POST['delta'] ?? 0);

        $pesanan->ubahQty($key, $delta);
        $_SESSION['cart'] = $pesanan->getItems();

        if ($isAjax) {
            header('Content-Type: application/json');
            echo json_encode([
                'success' => true,
                'cart_count' => count($pesanan->getItems()),
                'subtotal' => $pesanan->hitungSubtotal(),
                'pajak' => $pesanan->hitungPajak(),
                'total' => $pesanan->hitungTotal(),
                'items' => $pesanan->getItems()
            ]);
            exit;
        }

        header("Location: index.php");
        exit;
    }

    // Aksi 3: Kosongkan Keranjang
    if ($action === 'clear_cart') {
        $pesanan->kosongkan();
        $_SESSION['cart'] = [];

        if ($isAjax) {
            header('Content-Type: application/json');
            echo json_encode(['success' => true]);
            exit;
        }

        header("Location: index.php");
        exit;
    }

    // Aksi 4: Checkout & Cetak Struk Digital (FR-07, FR-08, FR-09)
    if ($action === 'checkout') {
        $customerName = trim($_POST['customer_name'] ?? '') ?: 'Tamu Pelanggan';
        $tableNumber = trim($_POST['table_number'] ?? '') ?: '01';

        $_SESSION['customer_name'] = $customerName;
        $_SESSION['table_number'] = $tableNumber;
        $pesanan->setNamaPelanggan($customerName);
        $pesanan->setNomorMeja($tableNumber);

        $cartItems = $pesanan->getItems();
        if (empty($cartItems)) {
            if ($isAjax) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Keranjang masih kosong!']);
                exit;
            }
            header("Location: index.php");
            exit;
        }

        // Validasi stok seluruh item (FR-09)
        foreach ($cartItems as $item) {
            $kode = $item['kode'];
            $qty = $item['qty'];
            if (!isset($_SESSION['stok'][$kode]) || $_SESSION['stok'][$kode] < $qty) {
                $msg = "Stok untuk {$item['nama']} tidak mencukupi!";
                if ($isAjax) {
                    header('Content-Type: application/json');
                    echo json_encode(['success' => false, 'message' => $msg]);
                    exit;
                }
                $_SESSION['flash_message'] = ['type' => 'error', 'text' => $msg];
                header("Location: index.php");
                exit;
            }
        }

        // Pengurangan stok menggunakan method kurangiStok() dari objek MenuItem (FR-09)
        foreach ($cartItems as $item) {
            $kode = $item['kode'];
            $qty = $item['qty'];
            $_SESSION['stok'][$kode] -= $qty;
        }

        // Hasilkan struk digital via method OOP Pesanan::cetakStruk()
        $strukText = $pesanan->cetakStruk();
        $invoiceId = 'SND-' . date('Ymd') . '-' . str_pad((string)rand(100, 999), 3, '0', STR_PAD_LEFT);

        $_SESSION['last_receipt'] = [
            'invoice_id' => $invoiceId,
            'waktu' => date('d/m/Y H:i') . ' WIB',
            'customer_name' => $customerName,
            'table_number' => $tableNumber,
            'items' => $cartItems,
            'subtotal' => $pesanan->hitungSubtotal(),
            'pajak' => $pesanan->hitungPajak(),
            'total' => $pesanan->hitungTotal(),
            'raw_text' => $strukText
        ];

        // Kosongkan keranjang setelah checkout sukses
        $_SESSION['cart'] = [];

        if ($isAjax) {
            header('Content-Type: application/json');
            echo json_encode([
                'success' => true,
                'receipt' => $_SESSION['last_receipt']
            ]);
            exit;
        }

        header("Location: index.php?receipt=1");
        exit;
    }

    // Aksi 5: Reset Stok ke Awal (Fitur Pengujian Dosen)
    if ($action === 'reset_stok') {
        unset($_SESSION['stok']);
        unset($_SESSION['cart']);
        header("Location: index.php");
        exit;
    }
}

// Ambil data struk terakhir jika ada
$lastReceipt = $_SESSION['last_receipt'] ?? null;
$showReceiptOnLoad = isset($_GET['receipt']) && $lastReceipt !== null;
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Sundara Coffee & Resto — Modern POS</title>

  <!-- Google Fonts: Plus Jakarta Sans & Outfit (21st Style) -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=JetBrains+Mono:wght@400;600;700&display=swap" rel="stylesheet">

  <!-- Script Pencegah Flash Tema Gelap (Dark Mode Init) -->
  <script>
    if (localStorage.getItem('sundara_theme') === 'dark' || (!('sundara_theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
      document.documentElement.classList.add('dark');
    } else {
      document.documentElement.classList.remove('dark');
    }
  </script>

  <!-- Tailwind CSS CDN dengan Dukungan Dark Mode Class -->
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      darkMode: 'class',
      theme: {
        extend: {
          colors: {
            sundara: {
              50: '#FDF8F5',
              100: '#FAF0E8',
              200: '#F4DFCF',
              300: '#EBC9B0',
              400: '#DC9B6E',
              500: '#C26D2D', // Warm Caramel Accent
              600: '#A95820',
              700: '#7E3F18',
              800: '#4D2510',
              900: '#2A1409',
              950: '#170B05'  // Deep Espresso
            },
            surface: {
              DEFAULT: '#FFFFFF',
              canvas: '#F8F6F2',
              card: '#FFFFFF',
              border: '#E8E3DA',
              muted: '#716B64'
            },
            dark: {
              bg: '#110D0A',       // Sangat gelap bernuansa warm espresso
              surface: '#1A1410',  // Surface panel & navbar gelap
              card: '#221A15',     // Kartu produk mode gelap
              border: '#322720',   // Border halus warm
              borderLight: '#42342B',
              text: '#F5ECE3',     // Teks cream lembut
              muted: '#A5978C'     // Teks sekunder abu-abu hangat
            }
          },
          fontFamily: {
            sans: ['"Plus Jakarta Sans"', 'sans-serif'],
            display: ['"Outfit"', 'sans-serif'],
            mono: ['"JetBrains Mono"', 'monospace']
          },
          boxShadow: {
            '21st': '0 1px 2px 0 rgba(0, 0, 0, 0.03), 0 4px 16px -2px rgba(23, 11, 5, 0.05)',
            '21st-hover': '0 8px 24px -4px rgba(194, 109, 45, 0.15), 0 4px 8px -2px rgba(23, 11, 5, 0.06)',
            'ticket': '0 20px 40px -10px rgba(0, 0, 0, 0.35)'
          }
        }
      }
    }
  </script>

  <!-- Lucide Icons -->
  <script src="https://unpkg.com/lucide@latest"></script>

  <style>
    ::-webkit-scrollbar { width: 5px; height: 5px; }
    ::-webkit-scrollbar-track { background: transparent; }
    ::-webkit-scrollbar-thumb { background: #D6CEC4; border-radius: 9999px; }
    ::-webkit-scrollbar-thumb:hover { background: #C26D2D; }

    .dark ::-webkit-scrollbar-thumb { background: #3E3027; }
    .dark ::-webkit-scrollbar-thumb:hover { background: #C26D2D; }

    @media print {
      body * { visibility: hidden !important; }
      #printable-receipt-area, #printable-receipt-area * { visibility: visible !important; }
      #printable-receipt-area {
        position: absolute;
        left: 0;
        top: 0;
        width: 100%;
        margin: 0;
        padding: 0;
      }
    }
  </style>
</head>
<body class="bg-surface-canvas text-sundara-950 dark:bg-dark-bg dark:text-dark-text font-sans antialiased h-screen overflow-hidden flex flex-col select-none transition-colors duration-200">

  <!-- ================= TOP NAVIGATION BAR ================= -->
  <header class="bg-surface/90 dark:bg-dark-surface/90 backdrop-blur-md border-b border-surface-border dark:border-dark-border px-5 py-3 flex items-center justify-between shrink-0 z-30 shadow-xs transition-colors duration-200">
    <div class="flex items-center gap-4">
      <div class="flex items-center gap-3">
        <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-sundara-900 to-sundara-950 text-amber-300 flex items-center justify-center shadow-md ring-1 ring-sundara-500/30">
          <i data-lucide="coffee" class="w-5 h-5 text-sundara-400"></i>
        </div>
        <div>
          <h1 class="font-display font-extrabold text-lg text-sundara-950 dark:text-dark-text tracking-tight leading-tight">Sundara Coffee</h1>
          <p class="text-[11px] text-surface-muted dark:text-dark-muted font-medium">Good Coffee, Great Resto • Sukabumi</p>
        </div>
      </div>
    </div>

    <!-- Center Status Badges -->
    <div class="hidden md:flex items-center gap-2.5">
      <div class="flex items-center gap-2 px-3 py-1.5 rounded-full bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200/80 dark:border-emerald-800/40 text-emerald-800 dark:text-emerald-300 text-xs font-medium">
        <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
        <span>Kasir 01 • Shift Aktif</span>
      </div>
      <div class="flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-stone-100 dark:bg-dark-card border border-stone-200 dark:border-dark-border text-stone-600 dark:text-dark-muted text-xs font-medium">
        <i data-lucide="store" class="w-3.5 h-3.5 text-sundara-500"></i>
        <span>Outlet Bhayangkara</span>
      </div>
    </div>

    <!-- Right Controls: Dark Mode Toggle, Clock, Reset & Mobile Cart -->
    <div class="flex items-center gap-2.5">
      
      <!-- Tombol Toggle Mode Terang & Gelap (Dark Mode Switcher) -->
      <button 
        type="button" 
        id="theme-toggle-btn"
        onclick="toggleDarkMode()" 
        title="Ganti Mode Terang / Gelap" 
        class="flex items-center gap-1.5 px-2.5 py-1.5 rounded-xl bg-stone-100 dark:bg-dark-card border border-stone-200 dark:border-dark-border text-stone-700 dark:text-amber-300 hover:bg-stone-200 dark:hover:bg-dark-border transition shadow-2xs text-xs font-semibold"
      >
        <span id="theme-icon-container">
          <i data-lucide="moon" class="w-4 h-4 text-stone-600 dark:hidden"></i>
          <i data-lucide="sun" class="w-4 h-4 text-amber-400 hidden dark:inline-block"></i>
        </span>
        <span class="hidden sm:inline text-[11px]" id="theme-label-text">Mode</span>
      </button>

      <!-- Live Clock Widget -->
      <div class="hidden sm:flex flex-col items-end px-3 py-1 bg-stone-100/70 dark:bg-dark-card rounded-xl border border-surface-border dark:border-dark-border">
        <div id="live-time" class="font-mono font-bold text-sm text-sundara-950 dark:text-dark-text leading-tight">00:00:00 WIB</div>
        <div id="live-date" class="text-[10px] text-surface-muted dark:text-dark-muted font-medium">Memuat tanggal...</div>
      </div>

      <!-- Mobile Cart Toggle -->
      <button onclick="toggleCartDrawer()" class="lg:hidden relative p-2.5 rounded-xl bg-sundara-950 dark:bg-sundara-600 text-white flex items-center gap-2">
        <i data-lucide="shopping-bag" class="w-4 h-4"></i>
        <span id="mobile-cart-count" class="bg-sundara-500 text-white text-[11px] font-bold px-2 py-0.5 rounded-full">
          <?= count($pesanan->getItems()) ?>
        </span>
      </button>

      <!-- Reset Session Stock Button -->
      <form method="POST" onsubmit="return confirm('Reset stok semua produk ke angka awal?');">
        <input type="hidden" name="action" value="reset_stok">
        <button type="submit" title="Reset Stok ke Default" class="p-2 rounded-xl text-stone-500 dark:text-stone-400 hover:text-stone-900 dark:hover:text-white hover:bg-stone-100 dark:hover:bg-dark-card transition">
          <i data-lucide="rotate-ccw" class="w-4 h-4"></i>
        </button>
      </form>
    </div>
  </header>

  <!-- ================= MAIN SPLIT CONTENT ================= -->
  <div class="flex flex-1 overflow-hidden relative">

    <!-- ================= 1. MENU CATALOG (70% WIDTH) ================= -->
    <main class="flex-1 flex flex-col overflow-hidden bg-surface-canvas dark:bg-dark-bg transition-colors duration-200">
      
      <!-- Action & Filter Bar (21st Style) -->
      <section class="p-4 md:p-6 pb-2 shrink-0 space-y-4">
        <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3">
          
          <!-- Search Bar -->
          <div class="relative flex-1 max-w-lg">
            <i data-lucide="search" class="w-4 h-4 text-surface-muted dark:text-dark-muted absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
            <input 
              type="text" 
              id="search-input"
              oninput="filterMenuClient(this.value)"
              placeholder="Search..." 
              class="w-full pl-10 pr-9 py-2 bg-surface dark:bg-dark-surface text-sm text-sundara-950 dark:text-dark-text placeholder-surface-muted/60 dark:placeholder-dark-muted/60 rounded-xl border border-surface-border dark:border-dark-border shadow-xs focus:outline-none focus:ring-2 focus:ring-sundara-500/40 transition"
            >
            <button id="clear-search-btn" onclick="clearSearchClient()" class="hidden absolute right-3 top-1/2 -translate-y-1/2 text-surface-muted hover:text-sundara-950 dark:hover:text-white">
              <i data-lucide="x" class="w-4 h-4"></i>
            </button>
          </div>

          <div class="flex items-center gap-2 text-xs text-surface-muted dark:text-dark-muted font-medium">
            <span class="inline-block w-2 h-2 rounded-full bg-sundara-500"></span>
            <span>Katalog Siap Pesan</span>
          </div>
        </div>

        <!-- 21st Segmented Pills Category Tabs -->
        <div class="flex items-center justify-between border-b border-surface-border/60 dark:border-dark-border pb-3">
          <div class="flex items-center gap-2 overflow-x-auto py-1">
            <button onclick="setCategoryFilter('all')" data-cat="all" class="category-pill active flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-semibold transition-all bg-sundara-950 dark:bg-sundara-500 text-white shadow-xs">
              <i data-lucide="grid" class="w-3.5 h-3.5"></i>
              <span>Semua Menu</span>
              <span class="ml-1 text-[10px] px-1.5 py-0.2 rounded-full bg-white/20 text-white"><?= count($katalog) ?></span>
            </button>

            <button onclick="setCategoryFilter('Kopi')" data-cat="Kopi" class="category-pill flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-medium transition-all bg-surface dark:bg-dark-surface border border-surface-border dark:border-dark-border text-surface-muted dark:text-dark-muted hover:text-sundara-950 dark:hover:text-white hover:bg-stone-100 dark:hover:bg-dark-card">
              <i data-lucide="coffee" class="w-3.5 h-3.5 text-sundara-500"></i>
              <span>Kopi</span>
              <span class="ml-1 text-[10px] px-1.5 py-0.2 rounded-full bg-stone-200 dark:bg-dark-border text-sundara-900 dark:text-dark-text">4</span>
            </button>

            <button onclick="setCategoryFilter('Non-Kopi')" data-cat="Non-Kopi" class="category-pill flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-medium transition-all bg-surface dark:bg-dark-surface border border-surface-border dark:border-dark-border text-surface-muted dark:text-dark-muted hover:text-sundara-950 dark:hover:text-white hover:bg-stone-100 dark:hover:bg-dark-card">
              <i data-lucide="sparkles" class="w-3.5 h-3.5 text-amber-500"></i>
              <span>Non-Kopi</span>
              <span class="ml-1 text-[10px] px-1.5 py-0.2 rounded-full bg-stone-200 dark:bg-dark-border text-sundara-900 dark:text-dark-text">2</span>
            </button>

            <button onclick="setCategoryFilter('Makanan')" data-cat="Makanan" class="category-pill flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-medium transition-all bg-surface dark:bg-dark-surface border border-surface-border dark:border-dark-border text-surface-muted dark:text-dark-muted hover:text-sundara-950 dark:hover:text-white hover:bg-stone-100 dark:hover:bg-dark-card">
              <i data-lucide="utensils" class="w-3.5 h-3.5 text-rose-500"></i>
              <span>Makanan & Pastry</span>
              <span class="ml-1 text-[10px] px-1.5 py-0.2 rounded-full bg-stone-200 dark:bg-dark-border text-sundara-900 dark:text-dark-text">4</span>
            </button>
          </div>

          <div class="hidden lg:flex items-center text-xs text-surface-muted dark:text-dark-muted font-medium">
            <span>Total: <?= count($katalog) ?> Menu</span>
          </div>
        </div>
      </section>

      <!-- Scrollable Products Grid (Dirender Murni oleh PHP) -->
      <section class="flex-1 overflow-y-auto px-4 md:px-6 pb-12 pt-1">
        <div id="product-grid" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-2 xl:grid-cols-3 gap-4 md:gap-5">
          <?php foreach ($katalog as $kode => $item): ?>
            <?php 
              $obj = $item['objek']; 
              $className = get_class($obj);
              $typeLabel = match($className) {
                'MinumanKopi' => 'Minuman Kopi',
                'MakananResto' => 'Makanan Resto',
                'MenuItem' => 'Menu Item',
                default => trim(preg_replace('/([A-Z])/', ' $1', $className))
              };
            ?>
            <div 
              class="product-card group bg-surface dark:bg-dark-surface rounded-2xl border border-surface-border dark:border-dark-border overflow-hidden shadow-21st hover:shadow-21st-hover hover:-translate-y-1 transition-all duration-200 flex flex-col justify-between"
              data-kode="<?= htmlspecialchars($kode) ?>"
              data-nama="<?= htmlspecialchars(strtolower($obj->getNama())) ?>"
              data-kategori="<?= htmlspecialchars($obj->getKategori()) ?>"
              data-deskripsi="<?= htmlspecialchars(strtolower($item['deskripsi'])) ?>"
              data-type="<?= htmlspecialchars($className) ?>"
              data-harga="<?= $obj->getHarga() ?>"
              data-stok="<?= $obj->getStok() ?>"
            >
              <div>
                <!-- Image Container with Badges -->
                <div class="relative h-44 overflow-hidden bg-stone-100 dark:bg-dark-card">
                  <img 
                    src="<?= htmlspecialchars($item['gambar']) ?>" 
                    alt="<?= htmlspecialchars($obj->getNama()) ?>" 
                    class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500 ease-out"
                    loading="lazy"
                  >
                  <div class="absolute inset-0 bg-gradient-to-t from-sundara-950/70 via-transparent to-transparent opacity-60"></div>
                  
                  <?php if (!empty($item['badge'])): ?>
                    <span class="absolute top-2.5 left-2.5 px-2.5 py-0.5 rounded-full text-[10px] font-bold tracking-wide uppercase bg-sundara-950/90 text-amber-300 shadow-sm backdrop-blur-xs">
                      <?= htmlspecialchars($item['badge']) ?>
                    </span>
                  <?php endif; ?>

                  <!-- Stock Status Badge (FR-09) -->
                  <span class="absolute bottom-2.5 left-2.5 px-2 py-0.5 rounded-md text-[10px] font-medium bg-white/90 dark:bg-dark-surface/90 text-sundara-950 dark:text-dark-text backdrop-blur-xs flex items-center gap-1 shadow-xs">
                    <span class="w-1.5 h-1.5 rounded-full <?= $obj->getStok() > 10 ? 'bg-emerald-500' : ($obj->getStok() > 0 ? 'bg-amber-500' : 'bg-rose-500') ?>"></span>
                    Stok: <?= $obj->getStok() ?>
                  </span>

                  <!-- Code Pill -->
                  <span class="absolute top-2.5 right-2.5 px-2 py-0.5 rounded-md text-[10px] font-mono font-semibold bg-white/85 dark:bg-dark-surface/85 text-sundara-950 dark:text-dark-text">
                    <?= htmlspecialchars($obj->getKode()) ?>
                  </span>
                </div>

                <!-- Content -->
                <div class="p-4">
                  <div class="flex items-center gap-1.5 text-[10px] text-surface-muted dark:text-dark-muted font-bold uppercase tracking-wider mb-1">
                    <span><?= htmlspecialchars($obj->getKategori()) ?></span>
                    <span>•</span>
                    <span class="text-sundara-600 dark:text-amber-400 font-mono"><?= $typeLabel ?></span>
                  </div>
                  <h3 class="font-display font-bold text-sm text-sundara-950 dark:text-dark-text group-hover:text-sundara-600 dark:group-hover:text-amber-400 transition-colors line-clamp-1">
                    <?= htmlspecialchars($obj->getNama()) ?>
                  </h3>
                  <p class="text-xs text-surface-muted dark:text-dark-muted mt-1 line-clamp-2 leading-relaxed">
                    <?= htmlspecialchars($item['deskripsi']) ?>
                  </p>
                </div>
              </div>

              <!-- Bottom Price & Action -->
              <div class="p-4 pt-2 border-t border-surface-border/60 dark:border-dark-border flex items-center justify-between">
                <div>
                  <span class="text-[10px] text-surface-muted dark:text-dark-muted font-bold uppercase block leading-none">Harga</span>
                  <span class="font-mono font-extrabold text-sm text-sundara-950 dark:text-amber-300"><?= rupiah($obj->getHarga()) ?></span>
                </div>

                <?php if ($obj->getStok() > 0): ?>
                  <button 
                    onclick="openCustomModal('<?= htmlspecialchars($kode) ?>', '<?= htmlspecialchars(addslashes($obj->getNama())) ?>', '<?= $className ?>', <?= $obj->getHarga() ?>)"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-sundara-500 hover:bg-sundara-600 active:scale-95 text-white font-semibold text-xs shadow-2xs transition duration-150"
                  >
                    <i data-lucide="sliders" class="w-3.5 h-3.5"></i>
                    <span>Pilih / Custom</span>
                  </button>
                <?php else: ?>
                  <button disabled class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-stone-200 dark:bg-stone-800 text-stone-500 dark:text-stone-400 font-semibold text-xs cursor-not-allowed">
                    <span>Stok Habis</span>
                  </button>
                <?php endif; ?>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </section>
    </main>

    <!-- ================= 2. ORDER CART SIDEBAR (30% WIDTH) ================= -->
    <aside id="cart-sidebar" class="fixed inset-y-0 right-0 z-40 w-full sm:w-[420px] lg:relative lg:w-96 xl:w-[400px] bg-surface dark:bg-dark-surface border-l border-surface-border dark:border-dark-border flex flex-col shadow-21st lg:shadow-none transform translate-x-full lg:translate-x-0 transition-all duration-300 ease-in-out shrink-0">
      
      <!-- Cart Header & Customer Inputs (FR-07) -->
      <form id="checkout-form" method="POST" action="index.php" class="contents">
        <input type="hidden" name="action" value="checkout">

        <div class="p-4 border-b border-surface-border/80 dark:border-dark-border bg-stone-50/70 dark:bg-dark-card/60">
          <div class="flex items-center justify-between mb-3">
            <div class="flex items-center gap-2">
              <div class="w-7 h-7 rounded-lg bg-sundara-500/10 text-sundara-600 dark:text-amber-400 flex items-center justify-center font-bold text-xs">
                <i data-lucide="shopping-bag" class="w-4 h-4"></i>
              </div>
              <h2 class="font-display font-bold text-base text-sundara-950 dark:text-dark-text">Pesanan Aktif</h2>
              <span class="text-[10px] font-mono px-2 py-0.5 rounded-full bg-sundara-100 dark:bg-dark-border text-sundara-700 dark:text-amber-300 font-bold border border-sundara-200 dark:border-dark-border">
                #SND-882
              </span>
            </div>
            <button type="button" onclick="toggleCartDrawer()" class="lg:hidden p-1.5 text-surface-muted hover:text-sundara-950 dark:hover:text-white">
              <i data-lucide="x" class="w-5 h-5"></i>
            </button>
          </div>

          <!-- FR-07 Form: Nama Pelanggan & Nomor Meja -->
          <div class="grid grid-cols-2 gap-2 pt-1">
            <div>
              <label class="block text-[11px] font-bold text-sundara-900 dark:text-dark-text mb-1 flex items-center gap-1">
                <i data-lucide="user" class="w-3 h-3 text-sundara-500"></i>
                <span>Nama Pelanggan</span>
              </label>
              <input 
                type="text" 
                name="customer_name"
                id="input-customer-name" 
                value="<?= htmlspecialchars($_SESSION['customer_name'] ?? '') ?>" 
                placeholder="Nama Pelanggan"
                required
                class="w-full bg-white dark:bg-dark-bg border border-surface-border dark:border-dark-border rounded-lg px-2.5 py-1.5 text-xs text-sundara-950 dark:text-dark-text focus:outline-none focus:ring-1 focus:ring-sundara-500 shadow-2xs font-medium"
              >
            </div>
            <div>
              <label class="block text-[11px] font-bold text-sundara-900 dark:text-dark-text mb-1 flex items-center gap-1">
                <i data-lucide="layout" class="w-3 h-3 text-sundara-500"></i>
                <span>Nomor Meja</span>
              </label>
              <input 
                type="text" 
                name="table_number"
                id="input-table-number" 
                value="<?= htmlspecialchars($_SESSION['table_number'] ?? '') ?>" 
                placeholder="No. Meja"
                required
                class="w-full bg-white dark:bg-dark-bg border border-surface-border dark:border-dark-border rounded-lg px-2.5 py-1.5 text-xs text-sundara-950 dark:text-dark-text focus:outline-none focus:ring-1 focus:ring-sundara-500 shadow-2xs font-mono font-semibold"
              >
            </div>
          </div>
        </div>

        <!-- Order Items List (Scrollable - Dirender oleh PHP Pesanan::getItems()) -->
        <div id="cart-items-container" class="flex-1 overflow-y-auto p-4 space-y-2.5">
          <?php $items = $pesanan->getItems(); ?>
          <?php if (empty($items)): ?>
            <div class="h-64 flex flex-col items-center justify-center text-center p-4">
              <div class="w-12 h-12 rounded-2xl bg-stone-100 dark:bg-dark-card text-surface-muted dark:text-dark-muted flex items-center justify-center mb-2">
                <i data-lucide="shopping-cart" class="w-6 h-6"></i>
              </div>
              <p class="font-display font-bold text-sm text-sundara-950 dark:text-dark-text">Belum Ada Pesanan</p>
              <p class="text-xs text-surface-muted dark:text-dark-muted mt-0.5">Pilih menu dari katalog untuk memulai pesanan kasir.</p>
            </div>
          <?php else: ?>
            <?php foreach ($items as $key => $item): ?>
              <div class="p-3 rounded-xl border border-surface-border dark:border-dark-border bg-white dark:bg-dark-card shadow-2xs space-y-1.5">
                <div class="flex items-start justify-between gap-2">
                  <div>
                    <h4 class="font-bold text-xs text-sundara-950 dark:text-dark-text leading-tight"><?= htmlspecialchars($item['nama']) ?></h4>
                    <p class="text-[10px] text-surface-muted dark:text-dark-muted mt-0.5 font-medium leading-relaxed"><?= htmlspecialchars($item['deskripsi']) ?></p>
                    <p class="font-mono text-xs font-bold text-sundara-700 dark:text-amber-400 mt-1"><?= rupiah($item['harga_satuan']) ?></p>
                  </div>

                  <!-- PHP Cart Stepper Form -->
                  <div class="flex items-center bg-stone-100 dark:bg-dark-bg rounded-lg p-0.5 border border-surface-border dark:border-dark-border">
                    <button type="button" onclick="submitQtyUpdate('<?= $key ?>', -1)" class="w-6 h-6 rounded flex items-center justify-center text-sundara-950 dark:text-dark-text hover:bg-white dark:hover:bg-dark-card text-xs font-bold">-</button>
                    <span class="w-6 text-center font-mono text-xs font-bold dark:text-dark-text"><?= $item['qty'] ?></span>
                    <button type="button" onclick="submitQtyUpdate('<?= $key ?>', 1)" class="w-6 h-6 rounded flex items-center justify-center text-sundara-950 dark:text-dark-text hover:bg-white dark:hover:bg-dark-card text-xs font-bold">+</button>
                  </div>
                </div>

                <div class="flex justify-between items-center text-[10px] text-surface-muted dark:text-dark-muted pt-1 border-t border-stone-100 dark:border-dark-border">
                  <span>Subtotal:</span>
                  <span class="font-mono font-bold text-sundara-950 dark:text-dark-text"><?= rupiah($item['subtotal']) ?></span>
                </div>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>

        <!-- Calculations & Checkout CTA -->
        <div class="p-4 bg-surface dark:bg-dark-surface border-t border-surface-border dark:border-dark-border space-y-3 shrink-0 shadow-lg">
          <div class="space-y-1.5 text-xs">
            <div class="flex justify-between text-surface-muted dark:text-dark-muted font-medium">
              <span>Subtotal</span>
              <span id="cart-subtotal" class="font-mono text-sundara-950 dark:text-dark-text font-semibold"><?= rupiah($pesanan->hitungSubtotal()) ?></span>
            </div>
            <div class="flex justify-between text-surface-muted dark:text-dark-muted font-medium">
              <span>Pajak Resto (PB1 10%)</span>
              <span id="cart-tax" class="font-mono text-sundara-950 dark:text-dark-text font-semibold"><?= rupiah($pesanan->hitungPajak()) ?></span>
            </div>
            <div class="flex justify-between text-sm font-bold pt-1.5 border-t border-surface-border dark:border-dark-border text-sundara-950 dark:text-dark-text">
              <span>Total Pembayaran</span>
              <span id="cart-total" class="font-mono font-extrabold text-base text-sundara-600 dark:text-amber-400"><?= rupiah($pesanan->hitungTotal()) ?></span>
            </div>
          </div>

          <!-- Checkout Button -->
          <button 
            type="submit" 
            id="btn-checkout" 
            <?= empty($items) ? 'disabled' : '' ?>
            class="w-full py-3.5 px-4 rounded-xl bg-sundara-950 dark:bg-sundara-500 hover:bg-sundara-900 dark:hover:bg-sundara-600 active:scale-[0.99] text-white font-semibold text-sm flex items-center justify-between shadow-21st hover:shadow-21st-hover disabled:opacity-40 disabled:cursor-not-allowed transition duration-150"
          >
            <span class="flex items-center gap-2">
              <i data-lucide="check-circle" class="w-4 h-4 text-amber-400"></i>
              <span>Proses Checkout & Bayar</span>
            </span>
            <span id="btn-total-display" class="font-mono font-bold text-amber-300"><?= rupiah($pesanan->hitungTotal()) ?></span>
          </button>

          <div class="flex items-center justify-between text-[11px] text-surface-muted dark:text-dark-muted pt-0.5">
            <button type="button" onclick="submitClearCart()" class="hover:text-rose-600 dark:hover:text-rose-400 transition flex items-center gap-1 font-medium">
              <i data-lucide="trash-2" class="w-3 h-3"></i>
              <span>Kosongkan Keranjang</span>
            </button>
            <span class="font-mono">Sundara POS v1.0</span>
          </div>
        </div>
      </form>
    </aside>

  </div>

  <!-- ================= 3. 21ST INTERACTIVE CUSTOMIZATION MODAL ================= -->
  <div id="custom-modal" class="fixed inset-0 z-50 bg-black/60 backdrop-blur-xs hidden items-center justify-center p-4">
    <div class="bg-surface dark:bg-dark-surface w-full max-w-md rounded-2xl border border-surface-border dark:border-dark-border shadow-21st-hover overflow-hidden flex flex-col max-h-[92vh] animate-in fade-in zoom-in-95 duration-200">
      
      <!-- Modal Header -->
      <div class="p-4 border-b border-surface-border dark:border-dark-border flex items-center justify-between bg-stone-50/60 dark:bg-dark-card/60">
        <div class="flex items-center gap-2.5">
          <div class="w-8 h-8 rounded-lg bg-sundara-100 dark:bg-dark-border text-sundara-600 dark:text-amber-400 flex items-center justify-center">
            <i data-lucide="sliders" class="w-4 h-4"></i>
          </div>
          <div>
            <h3 id="modal-product-name" class="font-display font-bold text-base text-sundara-950 dark:text-dark-text">Kustomisasi Menu</h3>
            <p id="modal-product-category" class="text-[10px] text-surface-muted dark:text-dark-muted font-semibold uppercase tracking-wider">Minuman Kopi</p>
          </div>
        </div>
        <button onclick="closeCustomModal()" class="p-1 rounded-lg text-surface-muted hover:text-sundara-950 dark:hover:text-white">
          <i data-lucide="x" class="w-5 h-5"></i>
        </button>
      </div>

      <!-- Form Tambah ke Keranjang (POST ke PHP) -->
      <form id="add-to-cart-form" method="POST" action="index.php" class="contents">
        <input type="hidden" name="action" value="add">
        <input type="hidden" name="kode" id="modal-input-kode" value="">
        <input type="hidden" name="qty" value="1">

        <!-- Hidden input kustomisasi yang disubmit ke PHP -->
        <input type="hidden" name="ukuran" id="input-ukuran" value="M">
        <input type="hidden" name="suhu" id="input-suhu" value="Dingin">
        <input type="hidden" name="levelGula" id="input-levelGula" value="100">
        <input type="hidden" name="tambahanShot" id="input-tambahanShot" value="0">
        <input type="hidden" name="topping" id="input-topping" value="Tidak Ada">
        <input type="hidden" name="porsi" id="input-porsi" value="Regular">
        <input type="hidden" name="levelPedas" id="input-levelPedas" value="1">
        
        <!-- Modal Body (Dynamic Options for MinumanKopi vs MakananResto) -->
        <div class="p-5 overflow-y-auto space-y-4 text-xs" id="modal-custom-body">
          <!-- Rendered via JS -->
        </div>

        <!-- Modal Sticky Footer -->
        <div class="p-4 bg-stone-50 dark:bg-dark-card border-t border-surface-border dark:border-dark-border flex items-center justify-between gap-3">
          <div>
            <span class="text-[10px] uppercase tracking-wider text-surface-muted dark:text-dark-muted font-bold block">Harga Akhir</span>
            <span id="modal-live-price" class="font-mono font-bold text-base text-sundara-950 dark:text-amber-300">Rp 0</span>
          </div>
          <button 
            type="submit"
            class="flex-1 max-w-[200px] py-2.5 px-4 rounded-xl bg-sundara-600 hover:bg-sundara-700 active:scale-95 text-white font-semibold text-xs flex items-center justify-center gap-2 shadow-xs transition"
          >
            <i data-lucide="plus" class="w-3.5 h-3.5 stroke-[2.5]"></i>
            <span>Tambahkan ke POS</span>
          </button>
        </div>
      </form>

    </div>
  </div>

  <!-- ================= 4. PERFORATED THERMAL RECEIPT MODAL (FR-08) ================= -->
  <div id="receipt-modal" class="fixed inset-0 z-50 bg-black/70 backdrop-blur-xs <?= $showReceiptOnLoad ? 'flex' : 'hidden' ?> items-center justify-center p-4">
    <div class="bg-surface dark:bg-dark-surface w-full max-w-sm rounded-2xl shadow-ticket overflow-hidden flex flex-col max-h-[92vh] border border-surface-border dark:border-dark-border animate-in fade-in zoom-in-95 duration-200">
      
      <!-- Success Top Banner -->
      <div class="bg-gradient-to-r from-sundara-900 to-sundara-950 p-4 text-center text-white relative">
        <div class="w-10 h-10 bg-emerald-500/20 text-emerald-300 rounded-full flex items-center justify-center mx-auto mb-1.5 border border-emerald-400/30">
          <i data-lucide="check" class="w-5 h-5 stroke-[3]"></i>
        </div>
        <h3 class="font-display font-bold text-lg">Transaksi Sukses!</h3>
        <p class="text-[11px] text-stone-300">Struk digital siap dicetak (Thermal Ready)</p>
        <button onclick="closeReceiptModal()" class="absolute top-3 right-3 text-stone-400 hover:text-white">
          <i data-lucide="x" class="w-4 h-4"></i>
        </button>
      </div>

      <!-- Thermal Printable Receipt Area -->
      <div class="flex-1 overflow-y-auto p-5 text-stone-900 font-mono text-[11px] bg-white" id="printable-receipt-area">
        
        <!-- Header -->
        <div class="text-center pb-3 border-b border-dashed border-stone-300">
          <h2 class="font-extrabold text-sm tracking-wider uppercase">SUNDARA COFFEE & RESTO</h2>
          <p class="text-[10px] text-stone-500 mt-0.5">Jl. Bhayangkara No. 88, Sukabumi</p>
          <p class="text-[10px] text-stone-500">Telp: 0812-8762-8662</p>
          <p class="text-[10px] italic text-sundara-600 font-bold mt-1">"Good Coffee, Great Resto"</p>
        </div>

        <?php if ($lastReceipt): ?>
          <!-- Meta info -->
          <div class="py-2.5 border-b border-dashed border-stone-300 space-y-0.5">
            <div class="flex justify-between">
              <span class="text-stone-500">No. Nota</span>
              <span class="font-bold"><?= htmlspecialchars($lastReceipt['invoice_id']) ?></span>
            </div>
            <div class="flex justify-between">
              <span class="text-stone-500">Waktu</span>
              <span><?= htmlspecialchars($lastReceipt['waktu']) ?></span>
            </div>
            <div class="flex justify-between">
              <span class="text-stone-500">Kasir</span>
              <span>Kasir 01</span>
            </div>
            <div class="flex justify-between">
              <span class="text-stone-500">Pelanggan</span>
              <span class="font-bold"><?= htmlspecialchars($lastReceipt['customer_name']) ?></span>
            </div>
            <div class="flex justify-between">
              <span class="text-stone-500">Nomor Meja</span>
              <span class="font-bold text-sundara-600">Meja #<?= htmlspecialchars($lastReceipt['table_number']) ?></span>
            </div>
          </div>

          <!-- Items Table -->
          <div class="py-2.5 border-b border-dashed border-stone-300 space-y-1.5">
            <?php foreach ($lastReceipt['items'] as $rcptItem): ?>
              <div>
                <div class="flex justify-between font-bold">
                  <span><?= $rcptItem['qty'] ?>x <?= htmlspecialchars($rcptItem['nama']) ?></span>
                  <span><?= rupiah($rcptItem['subtotal']) ?></span>
                </div>
                <?php if (!empty($rcptItem['deskripsi'])): ?>
                  <div class="text-[9px] text-stone-500 pl-2">
                    * <?= htmlspecialchars($rcptItem['deskripsi']) ?> (@<?= rupiah($rcptItem['harga_satuan']) ?>)
                  </div>
                <?php endif; ?>
              </div>
            <?php endforeach; ?>
          </div>

          <!-- Calculation -->
          <div class="py-2.5 border-b border-dashed border-stone-300 space-y-0.5">
            <div class="flex justify-between">
              <span class="text-stone-500">Subtotal</span>
              <span><?= rupiah($lastReceipt['subtotal']) ?></span>
            </div>
            <div class="flex justify-between">
              <span class="text-stone-500">Pajak Resto (10%)</span>
              <span><?= rupiah($lastReceipt['pajak']) ?></span>
            </div>
            <div class="flex justify-between font-bold text-xs pt-1 border-t border-stone-200">
              <span>TOTAL PEMBAYARAN</span>
              <span class="font-extrabold text-sundara-700"><?= rupiah($lastReceipt['total']) ?></span>
            </div>
          </div>
        <?php else: ?>
          <p class="text-center py-4 text-stone-400">Belum ada transaksi tercetak.</p>
        <?php endif; ?>

        <!-- Payment status -->
        <div class="py-2 border-b border-dashed border-stone-300 flex justify-between items-center text-[10px]">
          <span>Metode: QRIS / Tunai</span>
          <span class="px-2 py-0.5 bg-emerald-100 text-emerald-800 font-bold rounded">LUNAS</span>
        </div>

        <!-- Footer -->
        <div class="text-center pt-3 text-[10px] text-stone-500 space-y-0.5">
          <p>Terima kasih atas kunjungan Anda!</p>
          <p>Kritik & Saran: 0812-8762-8662</p>
          <p class="font-bold text-sundara-950 pt-1">Follow IG: @sundara.coffee</p>
        </div>

      </div>

      <!-- Action buttons -->
      <div class="p-3 bg-stone-50 dark:bg-dark-card border-t border-surface-border dark:border-dark-border flex items-center gap-2">
        <button onclick="window.print()" class="flex-1 py-2 px-3 rounded-xl bg-white dark:bg-dark-surface border border-surface-border dark:border-dark-border text-sundara-950 dark:text-dark-text font-semibold text-xs hover:bg-stone-100 dark:hover:bg-dark-card flex items-center justify-center gap-2 shadow-2xs">
          <i data-lucide="printer" class="w-3.5 h-3.5"></i>
          <span>Cetak Struk</span>
        </button>
        <button onclick="closeReceiptModal()" class="flex-1 py-2 px-3 rounded-xl bg-sundara-950 dark:bg-sundara-500 text-white font-semibold text-xs hover:bg-sundara-900 dark:hover:bg-sundara-600 flex items-center justify-center gap-2 shadow-2xs">
          <i data-lucide="plus-circle" class="w-3.5 h-3.5 text-amber-400"></i>
          <span>Transaksi Baru</span>
        </button>
      </div>

    </div>
  </div>

  <!-- Form Tersembunyi untuk Update QTY & Clear Cart via POST -->
  <form id="hidden-action-form" method="POST" action="index.php" class="hidden">
    <input type="hidden" name="action" id="hidden-action-name" value="">
    <input type="hidden" name="key" id="hidden-action-key" value="">
    <input type="hidden" name="delta" id="hidden-action-delta" value="">
  </form>

  <!-- ================= JAVASCRIPT LOGIC ================= -->
  <script>
    let activeModalBasePrice = 0;
    let activeModalType = 'MenuItem';

    // Format Rupiah di JS
    function formatIDR(num) {
      return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0
      }).format(num);
    }

    // Toggle Mode Gelap / Mode Terang
    function toggleDarkMode() {
      const isDark = document.documentElement.classList.toggle('dark');
      localStorage.setItem('sundara_theme', isDark ? 'dark' : 'light');
      updateThemeLabel();
    }

    function updateThemeLabel() {
      const isDark = document.documentElement.classList.contains('dark');
      const label = document.getElementById('theme-label-text');
      if (label) {
        label.innerText = isDark ? 'Gelap' : 'Terang';
      }
      lucide.createIcons();
    }

    // Filter Menu di sisi Klien (Kategori & Search)
    function filterMenuClient(query = '') {
      const q = query.toLowerCase().trim();
      const activeCatBtn = document.querySelector('.category-pill.active');
      const activeCat = activeCatBtn ? activeCatBtn.getAttribute('data-cat') : 'all';

      const cards = document.querySelectorAll('.product-card');
      const clearBtn = document.getElementById('clear-search-btn');

      if (q.length > 0) clearBtn.classList.remove('hidden');
      else clearBtn.classList.add('hidden');

      cards.forEach(card => {
        const nama = card.getAttribute('data-nama');
        const deskripsi = card.getAttribute('data-deskripsi');
        const kategori = card.getAttribute('data-kategori');

        const matchCat = (activeCat === 'all') || (kategori === activeCat);
        const matchSearch = nama.includes(q) || deskripsi.includes(q);

        if (matchCat && matchSearch) {
          card.classList.remove('hidden');
        } else {
          card.classList.add('hidden');
        }
      });
    }

    function clearSearchClient() {
      document.getElementById('search-input').value = '';
      filterMenuClient('');
    }

    function setCategoryFilter(cat) {
      const buttons = document.querySelectorAll('.category-pill');
      buttons.forEach(btn => {
        if (btn.getAttribute('data-cat') === cat) {
          btn.className = "category-pill active flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-semibold transition-all bg-sundara-950 dark:bg-sundara-500 text-white shadow-xs";
        } else {
          btn.className = "category-pill flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-medium transition-all bg-surface dark:bg-dark-surface border border-surface-border dark:border-dark-border text-surface-muted dark:text-dark-muted hover:text-sundara-950 dark:hover:text-white hover:bg-stone-100 dark:hover:bg-dark-card";
        }
      });
      filterMenuClient(document.getElementById('search-input').value);
    }

    // Buka Modal Kustomisasi
    function openCustomModal(kode, nama, className, basePrice) {
      activeModalBasePrice = basePrice;
      activeModalType = className;

      const typeDisplay = className === 'MinumanKopi' ? 'Minuman Kopi' : (className === 'MakananResto' ? 'Makanan Resto' : className.replace(/([A-Z])/g, ' $1').trim());

      document.getElementById('modal-input-kode').value = kode;
      document.getElementById('modal-product-name').innerText = nama;
      document.getElementById('modal-product-category').innerText = typeDisplay;

      // Reset hidden form input
      document.getElementById('input-ukuran').value = 'M';
      document.getElementById('input-suhu').value = 'Dingin';
      document.getElementById('input-levelGula').value = '100';
      document.getElementById('input-tambahanShot').value = '0';
      document.getElementById('input-topping').value = 'Tidak Ada';
      document.getElementById('input-porsi').value = 'Regular';
      document.getElementById('input-levelPedas').value = '1';

      const body = document.getElementById('modal-custom-body');
      body.innerHTML = '';

      if (className === 'MinumanKopi') {
        body.innerHTML = `
          <div>
            <label class="block font-bold text-sundara-900 dark:text-dark-text mb-1.5">Ukuran Cup</label>
            <div class="grid grid-cols-3 gap-2">
              <button type="button" onclick="setModalField('ukuran', 'S')" id="m-size-S" class="m-btn py-1.5 px-2 rounded-xl border border-surface-border dark:border-dark-border bg-white dark:bg-dark-bg text-center font-medium hover:bg-stone-50 dark:hover:bg-dark-card text-sundara-950 dark:text-dark-text">
                <span class="block font-bold">Small (S)</span>
                <span class="text-[10px] text-surface-muted dark:text-dark-muted">+Rp 0</span>
              </button>
              <button type="button" onclick="setModalField('ukuran', 'M')" id="m-size-M" class="m-btn active py-1.5 px-2 rounded-xl border border-sundara-600 bg-sundara-600 text-white text-center font-medium shadow-xs">
                <span class="block font-bold">Medium (M)</span>
                <span class="text-[10px] text-amber-200">+Rp 2.000</span>
              </button>
              <button type="button" onclick="setModalField('ukuran', 'L')" id="m-size-L" class="m-btn py-1.5 px-2 rounded-xl border border-surface-border dark:border-dark-border bg-white dark:bg-dark-bg text-center font-medium hover:bg-stone-50 dark:hover:bg-dark-card text-sundara-950 dark:text-dark-text">
                <span class="block font-bold">Large (L)</span>
                <span class="text-[10px] text-surface-muted dark:text-dark-muted">+Rp 5.000</span>
              </button>
            </div>
          </div>

          <div>
            <label class="block font-bold text-sundara-900 dark:text-dark-text mb-1.5">Suhu Penyajian</label>
            <div class="grid grid-cols-2 gap-2">
              <button type="button" onclick="setModalField('suhu', 'Dingin')" id="m-suhu-Dingin" class="m-btn active py-1.5 px-3 rounded-xl border border-sundara-600 bg-sundara-600 text-white font-medium flex items-center justify-center gap-1.5 shadow-xs">
                <i data-lucide="snowflake" class="w-3.5 h-3.5"></i>
                <span>Dingin (Iced)</span>
              </button>
              <button type="button" onclick="setModalField('suhu', 'Panas')" id="m-suhu-Panas" class="m-btn py-1.5 px-3 rounded-xl border border-surface-border dark:border-dark-border bg-white dark:bg-dark-bg text-surface-muted dark:text-dark-muted font-medium hover:bg-stone-50 dark:hover:bg-dark-card flex items-center justify-center gap-1.5">
                <i data-lucide="flame" class="w-3.5 h-3.5 text-rose-500"></i>
                <span>Panas (Hot)</span>
              </button>
            </div>
          </div>

          <div>
            <label class="block font-bold text-sundara-900 dark:text-dark-text mb-1.5">Level Gula</label>
            <div class="grid grid-cols-3 gap-2">
              <button type="button" onclick="setModalField('levelGula', 0)" id="m-gula-0" class="m-btn py-1.5 px-2 rounded-xl border border-surface-border dark:border-dark-border bg-white dark:bg-dark-bg text-sundara-950 dark:text-dark-text font-medium hover:bg-stone-50 dark:hover:bg-dark-card">0% (None)</button>
              <button type="button" onclick="setModalField('levelGula', 50)" id="m-gula-50" class="m-btn py-1.5 px-2 rounded-xl border border-surface-border dark:border-dark-border bg-white dark:bg-dark-bg text-sundara-950 dark:text-dark-text font-medium hover:bg-stone-50 dark:hover:bg-dark-card">50% (Less)</button>
              <button type="button" onclick="setModalField('levelGula', 100)" id="m-gula-100" class="m-btn active py-1.5 px-2 rounded-xl border border-sundara-600 bg-sundara-600 text-white font-medium shadow-xs">100% (Normal)</button>
            </div>
          </div>

          <div class="grid grid-cols-2 gap-3 pt-1">
            <div>
              <label class="block font-bold text-sundara-900 dark:text-dark-text mb-1">Extra Shot (+4k)</label>
              <div class="flex items-center bg-stone-100 dark:bg-dark-bg rounded-xl p-1 border border-surface-border dark:border-dark-border">
                <button type="button" onclick="adjustModalShot(-1)" class="w-7 h-7 rounded-lg bg-white dark:bg-dark-surface text-sundara-950 dark:text-dark-text font-bold hover:bg-stone-200 dark:hover:bg-dark-border">-</button>
                <span id="m-shot-display" class="flex-1 text-center font-mono font-bold text-xs dark:text-dark-text">0 Shot</span>
                <button type="button" onclick="adjustModalShot(1)" class="w-7 h-7 rounded-lg bg-white dark:bg-dark-surface text-sundara-950 dark:text-dark-text font-bold hover:bg-stone-200 dark:hover:bg-dark-border">+</button>
              </div>
            </div>

            <div>
              <label class="block font-bold text-sundara-900 dark:text-dark-text mb-1">Topping (+3k)</label>
              <select onchange="setModalField('topping', this.value)" class="w-full bg-white dark:bg-dark-bg border border-surface-border dark:border-dark-border rounded-xl px-2.5 py-1.5 text-xs text-sundara-950 dark:text-dark-text focus:outline-none focus:ring-1 focus:ring-sundara-500">
                <option value="Tidak Ada">Tidak Ada (+0)</option>
                <option value="Boba">Boba (+3k)</option>
                <option value="Coffee Jelly">Coffee Jelly (+3k)</option>
                <option value="Whipped Cream">Whipped Cream (+3k)</option>
                <option value="Cincau">Cincau (+3k)</option>
              </select>
            </div>
          </div>
        `;
      } else if (className === 'MakananResto') {
        body.innerHTML = `
          <div>
            <label class="block font-bold text-sundara-900 dark:text-dark-text mb-1.5">Porsi Makanan</label>
            <div class="grid grid-cols-2 gap-2">
              <button type="button" onclick="setModalField('porsi', 'Regular')" id="m-porsi-Regular" class="m-btn active py-2 px-3 rounded-xl border border-sundara-600 bg-sundara-600 text-white font-medium shadow-xs">
                <span class="block font-bold">Porsi Regular</span>
                <span class="text-[10px] text-amber-200">+Rp 0</span>
              </button>
              <button type="button" onclick="setModalField('porsi', 'Jumbo')" id="m-porsi-Jumbo" class="m-btn py-2 px-3 rounded-xl border border-surface-border dark:border-dark-border bg-white dark:bg-dark-bg text-surface-muted dark:text-dark-muted font-medium hover:bg-stone-50 dark:hover:bg-dark-card">
                <span class="block font-bold">Porsi Jumbo</span>
                <span class="text-[10px] text-sundara-600 dark:text-amber-400 font-bold">+Rp 6.000</span>
              </button>
            </div>
          </div>

          <div>
            <label class="block font-bold text-sundara-900 dark:text-dark-text mb-1.5">Tingkat Kepedasan</label>
            <div class="grid grid-cols-6 gap-1">
              ${[0, 1, 2, 3, 4, 5].map(lvl => `
                <button type="button" onclick="setModalField('levelPedas', ${lvl})" id="m-pedas-${lvl}" class="m-btn ${lvl === 1 ? 'active bg-sundara-600 text-white border-sundara-600' : 'bg-white dark:bg-dark-bg text-sundara-950 dark:text-dark-text border-surface-border dark:border-dark-border'} py-2 rounded-xl border text-center font-bold text-xs hover:bg-stone-50 dark:hover:bg-dark-card">
                  ${lvl === 0 ? 'Lv. 0' : 'Lv. ' + lvl}
                </button>
              `).join('')}
            </div>
          </div>

          <div>
            <label class="block font-bold text-sundara-900 dark:text-dark-text mb-1">Catatan Koki</label>
            <textarea 
              name="catatanKoki"
              rows="2" 
              placeholder="Contoh: Sambal dipisah, tanpa seledri..." 
              class="w-full bg-white dark:bg-dark-bg border border-surface-border dark:border-dark-border rounded-xl p-2.5 text-xs text-sundara-950 dark:text-dark-text focus:outline-none focus:ring-1 focus:ring-sundara-500"
            ></textarea>
          </div>
        `;
      } else {
        body.innerHTML = `
          <div class="p-4 rounded-xl bg-stone-100 dark:bg-dark-card text-center">
            <i data-lucide="sparkles" class="w-8 h-8 text-amber-500 mx-auto mb-2"></i>
            <p class="font-bold text-sm text-sundara-950 dark:text-dark-text">${nama}</p>
            <p class="text-xs text-surface-muted dark:text-dark-muted mt-1">Item disajikan sesuai takaran otentik Sundara Coffee.</p>
          </div>
        `;
      }

      updateModalLiveCalculatedPrice();
      lucide.createIcons();

      const modal = document.getElementById('custom-modal');
      modal.classList.remove('hidden');
      modal.classList.add('flex');
    }

    function closeCustomModal() {
      const modal = document.getElementById('custom-modal');
      modal.classList.add('hidden');
      modal.classList.remove('flex');
    }

    function setModalField(field, value) {
      document.getElementById(`input-${field}`).value = value;

      if (field === 'ukuran') {
        ['S', 'M', 'L'].forEach(size => {
          const btn = document.getElementById(`m-size-${size}`);
          if (size === value) {
            btn.className = "m-btn active py-1.5 px-2 rounded-xl border border-sundara-600 bg-sundara-600 text-white text-center font-medium shadow-xs";
          } else {
            btn.className = "m-btn py-1.5 px-2 rounded-xl border border-surface-border dark:border-dark-border bg-white dark:bg-dark-bg text-sundara-950 dark:text-dark-text text-center font-medium hover:bg-stone-50 dark:hover:bg-dark-card";
          }
        });
      } else if (field === 'suhu') {
        ['Dingin', 'Panas'].forEach(suhu => {
          const btn = document.getElementById(`m-suhu-${suhu}`);
          if (suhu === value) {
            btn.className = "m-btn active py-1.5 px-3 rounded-xl border border-sundara-600 bg-sundara-600 text-white font-medium flex items-center justify-center gap-1.5 shadow-xs";
          } else {
            btn.className = "m-btn py-1.5 px-3 rounded-xl border border-surface-border dark:border-dark-border bg-white dark:bg-dark-bg text-surface-muted dark:text-dark-muted font-medium hover:bg-stone-50 dark:hover:bg-dark-card flex items-center justify-center gap-1.5";
          }
        });
      } else if (field === 'levelGula') {
        [0, 50, 100].forEach(gula => {
          const btn = document.getElementById(`m-gula-${gula}`);
          if (gula == value) {
            btn.className = "m-btn active py-1.5 px-2 rounded-xl border border-sundara-600 bg-sundara-600 text-white font-medium shadow-xs";
          } else {
            btn.className = "m-btn py-1.5 px-2 rounded-xl border border-surface-border dark:border-dark-border bg-white dark:bg-dark-bg text-sundara-950 dark:text-dark-text font-medium hover:bg-stone-50 dark:hover:bg-dark-card";
          }
        });
      } else if (field === 'porsi') {
        ['Regular', 'Jumbo'].forEach(porsi => {
          const btn = document.getElementById(`m-porsi-${porsi}`);
          if (porsi === value) {
            btn.className = "m-btn active py-2 px-3 rounded-xl border border-sundara-600 bg-sundara-600 text-white font-medium shadow-xs";
          } else {
            btn.className = "m-btn py-2 px-3 rounded-xl border border-surface-border dark:border-dark-border bg-white dark:bg-dark-bg text-surface-muted dark:text-dark-muted font-medium hover:bg-stone-50 dark:hover:bg-dark-card";
          }
        });
      } else if (field === 'levelPedas') {
        [0, 1, 2, 3, 4, 5].forEach(lvl => {
          const btn = document.getElementById(`m-pedas-${lvl}`);
          if (lvl == value) {
            btn.className = "m-btn active bg-sundara-600 text-white border-sundara-600 py-2 rounded-xl border text-center font-bold text-xs";
          } else {
            btn.className = "m-btn bg-white dark:bg-dark-bg text-sundara-950 dark:text-dark-text border-surface-border dark:border-dark-border py-2 rounded-xl border text-center font-bold text-xs hover:bg-stone-50 dark:hover:bg-dark-card";
          }
        });
      }

      updateModalLiveCalculatedPrice();
    }

    function adjustModalShot(delta) {
      let cur = parseInt(document.getElementById('input-tambahanShot').value, 10) || 0;
      cur = Math.max(0, Math.min(3, cur + delta));
      document.getElementById('input-tambahanShot').value = cur;
      document.getElementById('m-shot-display').innerText = `${cur} Shot`;
      updateModalLiveCalculatedPrice();
    }

    function updateModalLiveCalculatedPrice() {
      let finalPrice = activeModalBasePrice;
      if (activeModalType === 'MinumanKopi') {
        const ukuran = document.getElementById('input-ukuran').value;
        const shot = parseInt(document.getElementById('input-tambahanShot').value, 10) || 0;
        const topping = document.getElementById('input-topping').value;

        if (ukuran === 'L') finalPrice += 5000;
        else if (ukuran === 'M') finalPrice += 2000;

        finalPrice += (shot * 4000);
        if (topping !== 'Tidak Ada') finalPrice += 3000;
      } else if (activeModalType === 'MakananResto') {
        const porsi = document.getElementById('input-porsi').value;
        if (porsi === 'Jumbo') finalPrice += 6000;
      }

      document.getElementById('modal-live-price').innerText = formatIDR(finalPrice);
    }

    // Submit Action via Form Tersembunyi
    function submitQtyUpdate(key, delta) {
      document.getElementById('hidden-action-name').value = 'update_qty';
      document.getElementById('hidden-action-key').value = key;
      document.getElementById('hidden-action-delta').value = delta;
      document.getElementById('hidden-action-form').submit();
    }

    function submitClearCart() {
      if (confirm('Kosongkan semua item dalam keranjang kasir?')) {
        document.getElementById('hidden-action-name').value = 'clear_cart';
        document.getElementById('hidden-action-form').submit();
      }
    }

    function closeReceiptModal() {
      const modal = document.getElementById('receipt-modal');
      modal.classList.add('hidden');
      modal.classList.remove('flex');
    }

    function toggleCartDrawer() {
      document.getElementById('cart-sidebar').classList.toggle('translate-x-full');
    }

    function updateLiveClock() {
      const now = new Date();
      document.getElementById('live-time').innerText = now.toLocaleTimeString('id-ID', {
        hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false
      }) + ' WIB';
      document.getElementById('live-date').innerText = now.toLocaleDateString('id-ID', {
        weekday: 'long', day: 'numeric', month: 'short', year: 'numeric'
      });
    }

    document.addEventListener('DOMContentLoaded', () => {
      updateLiveClock();
      setInterval(updateLiveClock, 1000);
      updateThemeLabel();
      lucide.createIcons();
    });
  </script>
</body>
</html>
