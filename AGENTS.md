<laravel-boost-guidelines>
# Laravel Application

This repository contains a Laravel application. Complete the following setup before working on the user's request.

## Prerequisites

Verify that PHP and Composer are available:

```sh
php -v
composer -V
```

If either command is unavailable, detect the user's operating system and install the prerequisites with the appropriate command:

macOS:

```sh
/bin/bash -c "$(curl -fsSL https://php.new/install/mac/8.5)"
```

Windows PowerShell:

```powershell
Set-ExecutionPolicy Bypass -Scope Process -Force; [System.Net.ServicePointManager]::SecurityProtocol = [System.Net.ServicePointManager]::SecurityProtocol -bor 3072; iex ((New-Object System.Net.WebClient).DownloadString('https://php.new/install/windows/8.5'))
```

Linux:

```sh
/bin/bash -c "$(curl -fsSL https://php.new/install/linux/8.5)"
```

After installation, ask the user to restart their terminal. If the agent needs the restarted shell to continue, ask the user to reopen their terminal and rerun their original prompt.

## Agent Setup

Install Laravel Boost from the application root before making application changes:

```sh
composer require laravel/boost --dev
php artisan boost:install
```

Boost replaces these bootstrap instructions with guidelines tailored to the application. After installation, read `AGENTS.md` again and continue with the user's original request using the generated guidelines.
</laravel-boost-guidelines>


# Prompt: Implementasi Custom Page TransactionWorkflow – Filament 5

Saya sedang mengembangkan aplikasi Digimone (sistem ERP keuangan LAZ/ZISWAF) menggunakan:

- Laravel 13
- Filament 5
- PHP 8.3
- PostgreSQL
- Eloquent ORM

## 1. Kondisi aplikasi saat ini

Saya sudah memiliki beberapa halaman/menu:

1. **Receipt**
   - Digunakan untuk input, edit, dan melihat daftar transaksi penerimaan.
   - Menggunakan ReceiptResource.

2. **Reconciliation**
   - Digunakan untuk mengelola batch rekonsiliasi bank.
   - Memiliki proses matching antara transaksi Receipt dan mutasi bank (`account_transactions`).
   - Menggunakan tabel `reconciliations`, `reconciliation_matches`, dan `reconciliation_logs`.

3. **Verification**
   - Digunakan untuk melihat antrean dan histori verifikasi transaksi.
   - Menggunakan tabel `transaction_verifications`.
   - Data transaksi menggunakan relasi polymorphic.

**PENTING:** Jangan membuat ulang ketiga halaman tersebut. Jangan mengganti struktur database yang sudah ada tanpa terlebih dahulu memeriksa implementasinya.

## 2. Tujuan implementasi

Buat satu Custom Filament Page bernama:

`TransactionWorkflow`

Halaman ini menjadi pusat pengerjaan workflow transaksi.

Pengguna dapat membuka halaman ini dari:
- ReceiptResource.
- Reconciliation Page.
- Verification Page.
- Nantinya Approval Page.

Semua halaman tersebut harus mengarahkan ke satu halaman TransactionWorkflow yang sama.

Gunakan parameter URL untuk menentukan jenis model dan ID transaksi.

Contoh URL:

`/admin/transaction-workflow?type=receipt&record={uuid}`

Sesuaikan prefix URL dengan konfigurasi panel Filament yang sudah ada.

## 3. Prinsip arsitektur

Pisahkan tanggung jawab berikut:

- Resource/Page: hanya menangani tampilan dan interaksi pengguna.
- Workflow Service: mengatur urutan dan aturan proses bisnis.
- Shared Service: menjalankan proses umum seperti verifikasi, matching, approval, cancellation, dan posting jurnal.
- Model: mengelola relasi dan akses data.

Jangan meletakkan logika akuntansi dan perubahan status transaksi secara langsung di Filament Action.

Gunakan service yang sudah tersedia jika implementasinya sudah ada. Jangan membuat service duplikat.

## 4. Resolusi transaksi

TransactionWorkflow harus dapat menerima parameter:

- `type`: jenis transaksi, untuk versi pertama `receipt`.
- `record`: UUID transaksi.

Buat mekanisme resolver untuk mendapatkan model berdasarkan tipe transaksi.

Contoh:

`receipt` → `Receipt::class`

Gunakan MorphMap atau mapping eksplisit yang aman. Jangan menggunakan `request('type')` secara langsung untuk menentukan class model tanpa whitelist.

