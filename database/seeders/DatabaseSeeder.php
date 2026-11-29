<?php

namespace Database\Seeders;

use App\Models\{Barang, Nota, Pengguna, Retur};
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = Pengguna::create(['nama' => 'Admin', 'username' => 'admin', 'password' => 'admin123', 'role' => 'admin']);
        $p1 = Pengguna::create(['nama' => 'Petugas 1', 'username' => 'petugas1', 'password' => 'petugas123', 'role' => 'petugas']);
        Pengguna::create(['nama' => 'Petugas 2', 'username' => 'petugas2', 'password' => 'petugas123', 'role' => 'petugas']);
        $pel = Pengguna::create(['nama' => 'Andi Pratama', 'username' => 'pelanggan1', 'password' => 'pelanggan123', 'role' => 'pelanggan']);

        $data = [
            ['BRG-001', 'Indomie Goreng', 'Makanan', 3500, 48],
            ['BRG-002', 'Indomie Soto', 'Makanan', 3300, 36],
            ['BRG-003', 'Indomie Ayam Bawang', 'Makanan', 3400, 5],
            ['BRG-004', 'Indomie Kari Ayam', 'Makanan', 3500, 22],
            ['BRG-014', 'Beras 5 kg', 'Sembako', 68000, 2],
            ['BRG-021', 'Minyak Goreng 1 L', 'Sembako', 18000, 3],
            ['BRG-025', 'Gula Pasir 1 kg', 'Sembako', 16000, 4],
            ['BRG-032', 'Telur Ayam 1 kg', 'Sembako', 28000, 5],
            ['BRG-040', 'Teh Botol 450 ml', 'Minuman', 5000, 60],
            ['BRG-041', 'Air Mineral 600 ml', 'Minuman', 3500, 80],
            ['BRG-050', 'Sabun Mandi Batang', 'Kebutuhan Rumah', 4500, 30],
        ];
        foreach ($data as [$kode, $nama, $kat, $harga, $stok]) {
            Barang::create(['kode_barang' => $kode, 'nama_barang' => $nama, 'kategori' => $kat, 'harga_jual' => $harga, 'stok' => $stok]);
        }

        // Nota pembelian: [no. nota, pelanggan, no. HP, berapa hari lalu, [[kode barang, jumlah], ...]]
        $notas = [
            ['NT-0030', 'Hendra Gunawan', '081234560030', 20, [['BRG-001', 2]]],   // sudah lewat masa retur
            ['NT-0087', 'Siti Aminah', '081234560087', 7, [['BRG-021', 2], ['BRG-025', 2]]],
            ['NT-0090', 'Rahmat Hidayat', '081234560090', 6, [['BRG-040', 5], ['BRG-041', 6]]],
            ['NT-0095', 'Dewi Lestari', '081234560095', 5, [['BRG-050', 3]]],
            ['NT-0101', 'Budi Santoso', '081234560101', 6, [['BRG-001', 3], ['BRG-003', 2]]],
            ['NT-0120', 'Andi Pratama', '081234560120', 1, [['BRG-021', 2], ['BRG-004', 4]]],
            ['NT-0150', 'Maya Putri', '081234560150', 0, [['BRG-014', 1], ['BRG-032', 2], ['BRG-002', 5]]],
        ];
        foreach ($notas as [$no, $nama, $hp, $hari, $baris]) {
            $nota = Nota::create([
                'no_nota' => $no, 'nama_pelanggan' => $nama, 'no_hp' => $hp, 'kasir' => $p1->nama, 'total' => 0,
                'tanggal' => $hari === 0 ? now()->subHour() : now()->subDays($hari)->setTime(10, 15),
            ]);
            $total = 0;
            foreach ($baris as [$kode, $jml]) {
                $b = Barang::where('kode_barang', $kode)->first();
                $nota->detail()->create(['barang_id' => $b->id, 'jumlah' => $jml, 'harga' => $b->harga_jual, 'subtotal' => $b->harga_jual * $jml]);
                $total += $b->harga_jual * $jml;
            }
            $nota->update(['total' => $total]);
        }

        // Contoh retur dari toko: [pelanggan, nota, status, alasan, kondisi, metode, [[kode, jumlah], ...]]
        $contoh = [
            ['Budi Santoso', 'NT-0101', 'diajukan', 'Kemasan rusak / penyok', 'layak_jual', null, [['BRG-001', 2]]],
            ['Siti Aminah', 'NT-0087', 'selesai', 'Salah beli / berubah pikiran', 'layak_jual', 'Tunai', [['BRG-021', 1], ['BRG-025', 1]]],
            ['Rahmat Hidayat', 'NT-0090', 'selesai', 'Barang kedaluwarsa', 'rusak', 'Transfer Bank', [['BRG-040', 3]]],
            ['Dewi Lestari', 'NT-0095', 'ditolak', 'Tidak sesuai pesanan', 'layak_jual', null, [['BRG-050', 1]]],
        ];
        foreach ($contoh as $i => [$nama, $notaNo, $status, $alasan, $kondisi, $metode, $baris]) {
            $nota = Nota::where('no_nota', $notaNo)->first();
            $retur = Retur::create([
                'no_retur' => 'TMP-' . uniqid(), 'tanggal' => now()->subDays(4 - $i), 'nama_pelanggan' => $nama,
                'no_nota' => $notaNo, 'nota_id' => $nota->id, 'no_hp' => $nota->no_hp,
                'pengguna_id' => $p1->id, 'alasan' => $alasan, 'kondisi' => $kondisi, 'status' => $status, 'total_refund' => 0,
                'metode_refund' => $metode, 'stok_kembali' => $status === 'selesai' && $kondisi === 'layak_jual',
                'diproses_oleh' => $status === 'diajukan' ? null : $admin->id,
                'tanggal_proses' => $status === 'diajukan' ? null : now()->subDays(3 - $i),
                'catatan_admin' => $status === 'ditolak' ? 'Barang sudah dibuka, tidak memenuhi syarat retur.' : null,
            ]);
            $total = 0;
            foreach ($baris as [$kode, $jml]) {
                $d = $nota->detail()->whereHas('barang', fn ($q) => $q->where('kode_barang', $kode))->first();
                $retur->detail()->create(['barang_id' => $d->barang_id, 'jumlah' => $jml, 'harga' => $d->harga, 'subtotal' => $d->harga * $jml]);
                $total += $d->harga * $jml;
                if ($retur->stok_kembali) {
                    Barang::whereKey($d->barang_id)->increment('stok', $jml);
                }
            }
            $retur->update(['no_retur' => Retur::formatNo($retur->id), 'total_refund' => $total]);
        }

        // Contoh retur online dari pelanggan
        $nota = Nota::where('no_nota', 'NT-0120')->first();
        $d = $nota->detail()->whereHas('barang', fn ($q) => $q->where('kode_barang', 'BRG-021'))->first();
        $online = Retur::create([
            'no_retur' => 'TMP-' . uniqid(), 'tanggal' => now()->subHours(5), 'nama_pelanggan' => $nota->nama_pelanggan,
            'no_nota' => $nota->no_nota, 'nota_id' => $nota->id, 'no_hp' => $nota->no_hp,
            'pengguna_id' => $pel->id, 'alasan' => 'Barang rusak / cacat', 'kondisi' => 'layak_jual', 'status' => 'diajukan',
            'total_refund' => 0, 'channel' => 'online', 'sumber' => 'online', 'metode_diminta' => 'E-Wallet', 'rekening_tujuan' => 'DANA 0812-0000-0000',
            'catatan' => 'Kemasan bocor saat diterima.',
        ]);
        $online->detail()->create(['barang_id' => $d->barang_id, 'jumlah' => 1, 'harga' => $d->harga, 'subtotal' => $d->harga]);
        $online->update(['no_retur' => Retur::formatNo($online->id), 'total_refund' => $d->harga]);
    }
}
