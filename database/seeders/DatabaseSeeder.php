<?php

namespace Database\Seeders;

use App\Models\Barang;
use App\Models\Kategori;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@inventorimakasih.test'],
            ['name' => 'Administrator', 'password' => 'password'],
        );

        $kategori = [
            'Elektronik' => 'Perangkat elektronik dan aksesoris komputer.',
            'Furnitur' => 'Meja, kursi, lemari, dan perabot ruangan.',
            'Alat Tulis' => 'Perlengkapan tulis-menulis dan kebutuhan kantor.',
            'Peralatan Kebersihan' => 'Alat dan bahan untuk menjaga kebersihan ruangan.',
            'Perlengkapan Dapur' => 'Peralatan untuk kebutuhan dapur dan pantry.',
            'Olahraga' => 'Perlengkapan olahraga dan aktivitas fisik.',
        ];

        foreach ($kategori as $nama => $deskripsi) {
            Kategori::create(['nama' => $nama, 'deskripsi' => $deskripsi]);
        }

        $ids = Kategori::pluck('id', 'nama');

        $barang = [
            ['Laptop Lenovo ThinkPad', 'Elektronik', 5, 12500000.00, 'Laptop untuk operasional kantor.'],
            ['Mouse Wireless Logitech', 'Elektronik', 12, 185000.00, 'Mouse tanpa kabel dengan koneksi USB receiver.'],
            ['Monitor LED 24 Inch', 'Elektronik', 4, 1750000.00, 'Monitor full HD untuk meja kerja.'],
            ['Meja Kerja Kayu', 'Furnitur', 6, 1250000.00, 'Meja kerja ukuran 120 x 60 cm.'],
            ['Kursi Ergonomis', 'Furnitur', 8, 950000.00, 'Kursi kerja dengan sandaran adjustable.'],
            ['Pulpen Gel Hitam', 'Alat Tulis', 50, 3500.00, 'Pulpen gel tinta hitam ukuran 0.5 mm.'],
            ['Sapu Lantai', 'Peralatan Kebersihan', 10, 25000.00, 'Sapu lantai dengan gagang panjang.'],
            ['Panci Stainless 20 cm', 'Perlengkapan Dapur', 3, 180000.00, 'Panci stainless steel untuk kebutuhan pantry.'],
            ['Keyboard Mechanical', 'Elektronik', 7, 650000.00, 'Keyboard mechanical untuk workstation.'],
            ['Webcam Full HD', 'Elektronik', 0, 450000.00, 'Webcam 1080p untuk meeting online.'],
            ['SSD External 1TB', 'Elektronik', 2, 1250000.00, 'Penyimpanan eksternal portabel.'],
            ['Rak Buku Kayu', 'Furnitur', 4, 850000.00, 'Rak buku tiga tingkat.'],
            ['Lemari Arsip', 'Furnitur', 1, 1750000.00, 'Lemari arsip dua pintu.'],
            ['Spidol Whiteboard', 'Alat Tulis', 24, 12000.00, 'Spidol board marker hitam.'],
            ['Stapler Besar', 'Alat Tulis', 5, 45000.00, 'Stapler untuk dokumen tebal.'],
            ['Tempat Sampah', 'Peralatan Kebersihan', 6, 75000.00, 'Tempat sampah plastik 20 liter.'],
            ['Pel Lantai', 'Peralatan Kebersihan', 3, 35000.00, 'Pel lantai dengan gagang.'],
            ['Kotak Makan', 'Perlengkapan Dapur', 12, 25000.00, 'Kotak makan plastik food grade.'],
            ['Rak Piring', 'Perlengkapan Dapur', 0, 95000.00, 'Rak piring stainless.'],
            ['Matras Yoga', 'Olahraga', 4, 150000.00, 'Matras yoga anti-slip.'],
            ['Bola Basket', 'Olahraga', 2, 250000.00, 'Bola basket ukuran standar.'],
        ];

        foreach ($barang as [$nama, $kategoriNama, $stok, $harga, $deskripsi]) {
            Barang::create([
                'nama' => $nama,
                'kategori_id' => $ids[$kategoriNama],
                'stok' => $stok,
                'harga' => $harga,
                'deskripsi' => $deskripsi,
            ]);
        }
    }
}
