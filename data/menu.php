<?php
require_once __DIR__ . '/../classes/MenuItem.php';
require_once __DIR__ . '/../classes/MinumanKopi.php';
require_once __DIR__ . '/../classes/MakananResto.php';

/**
 * Data Katalog Menu: Inisialisasi Objek (PBO)
 * Memenuhi kriteria instansiasi objek kelas MenuItem, MinumanKopi, dan MakananResto
 */
function getMenuCatalog(): array {
    return [
        // --- KATEGORI KOPI (MinumanKopi) ---
        'KOP-01' => [
            'objek' => new MinumanKopi('KOP-01', 'Sundara Signature Latte', 26000, 30, 'M', 'Dingin', 100, 0, 'Tidak Ada'),
            'badge' => 'Best Seller',
            'deskripsi' => 'Espresso arabica house blend, susu segar creamy dan saus karamel khas Sundara.',
            'gambar' => 'https://images.unsplash.com/photo-1541167760496-1628856ab772?q=80&w=600&auto=format&fit=crop'
        ],
        'KOP-02' => [
            'objek' => new MinumanKopi('KOP-02', 'Kopi Susu Aren Asli', 22000, 45, 'M', 'Dingin', 100, 0, 'Tidak Ada'),
            'badge' => 'Favorit',
            'deskripsi' => 'Kopi susu otentik dengan gula aren murni Sukabumi beraroma smoky legit.',
            'gambar' => 'https://images.unsplash.com/photo-1517256064527-09c73fc73e38?q=80&w=600&auto=format&fit=crop'
        ],
        'KOP-03' => [
            'objek' => new MinumanKopi('KOP-03', 'Americano Double Roast', 20000, 40, 'M', 'Dingin', 0, 0, 'Tidak Ada'),
            'badge' => null,
            'deskripsi' => 'Dua shot espresso single origin Gayo dengan notes floral dan acidity yang segar.',
            'gambar' => 'https://images.unsplash.com/photo-1514432324607-a09d9b4aefdd?q=80&w=600&auto=format&fit=crop'
        ],
        'KOP-04' => [
            'objek' => new MinumanKopi('KOP-04', 'Spanish Cinnamon Latte', 28000, 20, 'M', 'Panas', 50, 0, 'Tidak Ada'),
            'badge' => 'New',
            'deskripsi' => 'Espresso lembut berpadu susu kental manis dan taburan kayu manis harum.',
            'gambar' => 'https://images.unsplash.com/photo-1572442388796-11668a67e53d?q=80&w=600&auto=format&fit=crop'
        ],

        // --- KATEGORI NON-KOPI (MenuItem) ---
        'NKP-01' => [
            'objek' => new MenuItem('NKP-01', 'Artisan Uji Matcha Latte', 28000, 25, 'Non-Kopi'),
            'badge' => 'Popular',
            'deskripsi' => 'Bubuk matcha ceremonial grade asli Kyoto dengan susu creamy dan madu murni.',
            'gambar' => 'https://images.unsplash.com/photo-1536256263959-770b48d82b0a?q=80&w=600&auto=format&fit=crop'
        ],
        'NKP-02' => [
            'objek' => new MenuItem('NKP-02', 'Sparkling Peach Tea', 22000, 35, 'Non-Kopi'),
            'badge' => 'Segar',
            'deskripsi' => 'Seduhan teh hitam bergamot dengan sirup buah peach asli dan soda segar.',
            'gambar' => 'https://images.unsplash.com/photo-1576092768241-dec231879fc3?q=80&w=600&auto=format&fit=crop'
        ],

        // --- KATEGORI MAKANAN (MakananResto) ---
        'MKN-01' => [
            'objek' => new MakananResto('MKN-01', 'Nasi Goreng Kampung Sundara', 32000, 20, 'Regular', 1, 15, true, 'Ayam Suwir & Telur Mata Sapi'),
            'badge' => 'Chef Rec',
            'deskripsi' => 'Nasi goreng bumbu terasi tradisional, suwiran ayam, telur ceplok dan acar segar.',
            'gambar' => 'https://images.unsplash.com/photo-1603133872878-684f208fb84b?q=80&w=600&auto=format&fit=crop'
        ],
        'MKN-02' => [
            'objek' => new MakananResto('MKN-02', 'Beef Rice Bowl Teriyaki', 38000, 15, 'Regular', 0, 12, true, 'Saus Teriyaki Manis Gurih'),
            'badge' => 'Special',
            'deskripsi' => 'Irisan daging sapi US shortplate lembut dengan saus teriyaki gurih di atas nasi pulen.',
            'gambar' => 'https://images.unsplash.com/photo-1546069901-ba9599a7e63c?q=80&w=600&auto=format&fit=crop'
        ],
        'MKN-03' => [
            'objek' => new MakananResto('MKN-03', 'Ayam Geprek Sambal Korek', 28000, 22, 'Regular', 3, 10, true, 'Sambal Bawang Pedas Nampol'),
            'badge' => 'Pedas',
            'deskripsi' => 'Ayam krispi renyah digeprek dengan sambal bawang segar minyak panas pedas gurih.',
            'gambar' => 'https://images.unsplash.com/photo-1626082927389-6cd097cdc6ec?q=80&w=600&auto=format&fit=crop'
        ],
        'MKN-04' => [
            'objek' => new MakananResto('MKN-04', 'French Butter Croissant', 24000, 18, 'Regular', 0, 5, true, 'Sajikan Hangat'),
            'badge' => 'Fresh Oven',
            'deskripsi' => 'Pastry renyah beraroma pure French butter dengan tekstur lembut di dalam.',
            'gambar' => 'https://images.unsplash.com/photo-1555507036-ab1f4038808a?q=80&w=600&auto=format&fit=crop'
        ]
    ];
}
