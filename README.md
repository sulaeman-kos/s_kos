<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## Alur Marketplace S-Kos

- Pemilik mendaftar dengan pilihan **Mendaftarkan kos sebagai pemilik**, lalu mengisi nama listing, kota/kabupaten, alamat, harga, ukuran, deskripsi, status, dan foto.
- Owner memiliki dashboard, profil bisnis dan halaman publik sendiri. Pesan dari halaman profil/listing masuk ke inbox owner terkait; pesan antar-owner terisolasi.
- Branding dan konten umum marketplace tetap dikelola admin; profil bisnis, listing, fasilitas, review, booking, dan pesan listing dikelola oleh masing-masing owner.
- Calon penyewa mendaftar sebagai pencari kos. Booking hanya dapat dikirim setelah login dan tersimpan pada akun penyewa.
- Setelah pembayaran booking terkonfirmasi, listing otomatis berubah menjadi **occupied** dan penyewa dapat memberi satu review dengan rating kamar dan lingkungan kos terpisah.
- Pemilik hanya dapat melihat dan mengubah listing miliknya; admin lama tetap menggunakan dashboard admin.
- Owner juga dapat mengelola fasilitas tiap kamar dari menu **Fasilitas kamar**. Fasilitas hanya bisa dikaitkan ke listing milik owner yang sedang login.

### Midtrans dan pencairan owner

1. Isi `MIDTRANS_SERVER_KEY` di `.env` dengan Server Key dari Midtrans MAP. Integrasi memakai Snap redirect URL sehingga Client Key tidak digunakan. Mulai dari Sandbox (`MIDTRANS_IS_PRODUCTION=false`); pindah ke produksi hanya setelah akun production aktif.
2. Jalankan `php artisan migrate` untuk membuat tabel transaksi dan permintaan penarikan.
3. Atur **Payment Notification URL** di dashboard Midtrans ke `https://<domain>/midtrans/notifications`. Endpoint ini harus dapat diakses dari internet publik; gunakan HTTPS untuk produksi.
4. Booking baru membuat Snap checkout dengan total harga bulanan dikalikan seluruh durasi sewa yang dipilih. Status diperbarui dari webhook Midtrans yang signature dan jumlahnya valid; saat penyewa kembali ke aplikasi, status juga diperiksa langsung ke Midtrans Status API. Karena itu alur kembali dapat memperbarui status saat pengembangan di localhost, walaupun webhook tetap memerlukan URL publik.
5. Saldo owner bertambah setelah transaksi lunas. Owner mengajukan nominal penarikan dan rekening bank; data rekening terenkripsi dalam database. Admin melakukan transfer secara manual, lalu menandai permintaan sebagai dibayar dan menyimpan referensi transfer di dashboard. Penolakan admin melepaskan kembali saldo yang ditahan.

Midtrans Snap menerima pembayaran; payout otomatis Midtrans Iris tidak diaktifkan. Pastikan saldo merchant, prosedur rekonsiliasi/refund, ketentuan biaya, dan persetujuan legal untuk menahan serta meneruskan dana telah disiapkan sebelum produksi.

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework. You can also check out [Laravel Learn](https://laravel.com/learn), where you will be guided through building a modern Laravel application.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com)**
- **[Tighten Co.](https://tighten.co)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Redberry](https://redberry.international/laravel-development)**
- **[Active Logic](https://activelogic.com)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
