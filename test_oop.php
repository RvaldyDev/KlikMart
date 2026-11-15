<?php
require_once __DIR__ . '/classes/MenuItem.php';
require_once __DIR__ . '/classes/MinumanKopi.php';
require_once __DIR__ . '/classes/MakananResto.php';
require_once __DIR__ . '/classes/Pesanan.php';
require_once __DIR__ . '/data/menu.php';

echo "=== TEST OOP SUNDARA COFFEE ===\n\n";

// 1. Test MinumanKopi (Inheritance & Overriding)
$kopi = new MinumanKopi('KOP-01', 'Sundara Signature Latte', 26000, 30, 'L', 'Dingin', 50, 1, 'Boba');
echo "1. Object MinumanKopi:\n";
echo "   tampilInfo()     : " . $kopi->tampilInfo() . "\n";
echo "   hitungHargaAkhir(): Rp " . number_format($kopi->hitungHargaAkhir(), 0, ',', '.') . "\n";
echo "   Deskripsi        : " . $kopi->getDeskripsiPesanan() . "\n\n";

// 2. Test MakananResto (Inheritance & Overriding)
$makanan = new MakananResto('MKN-01', 'Nasi Goreng Kampung', 32000, 20, 'Jumbo', 3, 15, true, 'Tanpa Seledri');
echo "2. Object MakananResto:\n";
echo "   tampilInfo()     : " . $makanan->tampilInfo() . "\n";
echo "   hitungHargaAkhir(): Rp " . number_format($makanan->hitungHargaAkhir(), 0, ',', '.') . "\n";
echo "   Estimasi Saji    : " . $makanan->getEstimasiSaji() . "\n\n";

// 3. Test Pesanan (Composition/Aggregation & Struk)
$pesanan = new Pesanan('Pelanggan 01', '04');
$pesanan->tambahItem($kopi, 2);
$pesanan->tambahItem($makanan, 1);

echo "3. Transaksi Pesanan:\n";
echo "   Subtotal: Rp " . number_format($pesanan->hitungSubtotal(), 0, ',', '.') . "\n";
echo "   Pajak   : Rp " . number_format($pesanan->hitungPajak(), 0, ',', '.') . "\n";
echo "   Total   : Rp " . number_format($pesanan->hitungTotal(), 0, ',', '.') . "\n\n";

echo "4. Output Struk Digital:\n";
echo $pesanan->cetakStruk();
