<?php
/**
 * Kelas Induk: MenuItem
 * Memenuhi kriteria UTS PBO:
 * - Minimal 5 atribut (private / protected untuk enkapsulasi)
 * - Minimal 4 method dengan validasi
 */
class MenuItem {
    // 5 Atribut Private (Enkapsulasi)
    private string $kode;
    private string $nama;
    private float $harga;
    private int $stok;
    private string $kategori;

    // Constructor untuk inisialisasi objek
    public function __construct(string $kode, string $nama, float $harga, int $stok, string $kategori) {
        $this->kode = $kode;
        $this->nama = $nama;
        $this->setHarga($harga); // Menggunakan setter untuk validasi
        $this->stok = max(0, $stok);
        $this->kategori = $kategori;
    }

    // Getter untuk Kode
    public function getKode(): string {
        return $this->kode;
    }

    // Getter untuk Nama
    public function getNama(): string {
        return $this->nama;
    }

    // Getter untuk Harga
    public function getHarga(): float {
        return $this->harga;
    }

    // Setter untuk Harga dengan validasi (Enkapsulasi: harga tidak boleh negatif)
    public function setHarga(float $harga): void {
        if ($harga < 0) {
            throw new InvalidArgumentException("Harga tidak boleh bernilai negatif.");
        }
        $this->harga = $harga;
    }

    // Getter untuk Stok
    public function getStok(): int {
        return $this->stok;
    }

    // Setter untuk Stok
    public function setStok(int $stok): void {
        $this->stok = max(0, $stok);
    }

    // Method untuk mengurangi stok menu dengan validasi
    public function kurangiStok(int $jumlah): bool {
        if ($jumlah <= 0) {
            return false;
        }
        if ($this->stok >= $jumlah) {
            $this->stok -= $jumlah;
            return true;
        }
        return false;
    }

    // Getter untuk Kategori
    public function getKategori(): string {
        return $this->kategori;
    }

    // Method polimorfisme dasar untuk menampilkan info menu
    public function tampilInfo(): string {
        return sprintf(
            "[%s] %s (%s) - Rp %s | Stok: %d",
            $this->kode,
            $this->nama,
            $this->kategori,
            number_format($this->harga, 0, ',', '.'),
            $this->stok
        );
    }
}