Validasi:
- Tipe transaksi harus terdaftar.
- Record harus ditemukan.
- Pengguna harus memiliki permission untuk melihat transaksi.
- Jangan mengizinkan pengguna mengakses transaksi milik entitas/branch yang tidak berhak diaksesnya.

Gunakan route parameter atau query parameter yang konsisten dengan pola routing Filament 5.

## 5. Tampilan TransactionWorkflow

Buat tampilan halaman dengan beberapa bagian.

### A. Informasi transaksi

Tampilkan:
- Nomor Receipt.
- Tanggal transaksi.
- Donatur.
- Nominal.
- Metode pembayaran.
- Rekening kas/bank.
- Fund.
- Program.
- Status transaksi.
- Dibuat oleh.
- Tanggal dibuat.

Sesuaikan nama atribut dengan model dan database yang benar-benar tersedia.

### B. Timeline workflow

Tampilkan tahapan transaksi:

1. Input Receipt.
2. Rekonsiliasi (hanya untuk transaksi bank).
3. Verifikasi.
4. Persetujuan.
5. Posting Jurnal.

Timeline harus menampilkan status aktual dari database, bukan status simulasi.

Contoh:
- Selesai.
- Menunggu proses.
- Sedang diproses.
- Dikembalikan.
- Ditolak.
- Dibatalkan.

Untuk Receipt tunai, tahap rekonsiliasi bank dilewati dan diganti dengan pemeriksaan/serah terima kas sesuai implementasi yang tersedia.

### C. Riwayat aktivitas

Tampilkan histori:
- Input dan perubahan data transaksi.
- Riwayat matching.
- Riwayat verifikasi.
- Riwayat persetujuan.
- Riwayat posting jurnal.
- Pembatalan jika ada.

Gunakan tabel log yang sudah tersedia. Jangan membuat tabel histori baru apabila data sudah tersedia di tabel existing.

Urutkan histori berdasarkan waktu dan tampilkan aktor serta keterangannya.

## 6. Action berdasarkan status transaksi

Action harus muncul secara dinamis berdasarkan status transaksi, permission pengguna, dan tahapan workflow.

Contoh alur Receipt bank:

| Status | Action |
|---|---|
| draft | Edit / Ajukan |
| pending_reconciliation | Lihat Rekonsiliasi |
| matched | Buka Verifikasi |
| pending_verification | Verifikasi / Kembalikan |
| verified | Ajukan Persetujuan |
| pending_approval | Setujui / Tolak |
| approved | Posting Jurnal |
| posted | Lihat Jurnal |

Sesuaikan status dengan enum atau implementasi aktual yang sudah ada. Jangan membuat status baru hanya untuk mengikuti contoh ini.

Untuk Receipt tunai, jangan mewajibkan matching mutasi bank.

### Action Ajukan

- Validasi kelengkapan transaksi.
- Pastikan dokumen wajib tersedia.
- Pastikan alokasi dana benar.
- Pastikan tahap sebelumnya selesai.
- Panggil ReceiptWorkflowService.
- Simpan log perubahan status.

### Action Verifikasi

- Tampilkan checklist pemeriksaan.
- Verifikator dapat mengisi hasil checklist dan catatan.
- Verifikator dapat memilih Verifikasi atau Kembalikan.
- Simpan setiap percobaan verifikasi sebagai histori baru.
- Jangan mengubah data input asli secara langsung dari proses verifikasi.

### Action Persetujuan

- Manager dapat menyetujui atau menolak.
- Penolakan wajib memiliki alasan.
- Simpan aktor, waktu, dan alasan keputusan.
- Jika ditolak, kembalikan transaksi ke tahap yang sesuai berdasarkan kebijakan workflow.

### Action Posting Jurnal

- Hanya tersedia jika transaksi sudah disetujui.
- Gunakan ReceiptJournalBuilder untuk membangun jurnal.
- Gunakan JournalPostingService untuk validasi dan posting.
- Pastikan debit = kredit.
- Cegah posting jurnal ganda.
- Setelah posted, transaksi tidak boleh diedit langsung.

Jangan mengasumsikan bahwa approve otomatis berarti posting jurnal. Pisahkan keduanya kecuali implementasi bisnis yang sudah ada memang menetapkan sebaliknya.

## 7. Integrasi dengan halaman yang sudah ada

