<?php
require_once __DIR__ . '/MenuItem.php';
require_once __DIR__ . '/MinumanKopi.php';
require_once __DIR__ . '/MakananResto.php';

/**
 * Kelas Pengelola Transaksi: Pesanan
 * Menerapkan Aggregation / Composition dengan MenuItem
 */
class Pesanan {
    private array $items = [];
    private string $namaPelanggan;
    private string $nomorMeja;
    private string $tanggal;
    private float $pajakPersen;

    public function __construct(string $namaPelanggan = 'Tamu', string $nomorMeja = '01', float $pajakPersen = 0.10) {
        $this->namaPelanggan = htmlspecialchars(trim($namaPelanggan), ENT_QUOTES, 'UTF-8');
        $this->nomorMeja = htmlspecialchars(trim($nomorMeja), ENT_QUOTES, 'UTF-8');
        $this->tanggal = date('d-m-Y H:i:s');
        $this->pajakPersen = $pajakPersen;
    }

    // Method 1: Menambahkan item ke pesanan
    public function tambahItem(MenuItem $item, int $qty = 1): void {
        if ($qty <= 0) return;

        // Ambil harga satuan item (apakah minuman, makanan, atau item dasar)
        $hargaSatuan = $item->getHarga();
        $deskripsi = "";

        if ($item instanceof MinumanKopi) {
            $hargaSatuan = $item->hitungHargaAkhir();
            $deskripsi = $item->getDeskripsiPesanan();
        } elseif ($item instanceof MakananResto) {
            $hargaSatuan = $item->hitungHargaAkhir();
            $deskripsi = "Porsi " . $item->getPorsi() . ($item->getLevelPedas() > 0 ? " (Pedas Lv." . $item->getLevelPedas() . ")" : "");
            if (!empty($item->getCatatanKoki())) {
                $deskripsi .= " - Catatan: " . $item->getCatatanKoki();
            }
        }

        $kodeKey = $item->getKode() . '_' . md5($deskripsi);

        if (isset($this->items[$kodeKey])) {
            $this->items[$kodeKey]['qty'] += $qty;
            $this->items[$kodeKey]['subtotal'] = $this->items[$kodeKey]['qty'] * $hargaSatuan;
        } else {
            $this->items[$kodeKey] = [
                'objek' => $item,
                'kode' => $item->getKode(),
                'nama' => $item->getNama(),
                'kategori' => $item->getKategori(),
                'harga_satuan' => $hargaSatuan,
                'qty' => $qty,
                'deskripsi' => $deskripsi,
                'subtotal' => $qty * $hargaSatuan
            ];
        }
    }

    // Method 2: Menghapus item dari pesanan
    public function hapusItem(string $kodeKey): void {
        if (isset($this->items[$kodeKey])) {
            unset($this->items[$kodeKey]);
        }
    }

    // Method untuk mengubah kuantitas (+1 / -1)
    public function ubahQty(string $kodeKey, int $delta): void {
        if (isset($this->items[$kodeKey])) {
            $this->items[$kodeKey]['qty'] += $delta;
            if ($this->items[$kodeKey]['qty'] <= 0) {
                unset($this->items[$kodeKey]);
            } else {
                $this->items[$kodeKey]['subtotal'] = $this->items[$kodeKey]['qty'] * $this->items[$kodeKey]['harga_satuan'];
            }
        }
    }

    // Method untuk mengosongkan keranjang
    public function kosongkan(): void {
        $this->items = [];
    }

    // Setter untuk data pelanggan dan meja
    public function setNamaPelanggan(string $nama): void {
        $this->namaPelanggan = htmlspecialchars(trim($nama), ENT_QUOTES, 'UTF-8');
    }

    public function setNomorMeja(string $meja): void {
        $this->nomorMeja = htmlspecialchars(trim($meja), ENT_QUOTES, 'UTF-8');
    }

    // Method 3: Menghitung total harga sebelum pajak (Subtotal)
    public function hitungSubtotal(): float {
        $subtotal = 0;
        foreach ($this->items as $item) {
            $subtotal += $item['subtotal'];
        }
        return $subtotal;
    }

    // Menghitung besaran pajak (PB1 10%)
    public function hitungPajak(): float {
        return round($this->hitungSubtotal() * $this->pajakPersen);
    }

    // Method 4: Menghitung total akhir pembayaran
    public function hitungTotal(): float {
        return $this->hitungSubtotal() + $this->hitungPajak();
    }

    // Method 5: Menghasilkan rincian struk digital (FR-08)
    public function cetakStruk(): string {
        $noNota = 'SND-' . date('Ymd') . '-' . str_pad((string)rand(100, 999), 3, '0', STR_PAD_LEFT);
        
        $output = "========================================\n";
        $output .= "            SUNDARA COFFEE              \n";
        $output .= "       Good Coffee, Great Resto         \n";
        $output .= "   Jl. Bhayangkara No. 88, Sukabumi     \n";
        $output .= "         Telp: 0812-8762-8662           \n";
        $output .= "========================================\n";
        $output .= "No. Nota   : " . $noNota . "\n";
        $output .= "Waktu      : " . $this->tanggal . "\n";
        $output .= "Pelanggan  : " . $this->namaPelanggan . "\n";
        $output .= "Nomor Meja : Meja #" . $this->nomorMeja . "\n";
        $output .= "----------------------------------------\n";
        
        foreach ($this->items as $item) {
            $output .= sprintf("%-24s %2dx %9s\n", substr($item['nama'], 0, 24), $item['qty'], number_format($item['subtotal'], 0, ',', '.'));
            if (!empty($item['deskripsi'])) {
                $output .= "  * " . $item['deskripsi'] . "\n";
            }
        }
        
        $output .= "----------------------------------------\n";
        $output .= sprintf("Subtotal               : Rp %12s\n", number_format($this->hitungSubtotal(), 0, ',', '.'));
        $output .= sprintf("Pajak Resto (10%%)      : Rp %12s\n", number_format($this->hitungPajak(), 0, ',', '.'));
        $output .= sprintf("TOTAL PEMBAYARAN       : Rp %12s\n", number_format($this->hitungTotal(), 0, ',', '.'));
        $output .= "========================================\n";
        $output .= "     Terima Kasih Atas Kunjungan Anda!  \n";
        $output .= "       Kritik & Saran: 0812-8762-8662   \n";
        $output .= "       Follow IG: @sundara.coffee       \n";
        $output .= "========================================\n";
        
        return $output;
    }

    // Getter
    public function getItems(): array { return $this->items; }
    public function getNamaPelanggan(): string { return $this->namaPelanggan; }
    public function getNomorMeja(): string { return $this->nomorMeja; }
    public function getTanggal(): string { return $this->tanggal; }
}
