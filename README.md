<div align="center">

<img src="https://capsule-render.vercel.app/api?type=waving&color=0:6366F1,100:EC4899&height=220&section=header&text=KlikMart&fontSize=70&fontColor=ffffff&animation=fadeIn&fontAlignY=36&desc=Belanja%20mudah%2C%20cukup%20sekali%20klik&descAlignY=58&descSize=18" width="100%" alt="KlikMart" />

![PHP](https://img.shields.io/badge/PHP-8%2B-777BB4?style=for-the-badge&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-Database-4479A1?style=for-the-badge&logo=mysql&logoColor=white)
![XAMPP](https://img.shields.io/badge/XAMPP-Local_Server-FB7A24?style=for-the-badge&logo=xampp&logoColor=white)

[Tentang](#-tentang) •
[Fitur](#-fitur) •
[Struktur](#-struktur-proyek) •
[Instalasi](#-instalasi) •
[Kontribusi](#-kontribusi)

</div>

---

## 🛍️ Tentang

**KlikMart** adalah aplikasi toko online berbasis web yang dibangun dengan **PHP**. Kodenya dipisahkan ke dalam folder class, konfigurasi, komponen, dan halaman agar rapi dan mudah dikembangkan.

## ✨ Fitur

| | Fitur | Keterangan |
|:-:|---|---|
| 🔐 | **Autentikasi** | Daftar, masuk, dan keluar akun |
| 📦 | **Katalog Produk** | Melihat daftar dan detail produk |
| 🛒 | **Keranjang** | Menambah, mengubah, dan menghapus item |
| 💳 | **Checkout** | Membuat pesanan dari keranjang |
| 🧑‍💼 | **Panel Admin** | Mengelola produk dan pesanan |

## 🧱 Teknologi

- **Backend:** PHP
- **Database:** MySQL / MariaDB
- **Server lokal:** Apache (XAMPP / Laragon)

## 📂 Struktur Proyek

```text
KlikMart/
├── 🎨 assets/       # File statis (CSS, JavaScript, gambar)
├── 🧩 classes/      # Class PHP
├── ⚙️ config/       # Konfigurasi aplikasi dan koneksi database
├── 🗄️ database/     # File database
├── 🔁 includes/     # Komponen yang dipakai berulang
├── 📄 pages/        # Halaman aplikasi
└── 🚪 index.php     # Titik masuk aplikasi
```

## 🚀 Instalasi

### Prasyarat

- [XAMPP](https://www.apachefriends.org/) atau [Laragon](https://laragon.org/) dengan PHP 8+
- [Git](https://git-scm.com/)

### Langkah-langkah

**1. Clone repository** ke folder `htdocs` (XAMPP) atau `www` (Laragon).

```bash
git clone https://github.com/RvaldyDev/KlikMart.git
```

**2. Jalankan** Apache dan MySQL.

**3. Siapkan database**

- Buka `http://localhost/phpmyadmin`
- Buat database baru, misalnya `klikmart`
- Import file `.sql` dari folder `database/`

**4. Atur koneksi** di folder `config/`, sesuaikan host, username, password, dan nama database.

**5. Buka aplikasi**

```text
http://localhost/KlikMart
```

## 🤝 Kontribusi

Kontribusi sangat diterima.

1. Fork repository ini
2. Buat branch baru: `git checkout -b fitur/nama-fitur`
3. Commit perubahan: `git commit -m "Menambah fitur baru"`
4. Push: `git push origin fitur/nama-fitur`
5. Buat Pull Request

## 👨‍💻 Developer

<div align="center">

**Sanziya Rivaldi**

[![GitHub](https://img.shields.io/badge/GitHub-RvaldyDev-181717?style=for-the-badge&logo=github)](https://github.com/RvaldyDev)

⭐ **Suka dengan proyek ini? Beri bintang, ya!** ⭐

<img src="https://capsule-render.vercel.app/api?type=waving&color=0:6366F1,100:EC4899&height=100&section=footer" width="100%" alt="" />

</div>
