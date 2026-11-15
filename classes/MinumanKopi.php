<?php
require_once __DIR__ . '/MenuItem.php';

/**
 * Kelas Anak: MinumanKopi extends MenuItem
 * Menerapkan konsep Inheritance, Method Overriding, dan Enkapsulasi
 */
class MinumanKopi extends MenuItem {
    // 5 Atribut Tambahan Khusus Minuman Kopi
    private string $ukuran;        // S (Regular), M, L (Large)
    private string $suhu;          // Panas (Hot), Dingin (Iced)
    private int $levelGula;        // 0 (No Sugar), 50 (Less Sugar), 100 (Normal Sugar)
    private int $tambahanShot;     // 0, 1, 2 (+Rp 4.000/shot)
    private string $topping;       // Tidak Ada, Boba, Coffee Jelly, Whipped Cream

    public function __construct(
        string $kode,
        string $nama,
        float $harga,
        int $stok,
        string $ukuran = 'M',
        string $suhu = 'Dingin',
        int $levelGula = 100,
        int $tambahanShot = 0,
        string $topping = 'Tidak Ada'
    ) {
        // Memanggil constructor kelas induk MenuItem
        parent::__construct($kode, $nama, $harga, $stok, 'Kopi');

        $this->ukuran = $ukuran;
        $this->suhu = $suhu;
        $this->setLevelGula($levelGula);
        $this->tambahanShot = max(0, $tambahanShot);
        $this->topping = $topping;
    }

    // Method 1: Menghitung harga akhir berdasarkan kustomisasi ukuran, shot, dan topping
    public function hitungHargaAkhir(): float {
        $hargaTotal = $this->getHarga();

        // Biaya tambahan ukuran
        if ($this->ukuran === 'L') {
            $hargaTotal += 5000;
        } elseif ($this->ukuran === 'M') {
            $hargaTotal += 2000;
        }

        // Biaya tambahan espresso shot (+Rp 4.000/shot)
        $hargaTotal += ($this->tambahanShot * 4000);

        // Biaya tambahan topping
        if ($this->topping !== 'Tidak Ada' && !empty($this->topping)) {
            $hargaTotal += 3000;
        }

        return $hargaTotal;
    }

    // Method 2: Mendapatkan rincian deskripsi kustomisasi pesanan
    public function getDeskripsiPesanan(): string {
        $parts = [];
        $parts[] = "Size " . $this->ukuran;
        $parts[] = $this->suhu;
        $parts[] = "Gula " . $this->levelGula . "%";
        if ($this->tambahanShot > 0) {
            $parts[] = "+" . $this->tambahanShot . " Extra Shot";
        }
        if ($this->topping !== 'Tidak Ada' && !empty($this->topping)) {
            $parts[] = "Topping " . $this->topping;
        }
        return implode(", ", $parts);
    }

    // Method 3: Setter untuk level gula dengan validasi
    public function setLevelGula(int $level): void {
        $validLevels = [0, 50, 100];
        if (!in_array($level, $validLevels, true)) {
            $this->levelGula = 100; // default normal jika tidak valid
        } else {
            $this->levelGula = $level;
        }
    }

    // Getter untuk atribut khusus
    public function getUkuran(): string { return $this->ukuran; }
    public function getSuhu(): string { return $this->suhu; }
    public function getLevelGula(): int { return $this->levelGula; }
    public function getTambahanShot(): int { return $this->tambahanShot; }
    public function getTopping(): string { return $this->topping; }

    // Method 4: Method Overriding dari kelas induk MenuItem
    public function tampilInfo(): string {
        return sprintf(
            "%s [%s] (%s, %s, Gula %d%%) - Rp %s",
            $this->getNama(),
            $this->getKode(),
            $this->ukuran,
            $this->suhu,
            $this->levelGula,
            number_format($this->hitungHargaAkhir(), 0, ',', '.')
        );
    }
}
