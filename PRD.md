# PRODUCT REQUIREMENTS DOCUMENT (`PRD.md`)

## 1. Ringkasan Produk & Ruang Lingkup MVP

**KILATZ** adalah platform *self-service airport bus ticketing* multi-bandara dan multi-PO yang menghubungkan mesin kiosk layar sentuh *portrait* 17 inci di area terminal dengan manajemen operasional bandara, teknisi lapangan, serta operator PO bus secara *real-time*.

* **Arsitektur MVP:** Monolith Laravel (PHP 8.3+), Database relasional (MySQL/PostgreSQL), 3 Panel Filament v3 (tema *Light-Mode* Cobalt Blue `#1D4ED8`), dan REST API v1 khusus perangkat Kiosk.
* **Target Pilot MVP:** Operasional penuh pada minimal 1 bandara, multi-kiosk, multi-PO, pembayaran QRIS dan EDC (via protokol ECR lokal), cetak tiket *thermal* 80mm, serta rekonsiliasi *settlement* dasar.

---

## 2. Matriks Role & Isolasi Data (*Scoping*)

| Role | Akses Interface | Isolasi Data (*Scoping*) | Kewenangan Utama |
| --- | --- | --- | --- |
| **Super Admin (Pusat)** | Filament `/admin` | Global (semua bandara & PO) | Master Bandara, registrasi & komisi PO, provisioning Kiosk, monitoring nasional, eksekusi *settlement* |
| **Admin Lokal (Bandara)** | Filament `/admin` | Terkunci pada `airport_id` miliknya | Manajemen Terminal/Gate bandara lokal, monitoring mesin kiosk lokal, penugasan teknisi, rekap harian cabang |
| **Mitra PO (`po_admin`)** | Filament `/mitra` | Terkunci pada `bus_operator_id` miliknya | CRUD Kelas Armada & biaya bagasi ekstra, input jadwal & kuota kiosk, pantau *live manifest*, cek riwayat *settlement* |
| **Teknisi (`technician`)** | Filament `/teknisi` + Hidden Mode Kiosk | Terkunci pada `airport_id` tugasnya | Kalibrasi layar & bahasa di kiosk, *refill* kertas *thermal*, mode perawatan, diagnostik *hardware*, input log perbaikan |
| **Mesin Kiosk (`kiosk_device`)** | Kiosk UI 17" via `/api/v1/kiosk/*` | Terkunci pada `kiosk_id` & `airport_id` | Menampilkan *welcome screen*, alur transaksi mandiri 5 tahap, *heartbeat* status *hardware*, cetak tiket |

---

## 3. Kebutuhan Fungsional per Interface

### A. Interface Kiosk Penumpang (17" Portrait Touchscreen)

1. **Welcome Screen & Select Language:**
* Menampilkan layar sapaan *brand* KILATZ, lokasi terminal aktif (dari server), tombol CTA utama untuk mulai memesan, serta pilihan bahasa (**Bahasa Indonesia / English**) yang langsung mengubah seluruh salinan UI.
* Jika status mesin `is_maintenance = true` dari server atau *hardware* kritis (printer/EDC) gagal total, tampilkan layar *Out of Service* secara otomatis.
* Mendukung *idle timeout* (otomatis kembali ke *Welcome Screen* jika tidak ada sentuhan selama 60 detik pada tahap 1–3).


2. **Step 1 — Pilih Tujuan:**
* Menampilkan *grid* destinasi populer bandara tersebut beserta estimasi waktu tempuh dan harga mulai (*starting price*).
* Menyediakan pencarian cepat (*search bar*) dengan *on-screen keyboard* kustom.


3. **Step 2 — Isi Data Diri:**
* Input Nama Lengkap (sesuai KTP/Paspor), Nomor WhatsApp/HP (prefiks `+62`), dan Jumlah Penumpang (stepper minimal 1, maksimal 5 per transaksi).
* *On-screen keyboard* (QWERTY & Numpad) terintegrasi di bagian bawah layar tanpa menutupi kolom input.


4. **Step 3 — Pilih PO Bus, Kelas & Opsi Tambahan:**
* Menampilkan jadwal keberangkatan hari ini yang masih tersedia (`departure_time` di masa depan dan `available_quota` mencukupi jumlah penumpang).
* Filter cepat berdasarkan kelas armada (Eksekutif, Royal Class, Shuttle).
* Saat kartu jadwal dipilih, tampilkan opsi tambahan: preferensi posisi kursi (*Depan / Tengah / Jendela*) dan *toggle* bagasi ekstra (lebih dari 20kg) dengan kalkulasi total harga instan.


5. **Step 4 — Pembayaran (Seat Lock + QRIS / EDC):**
* Saat masuk layar ini, sistem memanggil API *lock* untuk mengunci kuota kursi selama **3 menit** (*countdown timer* tampil jelas).
* Penumpang memilih metode **QRIS** (tampil kode QR dinamis + *polling* status tiap 3 detik) atau **Kartu Debit/Kredit/E-Money via EDC** (aplikasi kiosk mengirim nominal ke mesin EDC lokal via protokol ECR dan mengirim bukti *approval* ke server).
* Jika *timer* habis atau penumpang klik *Batalkan*, kursi dilepas otomatis.


6. **Step 5 — Pembayaran Berhasil & Ucapan Terima Kasih:**
* Menampilkan kartu *Boarding Pass* digital dengan sorotan **Kode Gate/Shelter**, **Jam Berangkat**, **Nama PO**, dan **Kode Booking** (`KLZ-XXXXXX`).
* Menampilkan QR *e-ticket* cadangan di layar agar bisa difoto penumpang.
* Memicu perintah cetak otomatis ke *thermal printer* lokal, lalu melapor ke API `/printed`.
* *Auto-redirect* ke *Welcome Screen* dalam 15–20 detik agar sesi penumpang sebelumnya bersih.



