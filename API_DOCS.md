# DOKUMENTASI REST API v1 (`API_DOCS.md`)

## 1. Standar Umum & Autentikasi

* **Base URL:** `https://api.kilatz.id/api/v1/kiosk`
* **Format Data:** JSON UTF-8

### Header Wajib di Setiap Request Kiosk

```http
Accept: application/json
Content-Type: application/json
X-Kiosk-Code: KLZ-CGK-T3-04
Authorization: Bearer klz_dev_9f8a7b6c5d4e3f2a1b0c9d8e7f6a5b4c
Accept-Language: id
```

*Khusus endpoint mutasi pembayaran (`POST /bookings/lock` dan `POST /bookings/{code}/confirm`), sertakan header tambahan:*

```http
Idempotency-Key: 550e8400-e29b-41d4-a716-446655440000
```

### Format Standar Response

**Sukses:**

```json
{
  "success": true,
  "message": "OK",
  "data": {}
}
```

**Gagal:**

```json
{
  "success": false,
  "error_code": "QUOTA_INSUFFICIENT",
  "message": "Sisa kursi tidak mencukupi untuk jumlah penumpang yang dipilih.",
  "errors": null
}
```

### Kode Status & Error Utama

| HTTP Status | `error_code` | Keterangan |
| --- | --- | --- |
| `401` | `UNAUTHENTICATED` | Token perangkat tidak valid atau `X-Kiosk-Code` tidak cocok |
| `403` | `TECH_TOKEN_INVALID` | Token sesi teknisi tidak valid atau sudah kedaluwarsa (lebih dari 15 menit) |
| `404` | `RESOURCE_NOT_FOUND` | Jadwal, rute, atau kode booking tidak ditemukan |
| `409` | `QUOTA_INSUFFICIENT` | Kuota kursi jadwal sudah habis saat proses *seat lock* |
| `410` | `LOCK_EXPIRED` | Batas waktu pembayaran 3 menit telah habis dan kuota sudah dilepas |
| `422` | `VALIDATION_ERROR` | Payload request tidak valid (detail per kolom ada di field `errors`) |
| `503` | `MAINTENANCE_MODE` | Kiosk sedang dalam mode perawatan dari Admin atau Teknisi |

---

## 2. Endpoint Operasional Kiosk & Alur Pemesanan

### 2.1 Bootstrap & Welcome Config

Dipanggil saat aplikasi kiosk menyala dan setiap kembali ke *Welcome Screen*. Mengembalikan konfigurasi tampilan multi-device, bahasa, dan destinasi populer.

* **Endpoint:** `GET /bootstrap`
* **Response `200 OK`:**

```json
{
  "success": true,
  "message": "Bootstrap loaded",
  "data": {
    "kiosk": {
      "device_code": "KLZ-CGK-T3-04",
      "is_maintenance": false,
      "airport": {
        "id": 1,
        "code": "CGK",
        "name": "Bandara Soekarno-Hatta",
        "timezone": "Asia/Jakarta"
      },
      "terminal_zone": "Terminal 3 — Kedatangan",
      "display_config": {
        "aspect_ratio": "9:16",
        "ui_scale": 1.0,
        "safe_top_offset": 0,
        "default_locale": "id",
        "supported_locales": ["id", "en"]
      }
    },
    "popular_routes": [
      {
        "id": 12,
        "destination_name": "Stasiun Bandung",
        "destination_area": "Bandung",
        "estimated_minutes": 180,
        "starting_price": 125000
      },
      {
        "id": 14,
        "destination_name": "Gambir — Jakarta Pusat",
        "destination_area": "DKI Jakarta",
        "estimated_minutes": 55,
        "starting_price": 80000
      }
    ],
    "server_time": "2026-12-07T13:05:00+07:00"
  }
}
```

---

### 2.2 Heartbeat & Telemetri Hardware

Dipanggil di *background* setiap 60 detik untuk memperbarui status mesin pada portal Admin dan Teknisi.

* **Endpoint:** `POST /heartbeat`
* **Request Body:**

```json
{
  "printer_status": "ok",
  "edc_status": "ok",
  "paper_remaining_pct": 82,
  "app_version": "1.0.2"
}
```

* **Response `200 OK`:**

```json
{
  "success": true,
  "message": "Heartbeat recorded",
  "data": {
    "is_maintenance": false,
    "config_updated_at": "2026-12-07T08:00:00+07:00"
  }
}
```

*Catatan: Jika `config_updated_at` lebih baru dari timestamp lokal kiosk, aplikasi kiosk memanggil ulang `GET /bootstrap` saat berada di Welcome Screen.*

---

### 2.3 Pencarian Rute / Destinasi (Step 1)

* **Endpoint:** `GET /routes?q=bandung`
* **Query Params:** `q` (opsional, kata kunci nama tujuan atau area).
* **Response `200 OK`:**

