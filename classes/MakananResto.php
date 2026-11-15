<?php
require_once __DIR__ . '/MenuItem.php';

/**
 * Kelas Anak: MakananResto extends MenuItem
 * Menerapkan konsep Inheritance, Method Overriding, dan Enkapsulasi
 */
class MakananResto extends MenuItem {
    // 5 Atribut Tambahan Khusus Makanan Resto
    private string $porsi;        // Regular, Jumbo (+Rp 6.000)
    private int $levelPedas;      // 0 (Tidak Pedas), 1, 2, 3, 4, 5
    private int $waktuSaji;       // Estimasi waktu penyajian dalam menit
    private bool $halal;          // Status sertifikasi halal
    private string $catatanKoki;   // Catatan khusus pelanggan untuk dapur

    public function __construct(
        string $kode,
        string $nama,
        float $harga,
        int $stok,
        string $porsi = 'Regular',
        int $levelPedas = 0,
        int $waktuSaji = 15,
        bool $halal = true,
        string $catatanKoki = ''
    ) {
        parent::__construct($kode, $nama, $harga, $stok, 'Makanan');

        $this->porsi = $porsi;
        $this->setLevelPedas($levelPedas);
        $this->waktuSaji = max(5, $waktuSaji);
        $this->halal = $halal;
        $this->catatanKoki = $catatanKoki;
    }

    // Method 1: Menghitung harga akhir berdasarkan porsi
    public function hitungHargaAkhir(): float {
        $hargaTotal = $this->getHarga();
        if ($this->porsi === 'Jumbo') {
            $hargaTotal += 6000;
        }
        return $hargaTotal;
    }

    // Method 2: Mendapatkan estimasi waktu saji
    public function getEstimasiSaji(): string {
        return sprintf("± %d Menit", $this->waktuSaji);
    }

    // Method 3: Setter untuk level pedas dengan validasi (0 - 5)
    public function setLevelPedas(int $level): void {
        if ($level < 0) {
            $this->levelPedas = 0;
        } elseif ($level > 5) {
            $this->levelPedas = 5;
        } else {
            $this->levelPedas = $level;
        }
    }

    // Method 4: Method Overriding dari tampilInfo() kelas induk
    public function tampilInfo(): string {
        $pedasLabel = $this->levelPedas === 0 ? "Tidak Pedas" : "Pedas Lv." . $this->levelPedas;
        return sprintf(
            "%s [%s] (%s, %s) - Rp %s [Est. %s]",
            $this->getNama(),
            $this->getKode(),
            $this->porsi,
            $pedasLabel,
            number_format($this->hitungHargaAkhir(), 0, ',', '.'),
            $this->getEstimasiSaji()
        );
    }

    // Getter untuk atribut khusus
    public function getPorsi(): string { return $this->porsi; }
    public function getLevelPedas(): int { return $this->levelPedas; }
    public function getWaktuSaji(): int { return $this->waktuSaji; }
    public function isHalal(): bool { return $this->halal; }
    public function getCatatanKoki(): string { return $this->catatanKoki; }
}