### B. Interface Teknisi (Hidden Mode di Kiosk + Filament `/teknisi`)

* **Akses Hidden Mode di Kiosk:** *Long-press* 5 detik pada logo **KILATZ** di *Welcome Screen* → masukkan NIP/Email & PIN Teknisi → dapat *short-lived token* (15 menit).
* **Config Setup Awal & Kalibrasi:** Pengaturan `aspect_ratio` (`9:16`, `4:5`, `custom`), `ui_scale` (`0.85` hingga `1.25`), `safe_top_offset` (px), `default_locale`, dan `supported_locales` yang tersimpan di lokal sekaligus tersinkron ke kolom `display_config` di server.
* **Operasional Kertas & Diagnostik:** Tombol *Test Print*, *Ping ECR*, *Toggle Maintenance Mode*, dan tombol **Reset Roll Kertas Baru** (mengembalikan `paper_remaining_pct` ke 100% dan mencatat riwayat ke `kiosk_logs`).
* **Portal Filament `/teknisi`:** Daftar status *online/offline* semua kiosk di bandara tugasnya, indikator sisa kertas (peringatan jika kurang dari 20%), dan formulir laporan perbaikan berkala (catatan + unggah foto).

### C. Portal Admin Kantor (Filament `/admin`)

* **Manajemen Infrastruktur:** CRUD Bandara (`airports`), Terminal & Gate (`airport_gates`), serta Rute Destinasi (`routes`).
* **Manajemen Kiosk:** Registrasi mesin baru, *generate/rotate* `api_token` perangkat (hanya tampil sekali saat dibuat), pemantauan *heartbeat* real-time, dan kontrol jarak jauh status *maintenance*.
* **Manajemen Mitra PO:** Registrasi PO bus, konfigurasi komisi (*percentage* atau *flat fee*), dan detail rekening pencairan.
* **Transaksi & Settlement:** Log seluruh transaksi (`locked`, `paid`, `printed`, `expired`, `cancelled`), filter per bandara/PO/tanggal, serta fitur *generate* laporan *settlement* periodik dengan unggah bukti transfer.

### D. Portal Mitra PO (Filament `/mitra`)

* **Manajemen Armada & Layanan:** CRUD Kelas Bus (`bus_classes`), konfigurasi tata letak kursi, kapasitas standar, dan tarif bagasi ekstra.
* **Manajemen Jadwal & Kuota:** CRUD Jadwal Keberangkatan (`schedules`) dengan alokasi kuota khusus kiosk (`total_quota`) dan harga tiket.
* **Live Manifest Penumpang:** Daftar penumpang berstatus `paid` atau `printed` per jadwal keberangkatan untuk verifikasi kru di *gate* (mendukung ekspor CSV/PDF).
* **Keuangan Mitra:** Ringkasan pendapatan kotor, potongan *platform fee*, nilai bersih (`net_po_amount`), dan status pencairan *settlement*.

---

## 4. Kebutuhan Non-Fungsional & Mitigasi Risiko

| Aspek | Ketentuan Teknis MVP |
| --- | --- |
| **Anti Race Condition** | Pengurangan `available_quota` wajib menggunakan `DB::transaction()` + pessimistic row lock (`lockForUpdate()`) pada baris `schedules`. |
| **Auto-Release Kuota** | Laravel Scheduler menjalankan command `bookings:release-expired` setiap 1 menit untuk mengubah status `locked` yang melewati `lock_expires_at` menjadi `expired` dan mengembalikan kuota kursi. |
| **Idempotency Pembayaran** | Endpoint `/bookings/{code}/confirm` wajib menerima header `Idempotency-Key`. Request duplikat akibat *retry* jaringan mengembalikan hasil sukses yang sama tanpa menggandakan catatan transaksi. |
| **Keamanan Perangkat** | Token mesin kiosk disimpan di database dalam bentuk hash `SHA-256` (`api_token_hash`), diverifikasi bersama `X-Kiosk-Code` di setiap request. |
| **Estimasi Kertas Thermal** | Setiap pemanggilan endpoint `/printed` mengurangi estimasi sisa kertas (default 0.5% per tiket atau sesuai konfigurasi panjang roll). Status otomatis berubah menjadi `low_paper` jika sisa kurang dari 20%. |
| **Performa API** | Waktu respons target kurang dari 300ms untuk `/bootstrap` dan `/schedules` (gunakan indexing pada `schedule_id`, `airport_id`, `departure_time`, dan `lock_expires_at`). |

---

## 5. Kriteria Penerimaan MVP (*Acceptance Criteria*)

1. Penumpang mampu menyelesaikan pembelian dari *Welcome Screen* hingga cetak tiket dalam waktu kurang dari 90 detik tanpa hambatan tata letak di layar 4:5 maupun 9:16.
2. Dua transaksi bersamaan yang memperebutkan 1 kursi terakhir pada jadwal yang sama hanya meloloskan 1 transaksi; transaksi kedua menerima HTTP `409 Conflict`.
3. Admin Lokal bandara A tidak dapat melihat atau mengubah data kiosk maupun transaksi milik bandara B; Mitra PO X tidak dapat mengakses jadwal atau *manifest* milik PO Y.
4. Perubahan `display_config` oleh teknisi di kiosk langsung tersinkron ke database server dan bertahan setelah aplikasi kiosk di-*restart*.
