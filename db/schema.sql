-- PostgreSQL (Neon / Supabase). Jalankan sekali di SQL Editor.
CREATE TABLE IF NOT EXISTS users(
  id SERIAL PRIMARY KEY, username VARCHAR(50) UNIQUE NOT NULL, password_hash VARCHAR(255) NOT NULL);
CREATE TABLE IF NOT EXISTS menu(
  id SERIAL PRIMARY KEY, nama VARCHAR(80) NOT NULL, harga INT NOT NULL CHECK(harga>=0), aktif BOOLEAN NOT NULL DEFAULT TRUE);
CREATE TABLE IF NOT EXISTS transaksi(
  id SERIAL PRIMARY KEY, waktu TIMESTAMP NOT NULL, tanggal DATE NOT NULL,
  metode VARCHAR(5) NOT NULL CHECK(metode IN ('TUNAI','QRIS')),
  total INT NOT NULL, bayar INT NOT NULL, kembalian INT NOT NULL, durasi_detik INT NOT NULL DEFAULT 0);
CREATE TABLE IF NOT EXISTS transaksi_item(
  id SERIAL PRIMARY KEY, transaksi_id INT NOT NULL REFERENCES transaksi(id) ON DELETE CASCADE,
  menu_id INT REFERENCES menu(id), nama VARCHAR(80) NOT NULL, harga INT NOT NULL, qty INT NOT NULL CHECK(qty>0));
CREATE TABLE IF NOT EXISTS pengeluaran(
  id SERIAL PRIMARY KEY, tanggal DATE NOT NULL, keterangan VARCHAR(150) NOT NULL, jumlah INT NOT NULL CHECK(jumlah>0));
CREATE INDEX IF NOT EXISTS idx_trx_tgl ON transaksi(tanggal);
CREATE INDEX IF NOT EXISTS idx_pg_tgl ON pengeluaran(tanggal);

-- Data awal. Login: admin / pecel123  (segera ganti!)
INSERT INTO users(username,password_hash) VALUES('admin','$2y$10$ezwS6n79PUst5w66xlEAd.odxlpat9BVACsDDXlYog9p3T0ZRBdpO') ON CONFLICT DO NOTHING;
INSERT INTO menu(nama,harga) VALUES
 ('Pecel',13000),('Nasi Putih',4000),('Ayam Geprek',10000),('Tempe Goreng',2000),
 ('Tahu Goreng',2000),('Gorengan',1000),('Es Teh',3000),('Teh Hangat',2000);
