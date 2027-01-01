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
define('TEACHER_EMAIL_ENV', 'production'); // mock hanya development|test|local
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
6. Uji satu mailbox percobaan: buat → login webmail dengan password yang
   ditentukan pengajar (tanpa paksaan ganti password lagi) →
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

## Konsistensi operasi & rekonsiliasi

- Setiap operasi provider (create/reset/suspend/reactivate) diklaim atomik
  dengan `operation_id` UUID + status perantara (`provisioning`, `resetting`,
  `suspending`, `reactivating`) **sebelum** API dipanggil. Operasi kedua
  ditolak selama klaim berjalan; finalisasi hanya oleh `operation_id` yang
  sama. Klaim berlaku 10 menit.
- Hasil API sukses dicatat (`operation_status=api_succeeded` +
  `operation_api_succeeded=1` + ID/status hasil) sebelum finalisasi lokal,
  dan hasil pencatatan itu **diperiksa**: bila `markApiSucceeded()` gagal,
  finalisasi tidak dilanjutkan; record masuk `needs_reconciliation`
  (`api_result_record_failed`). Bila API sukses tetapi simpan lokal gagal,
  record juga masuk `needs_reconciliation` dengan `operation_id` dan error
  aman; mailbox tidak dibuat ulang. Kegagalan berbentuk
  `mysqli_sql_exception` (mode STRICT) pada pencatatan hasil, finalisasi,
  maupun penandaan hasil tidak pasti diperlakukan sama seperti hasil
  `false`: ditangkap, record dimasukkan `needs_reconciliation` sebisa
  mungkin beserta bukti API sukses, dan bila database benar-benar tidak
  bisa ditulis pengguna menerima error aman yang menyebut `operation_id`
  dan melarang pengulangan — bukan exception bocor dengan status
  tertinggal operasi berjalan tanpa penjelasan.
- Timeout/koneksi putus **sesudah** request mutasi terkirim dan HTTP 5xx
  pada mutasi adalah hasil tidak pasti (`outcome_unknown`): operasi
  mungkin sudah berhasil di provider. Record masuk
  `needs_reconciliation`, tidak difinalisasi gagal dan tidak boleh diulang
  sebelum rekonsiliasi admin. Kegagalan sebelum request terkirim
  (DNS/connect gagal) dan penolakan pasti provider (mis. kebijakan
  password) tetap kegagalan pasti ke status pemulihan. Untuk reset yang
  hasilnya tidak diketahui, rekonsiliasi mengembalikan pengajar ke
  menunggu password baru; untuk create, adopsi mailbox yang ditemukan
  tetap butuh konfirmasi manual admin.
- Rekonsiliasi admin (halaman **Email Pengajar** → tombol **Rekonsiliasi**)
  memeriksa provider lewat `findMailboxByEmail`, mencocokkan email, ID
  provider, dan status suspended, lalu memfinalisasi lokal:
  - create ditemukan cocok → `active`; tidak ditemukan → `provisioning_failed`
    (aman dicoba lagi pengajar);
  - suspend/reaktivasi mengikuti status provider sebenarnya;
  - reset tidak dapat diverifikasi dari provider: bila API tercatat sukses
    → `active`; bila hasil tidak diketahui → kembali menunggu password baru
    dari pengajar;
  - konflik identitas (ID berbeda, atau mailbox ada tanpa hasil operasi)
    tetap diblokir. Adopsi mailbox konflik hanya dengan centang konfirmasi
    verifikasi manual admin dan tercatat di audit log.
- Klaim kedaluwarsa tidak diambil alih operasi normal; hanya rekonsiliasi
  admin yang boleh mengambil alih, dengan audit.
- Rekonsiliasi sendiri diklaim atomik untuk satu admin: `operation_id`
  dirotasi ke lease baru (`operation_status=reconciling`, 10 menit).
  Admin kedua yang membaca record yang sama atau membaca sesudah klaim
  ditolak; finalisasi hanya oleh pemilik lease. Lease yang dilepas tanpa
  finalisasi (pemeriksaan provider gagal/konflik) kembali ke
  `needs_reconciliation` dan langsung dapat diklaim ulang; lease
  kedaluwarsa juga dapat diklaim ulang.
