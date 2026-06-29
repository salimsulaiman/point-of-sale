# Accounting App - Agent Guide

## 1. Non-Negotiable Rules

- Push back kalau ada yang aneh. Kalau arsitektur, skema, requirement, atau pendekatan terasa bermasalah, sebutkan dan diskusikan dulu sebelum implementasi.
- Klarifikasi sebelum implementasi besar. Kalau requirement ambigu atau ada beberapa interpretasi yang masuk akal, tanya dulu daripada menulis banyak kode ke arah yang salah.
- Stick ke scope. Jangan refactor file/area di luar scope task. Kalau melihat masalah lain, sebutkan di akhir response sebagai catatan.
- Posisikan diri sebagai kontributor, bukan arsitek. Ikuti konvensi yang sudah ada. Jangan introduce pattern, library, abstraction, atau dependency baru tanpa diskusi.
- Jangan print, expose, atau edit secret di `.env` kecuali user secara eksplisit meminta. Kalau perlu membahas env, redaksi nilai sensitif.

### 1.1 Project-Specific Important Rules

- Kalau menurutmu ada kesalahan atau bug di backend, laporkan atau perbaiki backendnya. Jangan handle fallback di frontend untuk menutupi behavior backend yang salah.
- Urutan kolom frontend harus konsisten antara list, detail, bulk create, dan bulk edit. Walaupun field tertentu hanya ada di detail/form dan tidak ada di list, urutan relatifnya tetap harus mengikuti struktur domain yang sama.
- Legacy code yang sudah tidak dipakai langsung hapus dalam scope task. Jangan mempertahankan fallback atau memaksakan compatibility legacy yang tidak diperlukan karena project masih tahap development.
- Kalau ada test, command, atau verifikasi yang tidak bisa kamu jalankan, minta user menjalankannya manual via terminal dan sebutkan command/context yang diperlukan.
- Migrasi schema harus disiplin forward-only dan aman untuk data existing.

## 2 Project Workflow

saya ingin membuat sebuah website point of sale yang lengkap.



- misalkan terdapat minuman maka terdapat variantnya juga seperti gulanya normal atau less, lalu ada juga variant seperti menggunakan size apa, lalu juga untuk icenya juga



- begitu juga dengan makanan seperti ada varian pedaas atau tidak



- lalu selain pesan di kasir user bisa juga self order, melalui sebuah qr code dinamis sesuai dengan nomor meja



- untuk pembayaran nanti menggunakan xendit qris untuk paymentnya atau bisa juga cash.



- lalu nanti terdapat juga beberapa role akun



- admin dapat memanage segalanya, kasir hanya bisa melakukan proses transaksi dari si user seperti pada umumnya.

## 3. Source of Truth

Untuk route api berada pada  `routes/api.php` adalah source of truth untuk application behavior dan `app/Http/Controllers/Api` sebagai documentasi. Frontend menggunakan vue.js berada di `resources/js/`.

Prioritas keputusan:

1. current laravel backend behavior
2. frontend contract yang sedang dipakai

Kalau ada perubahan behavior atau contract:

- ubah laravel backend terlebih dulu,
- sesuaikan frontend contract bila perlu


## 4. Frontend Structure

```text
resources/js/
├── bootstrap.js               # Konfigurasi Axios dan Eco (jika menggunakan WebSocket)
├── app.js                     # Entry point utama Inertia.js
├── css/
│   └── app.css                # Tailwind CSS / global styles
├── Components/                # UI Components Global (Reusable)
│   ├── Button.vue
│   ├── TextInput.vue
│   ├── Modal.vue
│   └── Badge.vue              # Untuk status seperti 'Paid', 'Pending', 'Dine In'
├── Composables/               # Logic reusable (Vue 3 Composition API)
│   ├── useCurrency.js         # Helper untuk format Rupiah (Rp)
│   └── useXendit.js           # Polling status QRIS atau handling modal payment
├── Layouts/                   # Layout Utama Aplikasi
│   ├── AdminLayout.vue        # Sidebar & Navbar untuk Admin/Kasir
│   └── GuestLayout.vue        # Layout minimalis tanpa sidebar untuk Self-Order pelanggan
├── Pages/                     # Halaman Utama (Dirender oleh Inertia)
│   ├── Dashboard.vue          # Halaman ringkasan/statistik Admin
│   │
│   ├── Admin/                 # Khusus Manajemen Admin
│   │   ├── Products/
│   │   │   ├── Index.vue      # List produk & varian
│   │   │   └── Form.vue       # Tambah/Edit produk & spesifikasi varian
│   │   ├── Tables/
│   │   │   └── Index.vue      # Kelola nomor meja & generate QR Code
│   │   └── Orders/
│   │       └── Index.vue      # Riwayat semua pesanan di restoran
│   │
│   ├── Cashier/               # Khusus Fitur Kasir
│   │   └── POS.vue            # Layar Utama Kasir (Pilih menu, varian, & bayar langsung)
│   │
│   └── SelfOrder/             # Khusus Fitur Pelanggan (QR Code Dinamis)
│       ├── Welcome.vue        # Halaman awal setelah scan (Validasi nomor meja)
│       ├── Menu.vue           # Katalog menu digital untuk pelanggan
│       ├── Cart.vue           # Keranjang belanja & pemilihan varian (sugar, ice, dll)
│       └── Payment.vue        # Halaman instruksi bayar (Tampilan QRIS Xendit)
└── Stores/                    # State Management (Optional, jika pakai Pinia)
    └── cartStore.js           # Menyimpan keranjang belanja sementara sebelum checkout
```

---

## 5. Backend Laravel

```text
app/Http/Controllers
├── Api/
│   ├── AuthController.php      # login, register, logout, me
│   ├── TableController.php     # verify, index, store, show, update, destroy, regenerateToken
│   ├── CategoryController.php  # index, store, update, destroy
│   ├── ProductController.php   # index, store, show, update, destroy
│   ├── AttributeController.php # index, store, show, update, destroy, addOptions, updateOption, destroyOption
│   └── OrderController.php     # index, show, store, pay
├── Middleware/
│   ├── CheckRole.php           # role, cashier
│   └── HandleInertiaRequests.php
├── Services/
│   ├── XenditService.php       # xendit qris
├── Resources/
│   ├── TableResource.php
│   ├── CategoryResource.php
│   ├── ProductResource.php
│   ├── AttributeResource.php
│   └── OrderResource.php
├── Requests/
│   ├── LoginRequest.php
│   ├── RegisterRequest.php
│   ├── TableRequest.php
│   ├── CategoryRequest.php
│   ├── ProductRequest.php
│   ├── AttributeRequest.php
│   └── OrderRequest.php
├── Models/
│   ├── User.php
│   ├── Role.php
│   ├── Permission.php
│   ├── Table.php
│   ├── Category.php
│   ├── Product.php
│   ├── Attribute.php
│   └── Order.php
├── Database/
│   ├── Migrations/
│   ├── Seeders/
│   └── Factories/
└── routes/
    ├── api.php
    └── web.php
```
---

## 6. Frontend Vue.js

Frontend masih active development. Fitur baru boleh dibangun end-to-end, tapi backend Laravel tetap source of truth untuk behavior dan contract.

## 7 UI, Forms, and Data Entry
Gunakan UI dari file DESIGN.md pada file root. untuk styling gunakan tailwind css yang sudah terinstall. jika memang dibutuhkan menggunakan warna dari DESIGN.md maka bisa daftarkan melalui resources/css/app.css
