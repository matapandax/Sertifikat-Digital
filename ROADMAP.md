# Roadmap Sertifikat Digital

Roadmap ini dipakai untuk mengubah mockup Sertifikat Digital menjadi project yang lebih siap dipresentasikan, diuji, dan dikembangkan sebagai aplikasi credential production.

## Backlog

- Tambahkan screenshot dashboard dan halaman verifikasi ke README.
- Rapikan metadata repository: description, topics, dan link demo.
- Buat checklist deployment untuk shared hosting/VPS.
- Tambahkan dokumentasi konfigurasi Open edX, LinkedIn, webhook, dan blockchain.

## Todo

- Validasi ulang flow penerbitan credential massal dari upload/import sampai halaman detail.
- Tambahkan seed data yang lebih representatif untuk demo institusi Indonesia.
- Lengkapi test untuk verifikasi publik dan proof blockchain.
- Buat contoh `.env.production.example` tanpa secret.

## In Progress

- README custom untuk menjelaskan fitur, setup lokal, route penting, dan status blockchain.
- Repository cleanup agar `Flow_Certificate/`, `vendor/`, `node_modules/`, cache, log, dan database lokal tidak ikut push.

## Review

- Pastikan public verification memakai `/verify/{verificationKey}` sebagai entrypoint utama.
- Pastikan proof blockchain tidak menampilkan status palsu saat RPC belum dikonfigurasi.
- Pastikan asset publik kecil tetap tersedia di `public/flow-assets`.

## Done

- Inisialisasi Git repository.
- Push source aplikasi ke GitHub.
- Tambahkan README non-template.
- Keluarkan folder desain `Flow_Certificate/` dari repository.

## Prioritas Berikutnya

1. Tambahkan screenshot aplikasi ke README.
2. Jalankan test dan catat hasilnya di README atau pull request.
3. Buat GitHub Project board dengan kolom `Backlog`, `Todo`, `In Progress`, `Review`, dan `Done`.
4. Hubungkan issue roadmap ke project board.
5. Siapkan panduan deployment singkat.
