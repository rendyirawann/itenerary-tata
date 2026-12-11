# Database — Itenerary Tata

PostgreSQL (produksi & lokal), SQLite in-memory untuk test. Semua uang disimpan sebagai **bilangan bulat rupiah** (tanpa desimal). Primary key domain trip memakai **ULID**, user memakai **UUID**.

## ERD

```mermaid
erDiagram
    users ||--o{ trips : "memiliki (owner)"
    users }o--o{ trips : "teman trip (trip_user)"
    trips ||--|{ trip_days : "punya"
    trip_days ||--o{ activities : "berisi"
    trips ||--o{ activities : "denormalisasi trip_id"
    trips ||--o{ expenses : "punya"
    activities |o--o{ expenses : "dicatat untuk"
    users ||--o{ notifications : "menerima"
    users ||--o{ push_subscriptions : "perangkat"

    users {
        uuid id PK
        string name
        string username UK
        string email UK
        string password
        bool is_active
        timestamp banned_at
    }
    trips {
        ulid id PK
        uuid user_id FK
        string title
        string destination
        string cover_emoji
        date start_date
        date end_date
        string timezone "mis. Asia/Makassar (WITA)"
        bigint budget "rupiah"
        text notes
    }
    trip_user {
        ulid trip_id FK
        uuid user_id FK
    }
    trip_days {
        ulid id PK
        ulid trip_id FK
        int position "Day 1, 2, ..."
        string title
        text notes
    }
    activities {
        ulid id PK
        ulid trip_id FK
        ulid trip_day_id FK
        string title
        string category "enum ActivityCategory"
        time start_time
        time end_time
        string from_name
        decimal from_lat
        decimal from_lng
        string to_name
        decimal to_lat
        decimal to_lng
        bigint estimated_cost "rupiah"
        bool is_done
        smallint reminder_minutes "enum ReminderOffset"
        timestamp remind_at "zona aplikasi"
        timestamp reminded_at
        int position
    }
    expenses {
        ulid id PK
        ulid trip_id FK
        ulid activity_id FK "nullable = pengeluaran umum"
        string title
        string category "enum ExpenseCategory"
        bigint amount "rupiah"
    }
    notifications {
        uuid id PK
        string notifiable_type
        uuid notifiable_id
        json data
        timestamp read_at
    }
    push_subscriptions {
        bigint id PK
        string subscribable_type
        uuid subscribable_id
        string endpoint UK
        string public_key
        string auth_token
    }
```

## Tabel domain trip

| Tabel | Isi | Catatan |
|---|---|---|
| `trips` | Perjalanan | `timezone` per trip agar pengingat WITA/WIT tepat. Hapus trip → hari, kegiatan, pengeluaran ikut terhapus (cascade). |
| `trip_user` | Teman trip | Unik `(trip_id, user_id)`. Pemilik tidak dicatat di sini. |
| `trip_days` | Day 1, Day 2, … | Tanggal **tidak disimpan**: dihitung `start_date + position - 1`, jadi menggeser tanggal trip otomatis menggeser semua hari. |
| `activities` | Kegiatan per hari | Lokasi dari/ke boleh manual (hanya nama) atau dari peta (dengan koordinat & place_id). `remind_at` dihitung dari tanggal hari + `start_time` di zona trip − `reminder_minutes`. Indeks `(remind_at, reminded_at)` untuk scheduler. |
| `expenses` | Catatan uang keluar | `activity_id` NULL = pengeluaran umum trip. |
| `notifications` | Riwayat pengingat (lonceng) | Tabel notifikasi bawaan Laravel dengan morph UUID. |
| `push_subscriptions` | Perangkat Web Push | Satu endpoint per perangkat/browser. |

## Tabel bawaan template

`users`, `password_reset_tokens`, `sessions`, `cache`, `jobs`, `failed_jobs`, tabel Spatie Permission (`roles`, `permissions`, `model_has_*`, `role_has_permissions`), `activity_log`, dan `settings` (pengaturan panel admin).

## Enum (PHP, disimpan sebagai string/int)

- `ActivityCategory`: sightseeing, food, transport, stay, shopping, activity, other.
- `ExpenseCategory`: food, transport, ticket, stay, shopping, other.
- `ReminderOffset` (menit): 0, 5, 10, 15, 30, 60, 120, 1440.

## Perintah

```bash
php artisan migrate --force                       # buat/ubah tabel
php artisan db:seed --force                       # role + akun Superadmin (idempoten)
php artisan db:seed --class=SampleTripSeeder      # contoh trip (opsional)
php artisan migrate --pretend                     # lihat SQL tanpa menjalankan
```
