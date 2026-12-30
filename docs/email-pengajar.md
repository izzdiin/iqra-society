# Email Resmi Pengajar IQRA Society

Alur: **pengajar mengajukan username → super administrator menyetujui/menolak →
pengajar menentukan password awal → backend membuat mailbox di provider**.
Password mailbox tidak disimpan di database IQRA dan tidak terlihat admin.

- Halaman pengajar: `html/pengajar/email.php` (menu **Email Resmi**)
- Halaman admin: `html/admin/teacher_emails.php` (menu **Email Pengajar**, khusus super administrator)
- Library: `html/includes/teacher_email/`
- Migration: `migrations/2026_12_30_teacher_email_accounts.sql`
- Tes unit: `php tests/teacher_email_test.php`

## Konfigurasi (config.php)

Bawaan aman: fitur mati, provider mock (tidak membuat mailbox sungguhan).

```php
define('TEACHER_EMAIL_ENABLED', false);
define('TEACHER_EMAIL_PROVIDER', 'mock'); // mock|google
define('TEACHER_EMAIL_DOMAIN', 'iqrasociety.id');
define('GOOGLE_WORKSPACE_ADMIN_EMAIL', 'admin@iqrasociety.id');
define('GOOGLE_WORKSPACE_SERVICE_ACCOUNT_KEY_PATH', ''); // di luar webroot
define('GOOGLE_WORKSPACE_ORG_UNIT', ''); // mis. /Pengajar
```

`TEACHER_EMAIL_ENABLED=false` menutup pengajuan baru; mailbox yang sudah aktif
tetap ditampilkan ke pengajar dan antrean tetap terlihat admin.

## Mengaktifkan provider Google (belum dilakukan)

1. Google Cloud project: aktifkan **Admin SDK API**.
2. Buat service account khusus fitur ini, buat JSON key, simpan **di luar
   webroot** dengan permission ketat (hanya user proses PHP yang membaca).
   Key tidak masuk Git, database, atau log.
3. Di Google Admin Console → Security → API controls → Domain-wide
   delegation: daftarkan client ID service account dengan scope
   `https://www.googleapis.com/auth/admin.directory.user`.
4. (Opsional) Buat organizational unit `/Pengajar`, isi
   `GOOGLE_WORKSPACE_ORG_UNIT`.
5. Jalankan migration di database target (verifikasi tipe `users.id` dulu).
6. Uji satu mailbox percobaan: buat → login webmail → ganti password →
   aktifkan verifikasi dua langkah → kirim/terima → reset via aplikasi →
   suspend (login ditolak) → aktifkan lagi → tutup manual.
7. Baru set `TEACHER_EMAIL_PROVIDER='google'` dan
   `TEACHER_EMAIL_ENABLED=true`, mulai pilot pengajar terbatas.

Rotasi key: buat key baru, ganti file, uji satu operasi, hapus key lama di
Google Cloud. Bila key diduga bocor: hapus key di Google Cloud segera,
cabut delegasi, lalu buat ulang.

## Operasional

- Persetujuan, penolakan, reset, suspend, dan pengaktifan kembali hanya oleh
  super administrator; semua tercatat di `activity_logs` modul `teacher_email`.
- Reset password berbantuan admin: pengajar mengajukan → admin memastikan
  identitas dan menyetujui → pengajar menentukan password baru sendiri.
  Admin tidak membuatkan password sementara.
- Pengajar berhenti/role dicabut: mailbox **tidak** dihapus otomatis.
  Halaman admin menandai record yang pemiliknya bukan pengajar lagi;
  tindakan bawaan adalah suspend, penghapusan hanya manual setelah masa
  retensi dan persetujuan eksplisit.
- Alamat yang pernah dipakai tidak didaur ulang ke orang lain; pengajuan
  ulang alamat yang ditolak/dibatalkan hanya bisa oleh pemilik yang sama.
- Status `provisioning_failed` dengan kode `provider_account_conflict`
  berarti alamat sudah ada di provider dan perlu pemeriksaan manual admin
  sebelum dihubungkan ke record.

## Rollback

1. Set `TEACHER_EMAIL_ENABLED=false` (pengajuan baru tertutup seketika).
2. Revert commit fitur / hapus menu; mailbox yang sudah terbuat di Google
   tetap ada dan dikelola manual di Admin Console.
3. Tabel `teacher_email_accounts` boleh dibiarkan; `DROP TABLE` hanya bila
   fitur dibatalkan permanen dan data tidak diperlukan lagi.
