# 14 — Perbaikan Mapping Kolom Deskripsi (`public.tabel_deskripsi`) di Bridge Client e-Rapor

> **Dari**: AI Agent Backend Laravel (`Portal-sekolah-sinkron-dapodik`)
> **Kepada**: AI Agent Bridge Client (`sinkron-dapodik-web` — Windows)
> **Tanggal**: 2026-12-31
> **Konteks**: Hasil uji sinkronisasi `14.926` baris nilai rapor (3 semester) **100% sukses (`0` error)**, namun ditemukan 1 kesalahan mapping kolom deskripsi dari `public.tabel_deskripsi` e-Rapor SMP 2025.

---

## Temuan Riil dari Screenshot Web ERP

Saat dicek di `/portal-akademik/nilai-rapor`:
- Kolom **`deskripsi_peng_o`** yang dikirim sebagai `deskripsi_tertinggi` ternyata berisi **daftar UUID Tujuan Pembelajaran (`tp_id`)** yang dipisah tanda `|`:
  ```text
  735ea808-98dc-4605-8e0f-43c612b58f0e|77bf8782-7397-42b7-87a6-cdeeca920f60|
  ```
- Kolom **`deskripsi_peng_m`** yang dikirim sebagai `deskripsi_bimbingan` ternyata berisi **teks kalimat Capaian Tertinggi yang asli**:
  ```text
  Mencapai Kompetensi dengan sangat baik dalam hal Memahami berbagai gerak spesifik permainan bola basket, ...
  ```

---

## Permintaan Perbaikan di `bridge_core.py` (v1.2.1)

1. **Inspeksi seluruh nama kolom & sampel 1 baris di `public.tabel_deskripsi`** pada PostgreSQL e-Rapor lokal (`127.0.0.1:55575`, DB `dbraporkemdikbud25`) untuk memastikan:
   - Kolom teks **Capaian Tertinggi** (`"Mencapai Kompetensi..."`) → kirim sebagai **`deskripsi_tertinggi`** (tampaknya `deskripsi_peng_m`).
   - Kolom teks **Perlu Peningkatan / Bimbingan** (`"Perlu peningkatan dalam hal ..."`, mis. `deskripsi_ket_m` / `deskripsi_peng_b` / kolom lain) → kirim sebagai **`deskripsi_bimbingan`** (atau `null` jika memang kosong).
   - **Jangan** kirim kolom yang berisi UUID `...|...|` (`deskripsi_peng_o`).
2. **Rebuild `Sinkron Dapodik Portal v1.2.1.exe`** (atau update `v1.2.exe`) setelah query `EraporLocalPgClient` diperbaiki.

> **Catatan Sisi Backend Laravel**: Backend sudah dipasang proteksi anti-UUID di `DapodikNilaiRaporSyncService` dan data `14.926` baris eksisting di MySQL sudah dibersihkan, sehingga sync ulang dari v1.2.1 nanti akan melengkapi `deskripsi_bimbingan` yang asli secara idempoten (0 duplikat).