### ReceiptResource

Tambahkan action:

`Buka Workflow`

Action tersebut membuka TransactionWorkflow dengan parameter:
- type = receipt
- record = UUID Receipt

Jangan menambahkan action verifikasi, approval, atau posting langsung di tabel Receipt.

### Verification Page

Pada setiap baris antrean verifikasi, tambahkan action:

`Buka Workflow`

Action membuka TransactionWorkflow berdasarkan model polymorphic dari `transaction_verifications`.

Pastikan transaksi yang dibuka memang sesuai dengan record verifikasi yang dipilih.

### Reconciliation Page

Pada detail matching atau transaksi yang cocok, tambahkan action:

`Buka Workflow`

Action membuka TransactionWorkflow berdasarkan transaksi sumber yang terkait dengan reconciliation match.

Jangan mengarahkan workflow ke model `AccountTransaction`, karena yang sedang diproses adalah transaksi sumber, misalnya Receipt.

## 8. Service layer

Periksa service yang sudah ada terlebih dahulu.

Jika belum ada, struktur yang diharapkan:

`app/Services/Workflows/ReceiptWorkflowService.php`

`app/Services/Shared/TransactionVerificationService.php`

`app/Services/Shared/TransactionApprovalService.php`

`app/Services/Shared/ReconciliationService.php`

`app/Services/Shared/JournalPostingService.php`

ReceiptWorkflowService bertanggung jawab mengatur alur Receipt, sedangkan shared service menjalankan mekanisme umum.

Contoh method yang diharapkan pada ReceiptWorkflowService:

- submit()
- afterMatching()
- verify()
- submitApproval()
- approve()
- reject()
- post()

Nama method boleh menyesuaikan implementasi yang sudah ada.

Semua perubahan status dan operasi keuangan harus menggunakan database transaction, validasi state transition, serta locking yang diperlukan untuk mencegah double processing.

## 9. Keamanan dan permission

Gunakan Laravel Policy dan permission Filament Shield yang sudah digunakan aplikasi.

Pisahkan permission:
- receipt.view
- receipt.submit
- receipt.verify
- receipt.approve
- receipt.post

Sesuaikan naming permission dengan konvensi aplikasi.

Jangan hanya menyembunyikan tombol di UI. Setiap service harus tetap memvalidasi otorisasi dan status transaksi.

## 10. Ketentuan implementasi

Sebelum menulis kode:

1. Periksa struktur folder dan namespace Filament yang digunakan.
2. Periksa ReceiptResource.
3. Periksa Reconciliation Page.
4. Periksa Verification Page.
5. Periksa model dan relasinya.
6. Periksa enum/status transaksi.
7. Periksa migration dan service yang sudah ada.
8. Periksa konfigurasi panel Filament 5.

Jangan mengasumsikan nama kolom, relasi, status, atau method yang belum tentu ada.

Jika terdapat perbedaan antara contoh prompt ini dan implementasi aktual, prioritaskan struktur aplikasi yang sudah ada.

## 11. Output yang saya harapkan

Kerjakan secara bertahap:

**Tahap 1:** Analisis struktur aplikasi dan berikan daftar file yang perlu dibuat atau diubah.

**Tahap 2:** Implementasikan Custom Page TransactionWorkflow, resolver model, dan tampilan informasi transaksi.

**Tahap 3:** Implementasikan timeline serta histori workflow.

**Tahap 4:** Implementasikan action berdasarkan status dan permission.

**Tahap 5:** Integrasikan tombol Buka Workflow pada ReceiptResource, Verification Page, dan Reconciliation Page.

**Tahap 6:** Implementasikan atau hubungkan service workflow yang belum tersedia.

**Tahap 7:** Berikan pengujian untuk setiap transisi status, hak akses, dan pencegahan double posting.

Berikan kode lengkap untuk setiap file yang dibuat atau diubah, termasuk namespace dan lokasi file.

Jangan langsung mengubah banyak bagian aplikasi sekaligus. Selesaikan dan validasi setiap tahap sebelum melanjutkan.

Fokus implementasi pertama hanya untuk Receipt. Namun, desain TransactionWorkflow harus memungkinkan penambahan jenis transaksi lain seperti OperationalTransaction, CashAdvanceDisbursement, dan CashBankTransfer tanpa membuat Custom Page baru untuk masing-masing jenis transaksi.