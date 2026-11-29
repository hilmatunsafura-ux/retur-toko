# Sistem Retur Toko (Web Retur & Refund) - Laravel

Web terpisah dari Sistem Kasir, dengan konsep, jenis barang, dan tampilan yang sepadan.

    composer create-project laravel/laravel retur-toko
    cd retur-toko

1. Salin isi folder ini (app, database, resources, routes) ke dalam retur-toko (timpa file yang sama).
2. Ubah .env:
       APP_NAME="Sistem Retur Toko"
       APP_LOCALE=id
       APP_TIMEZONE=Asia/Jakarta
       AUTH_MODEL=App\Models\Pengguna
3. php artisan migrate:fresh --seed
4. php artisan serve  ->  http://127.0.0.1:8000

Akun: admin / admin123 (menyetujui retur, kelola barang & pengguna)
      petugas1 / petugas123 (mengajukan retur)
