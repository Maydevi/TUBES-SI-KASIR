# Aplikasi Kasir Warung Pecel Pak Cepi (PHP + PostgreSQL, Vercel)
Prototype Projek Sistem Informasi – Kelompok 5, PSTI A, Universitas Lampung.

## Deploy (gratis)
1. **Database**: buat project di https://neon.tech (atau Supabase) → buka SQL Editor → jalankan isi `db/schema.sql`. Salin *connection string* (`postgresql://user:pass@host/db`).
2. **GitHub**: push folder ini ke repository baru.
3. **Vercel**: Add New Project → import repo → Environment Variables:
   - `DATABASE_URL` = connection string Neon
   - `APP_SECRET`   = teks acak panjang
   → Deploy. Buka `https://<proyek>.vercel.app/health` (harus `{"status":"ok"}`), lalu login.
4. Login awal: `admin` / `pecel123` (ganti hash di tabel `users` setelah demo).

CLI alternatif: `npm i -g vercel && vercel --prod`.