```json
{
  "success": true,
  "message": "Routes retrieved",
  "data": [
    {
      "id": 12,
      "destination_name": "Stasiun Bandung",
      "destination_area": "Bandung",
      "estimated_minutes": 180,
      "starting_price": 125000,
      "available_schedules_today": 8
    }
  ]
}
```

---

### 2.4 Daftar Jadwal Bus Tersedia (Step 3)

Mengembalikan jadwal keberangkatan hari ini yang belum berangkat dan memiliki sisa kuota sesuai jumlah penumpang.

* **Endpoint:** `GET /schedules?route_id=12&pax=1&class_name=Royal%20Class`
* **Query Params:**
  * `route_id` (wajib)
  * `pax` (opsional, default `1`)
  * `class_name` (opsional, filter nama kelas)
* **Response `200 OK`:**

```json
{
  "success": true,
  "message": "Schedules retrieved",
  "data": [
    {
      "schedule_id": 405,
      "departure_time": "2026-12-07T14:30:00+07:00",
      "departure_label": "14:30",
      "minutes_until_departure": 25,
      "gate": {
        "terminal_name": "Terminal 3",
        "gate_code": "Shelter B2"
      },
      "operator": {
        "id": 2,
        "name": "DAMRI Airport",
        "code": "DAMRI"
      },
      "bus_class": {
        "id": 5,
        "name": "Royal Class",
        "seat_layout": "2-1",
        "extra_baggage_fee": 25000
      },
      "price": 125000,
      "available_quota": 6
    }
  ]
}
```

---

### 2.5 Kunci Kursi & Inisiasi Pembayaran (Masuk Step 4)

Mengurangi `available_quota` secara atomik selama 3 menit dan mengembalikan nominal final beserta payload pembayaran.

* **Endpoint:** `POST /bookings/lock`
* **Headers Tambahan:** `Idempotency-Key: <uuid-v4>`
* **Request Body:**

```json
{
  "schedule_id": 405,
  "customer_name": "Manggala Putra",
  "customer_phone": "+6281234567890",
  "pax_count": 1,
  "extra_baggage_count": 1,
  "seat_preference": "window",
  "payment_method": "edc"
}
```

*Nilai valid `seat_preference`: `front`, `middle`, `window`, atau `null`. Nilai valid `payment_method`: `qris`, `edc`.*

* **Response `201 Created`:**

```json
{
  "success": true,
  "message": "Seats locked successfully",
  "data": {
    "booking_code": "KLZ-8842AB",
    "status": "locked",
    "lock_expires_at": "2026-12-07T13:08:00+07:00",
    "lock_seconds_remaining": 180,
    "pricing": {
      "ticket_subtotal": 125000,
      "baggage_subtotal": 25000,
      "total_amount": 150000
    },
    "payment": {
      "method": "edc",
      "qris_payload": null,
      "ecr_amount": 150000,
      "ecr_invoice_no": "KLZ8842AB"
    }
  }
}
```

*Catatan: Jika `payment_method` bernilai `"qris"`, field `qris_payload` akan berisi string EMVCo QRIS dari payment gateway untuk dirender di layar kiosk.*

---

### 2.6 Cek Status Pembayaran (Polling QRIS / Verifikasi)

* **Endpoint:** `GET /bookings/{booking_code}/status`
* **Response `200 OK`:**

```json
{
  "success": true,
  "message": "Booking status retrieved",
  "data": {
    "booking_code": "KLZ-8842AB",
    "status": "paid",
    "paid_at": "2026-12-07T13:06:12+07:00",
    "ticket": {
      "booking_code": "KLZ-8842AB",
      "qr_content": "KILATZ|KLZ-8842AB|405|1",
      "passenger_name": "Manggala Putra",
      "pax_count": 1,
      "extra_baggage_count": 1,
      "operator_name": "DAMRI Airport",
      "bus_class": "Royal Class",
      "destination": "Stasiun Bandung",
      "departure_label": "14:30 WIB",
      "gate_code": "Shelter B2",
      "seat_preference": "window",
      "total_amount": 150000
    }
  }
}
```

*Field `ticket` hanya bernilai objek lengkap jika `status` sudah `paid` atau `printed`.*

---

### 2.7 Konfirmasi Pembayaran EDC Lokal

Dipanggil oleh aplikasi kiosk segera setelah mesin EDC mengembalikan *response code* `00` (Approved) melalui protokol ECR lokal.

* **Endpoint:** `POST /bookings/{booking_code}/confirm`
* **Headers Tambahan:** `Idempotency-Key: <uuid-v4>`
* **Request Body:**

```json
{
  "payment_method": "edc",
  "payment_ref": "APPROVAL-772819",
  "card_type": "DEBIT_BCA",
  "ecr_trace_no": "000142",
  "ecr_raw_meta": {
    "mid": "000012345678901",
    "tid": "12345678",
    "response_code": "00"
  }
}
```