- Reset password hanya dapat disetujui admin bila pengajar benar-benar
  meminta (`reset_requested_at/by` terisi pemilik mailbox). Admin tidak
  dapat memulai reset sepihak; penolakan/pembatalan membersihkan flag.
- Role pemilik dibaca ulang dari DB pada approve, provisioning, reset, dan
  reaktivasi: role pengajar yang dicabut memblokir operasi tersebut.
  Suspend tetap boleh untuk menonaktifkan mailbox mantan pengajar.
- Satu slot pengajuan/mailbox non-final per pengajar ditegakkan unique
  index `active_slot` di database, bukan hanya pemeriksaan aplikasi.
- Provider `mock` gagal tertutup di `TEACHER_EMAIL_ENV=production|staging`;
  mock hanya untuk `development|test|local`.

## Deployment gate — WAJIB sebelum `TEACHER_EMAIL_ENABLED=true`

Fitur **tidak boleh diaktifkan** sebelum semua butir berikut terbukti.
Butir bertanda NOT RUN memblokir aktivasi.

- [ ] PR direview dan disetujui user (+ auditor yang ditunjuk); merge hanya
      atas persetujuan eksplisit.
- [ ] Tipe `users.id` produksi terverifikasi dan migration disesuaikan;
      migration dijalankan di staging lalu produksi dengan backup + rollback
      plan tercatat.
- [ ] Service account Google khusus fitur dibuat; Admin SDK API aktif;
      domain-wide delegation scope
      `https://www.googleapis.com/auth/admin.directory.user` terdaftar;
      JSON key di luar webroot, permission maks 640 tanpa akses other,
      tidak masuk Git/log; prosedur rotasi key tertulis.
- [ ] Organizational unit `/Pengajar` dibuat (atau keputusan tertulis tidak
      memakai OU) dan `GOOGLE_WORKSPACE_ORG_UNIT` diisi sesuai.
- [ ] `TEACHER_EMAIL_ENV=production`, `TEACHER_EMAIL_PROVIDER=google`
      (mock tertolak otomatis di production), flag tetap `false` sampai
      pilot lulus.
- [ ] Tes otomatis lulus dan tercatat: unit, integrasi disposable
      (termasuk race klaim operasi, race pengajuan ganda, reset tanpa
      permintaan ditolak, role revocation, perlindungan DB pengujian,
      API sukses + simpan lokal gagal → rekonsiliasi, klaim kedaluwarsa,
      timeout hasil tak pasti, markApiSucceeded gagal, race dua admin
      rekonsiliasi),
      `php -l`, simulasi browser UI pengajar/admin.
- [ ] **Uji mailbox Google sungguhan pada akun pilot — NOT RUN, memblokir
      aktivasi.** Wajib dibuktikan berurutan pada satu akun pilot:
      buat mailbox lewat aplikasi → login webmail dengan password pilihan
      pengajar tanpa paksaan ganti password lagi → aktifkan verifikasi dua langkah → kirim email keluar
      → terima email dari luar → SPF/DKIM/DMARC PASS → reset password
      lewat aplikasi (pengajar meminta, admin menyetujui) → suspend dan
      login ditolak → reaktivasi dan login berhasil → tutup mailbox pilot
      manual sesuai prosedur retensi.
- [ ] Penanggung jawab operasional ditetapkan tertulis: persetujuan
      pengajuan/reset, rekonsiliasi, suspend/retensi, rotasi secret API.
- [ ] Rollback siap: `TEACHER_EMAIL_ENABLED=false` menutup pengajuan baru
      seketika; mailbox Google yang sudah terbuat dikelola manual di Admin
      Console; tabel boleh dibiarkan.
- [ ] Pilot terbatas pengajar tepercaya sesudah gate di atas, pantau error
      provisioning/rekonsiliasi, baru pembukaan umum.