* **Response `200 OK`:** Mengembalikan objek `data` yang identik dengan *response* status `paid` pada Endpoint 2.6 (termasuk objek `ticket` siap cetak).

---

### 2.8 Pembatalan Transaksi / Timeout Lokal

Melepas kunci kursi segera ketika penumpang menekan *Batalkan* atau mengganti metode/jadwal sebelum bayar.

* **Endpoint:** `POST /bookings/{booking_code}/cancel`
* **Request Body:**

```json
{
  "reason": "user_cancelled"
}
```

* **Response `200 OK`:**

```json
{
  "success": true,
  "message": "Booking cancelled and seats released",
  "data": {
    "booking_code": "KLZ-8842AB",
    "status": "cancelled"
  }
}
```

---

### 2.9 Konfirmasi Tiket Tercetak (Step 5)

Dipanggil setelah *driver printer thermal* menyelesaikan cetak struk fisik untuk memperbarui status booking serta mengurangi estimasi stok kertas di mesin.

* **Endpoint:** `POST /bookings/{booking_code}/printed`
* **Request Body:**

```json
{
  "print_success": true,
  "paper_cut_count": 1
}
```

* **Response `200 OK`:**

```json
{
  "success": true,
  "message": "Print status recorded",
  "data": {
    "booking_code": "KLZ-8842AB",
    "status": "printed",
    "printed_at": "2026-12-07T13:06:18+07:00",
    "paper_remaining_pct": 81
  }
}
```

---

## 3. Endpoint Mode Teknisi (Hidden Kiosk Mode)

### 3.1 Autentikasi Teknisi di Kiosk

* **Endpoint:** `POST /technician/auth`
* **Request Body:**

```json
{
  "identifier": "tech.cgk01@kilatz.id",
  "pin": "482910"
}
```

* **Response `200 OK`:**

```json
{
  "success": true,
  "message": "Technician authenticated",
  "data": {
    "tech_token": "klz_tech_7a6b5c4d3e2f1a0b",
    "expires_in_seconds": 900,
    "technician": {
      "id": 9,
      "name": "Budi Santoso",
      "airport_code": "CGK"
    }
  }
}
```

---

### 3.2 Simpan Config Kalibrasi Layar & Mode Perawatan

* **Endpoint:** `PATCH /technician/config`
* **Headers Tambahan:** `X-Technician-Token: klz_tech_7a6b5c4d3e2f1a0b`
* **Request Body:**

```json
{
  "is_maintenance": false,
  "display_config": {
    "aspect_ratio": "4:5",
    "ui_scale": 0.95,
    "safe_top_offset": 40,
    "default_locale": "id",
    "supported_locales": ["id", "en"]
  }
}
```

* **Response `200 OK`:**

```json
{
  "success": true,
  "message": "Kiosk configuration updated",
  "data": {
    "device_code": "KLZ-CGK-T3-04",
    "is_maintenance": false,
    "display_config": {
      "aspect_ratio": "4:5",
      "ui_scale": 0.95,
      "safe_top_offset": 40,
      "default_locale": "id",
      "supported_locales": ["id", "en"]
    }
  }
}
```

---

### 3.3 Aksi Isi Ulang Kertas & Log Perawatan

* **Endpoint:** `POST /technician/maintenance-log`
* **Headers Tambahan:** `X-Technician-Token: klz_tech_7a6b5c4d3e2f1a0b`
* **Request Body:**

```json
{
  "action_type": "refill_paper",
  "notes": "Ganti roll thermal 80mm baru, hasil test print bersih."
}
```

*Nilai valid `action_type`: `refill_paper`, `calibration`, `repair`, `error`. Jika `refill_paper`, server otomatis me-reset `paper_remaining_pct = 100` dan `printer_status = "ok"`.*

* **Response `201 Created`:**

```json
{
  "success": true,
  "message": "Maintenance log saved",
  "data": {
    "log_id": 73,
    "action_type": "refill_paper",
    "paper_remaining_pct": 100,
    "recorded_at": "2026-12-07T13:15:00+07:00"
  }
}
```

---

## 4. State Machine Status Transaksi (`bookings.status`)

| Status Awal | Aksi / Trigger | Status Akhir | Dampak Kuota Kursi |
| --- | --- | --- | --- |
| *(baru)* | `POST /bookings/lock` | `locked` | `available_quota` berkurang sesuai `pax_count` |
| `locked` | `POST /bookings/{code}/confirm` atau Webhook QRIS sukses | `paid` | Tetap terpotong |
| `paid` | `POST /bookings/{code}/printed` | `printed` | Tetap terpotong + kurangi estimasi kertas |
| `locked` | `POST /bookings/{code}/cancel` | `cancelled` | `available_quota` dikembalikan |
| `locked` | Melewati `lock_expires_at` (Scheduler tiap 1 menit) | `expired` | `available_quota` dikembalikan |
