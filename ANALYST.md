# 📊 Analisis Sistem — PPID Kemenag Sumenep

> Dokumen ini berisi hasil pengujian *Black-Box Testing*, *Flowchart* sistem, dan analisis *code error* yang pernah terjadi selama pengembangan.

---

## Daftar Isi

1. [Hasil Pengujian Black-Box Testing](#1-hasil-pengujian-black-box-testing)
2. [Flowchart Sistem](#2-flowchart-sistem)
3. [Analisis Code Error Laravel](#3-analisis-code-error-laravel)

---

## 1. Hasil Pengujian Black-Box Testing

### 1.1 Modul Autentikasi

| No | Skenario Pengujian | Input | Hasil yang Diharapkan | Hasil Aktual | Status |
|---|---|---|---|---|---|
| 1 | Login sebagai Admin dengan kredensial valid | Email: `admin@ppid.com`, Password: `password` | Redirect ke `/admin/dashboard` | Redirect ke `/admin/dashboard` | ✅ Berhasil |
| 2 | Login sebagai Operator dengan kredensial valid | Email: `operator@ppid.com`, Password: `password` | Redirect ke `/operator/livechat` | Redirect ke `/operator/livechat` | ✅ Berhasil |
| 3 | Login dengan password salah | Email: `admin@ppid.com`, Password: `salah123` | Tampil pesan error, tetap di halaman login | Pesan "Email atau password salah" muncul | ✅ Berhasil |
| 4 | Login dengan email tidak terdaftar | Email: `random@mail.com`, Password: `test` | Tampil pesan error | Pesan error muncul | ✅ Berhasil |
| 5 | Akses `/admin/dashboard` tanpa login | URL langsung di browser | Redirect ke `/login` | Redirect ke `/login` | ✅ Berhasil |
| 6 | Operator mengakses `/admin/dashboard` | Login sebagai operator, akses URL admin | HTTP 403 Forbidden | Halaman 403 "Anda tidak memiliki akses" | ✅ Berhasil |
| 7 | Admin mengakses `/operator/livechat` | Login sebagai admin, akses URL operator | HTTP 403 Forbidden | Halaman 403 "Anda tidak memiliki akses" | ✅ Berhasil |
| 8 | Logout dari sistem | Klik tombol Logout | Redirect ke halaman utama, sesi dihapus | Redirect ke `/`, sesi berakhir | ✅ Berhasil |

### 1.2 Modul Halaman Publik

| No | Skenario Pengujian | Input | Hasil yang Diharapkan | Hasil Aktual | Status |
|---|---|---|---|---|---|
| 1 | Mengakses halaman beranda | URL: `/` | Tampil beranda dengan berita terbaru dan navigasi | Beranda tampil lengkap | ✅ Berhasil |
| 2 | Mengakses halaman Profil PPID | Klik menu "Profil PPID" | Tampil halaman profil dengan visi, misi, struktur | Halaman profil tampil | ✅ Berhasil |
| 3 | Mengakses halaman berita | URL: `/news` | Daftar berita ditampilkan | Daftar berita muncul dengan pagination | ✅ Berhasil |
| 4 | Mengakses detail berita | Klik judul berita | Tampil isi lengkap berita | Detail berita tampil termasuk gambar dan tanggal | ✅ Berhasil |
| 5 | Pencarian informasi | Input "permohonan" di kolom pencarian | Tampil hasil pencarian terkait | Hasil pencarian relevan ditampilkan | ✅ Berhasil |
| 6 | Mengakses halaman FAQ | URL: `/faq` | Daftar FAQ tampil | FAQ tampil dalam format accordion | ✅ Berhasil |
| 7 | Mengakses DIP | URL: `/daftar-informasi-publik` | Daftar informasi publik berdasarkan kategori | DIP tampil per kategori (Berkala, Serta Merta, dll) | ✅ Berhasil |

### 1.3 Modul Permohonan Informasi

| No | Skenario Pengujian | Input | Hasil yang Diharapkan | Hasil Aktual | Status |
|---|---|---|---|---|---|
| 1 | Submit permohonan informasi lengkap | Nama, email, subjek, rincian (semua diisi) | Redirect ke halaman sukses dengan nomor registrasi | Halaman sukses tampil, nomor registrasi diberikan | ✅ Berhasil |
| 2 | Submit permohonan dengan field kosong | Hanya isi nama, field lain kosong | Validasi error ditampilkan | Pesan "field wajib diisi" muncul | ✅ Berhasil |
| 3 | Cek status permohonan valid | Masukkan nomor registrasi yang valid | Tampil detail status permohonan | Status permohonan (Pending/Diproses/Selesai) tampil | ✅ Berhasil |
| 4 | Cek status dengan nomor tidak valid | Masukkan nomor registrasi asal | Tampil pesan "tidak ditemukan" | Pesan error permohonan tidak ditemukan | ✅ Berhasil |

### 1.4 Modul Ulasan Publik

| No | Skenario Pengujian | Input | Hasil yang Diharapkan | Hasil Aktual | Status |
|---|---|---|---|---|---|
| 1 | Submit ulasan lengkap | Nama, rating (1-5), komentar | Ulasan tersimpan, menunggu moderasi | Pesan "ulasan berhasil dikirim" muncul | ✅ Berhasil |
| 2 | Ulasan tampil setelah di-approve | Admin approve ulasan dari panel | Ulasan muncul di halaman publik | Ulasan tampil di `/ulasan` | ✅ Berhasil |

### 1.5 Modul Chatbot AI

| No | Skenario Pengujian | Input | Hasil yang Diharapkan | Hasil Aktual | Status |
|---|---|---|---|---|---|
| 1 | Membuka chatbot | Klik tombol chatbot (pojok kanan bawah) | Jendela chat terbuka, pesan sambutan tampil | Jendela chat terbuka dengan pesan "Halo! Saya Asisten Virtual PPID..." | ✅ Berhasil |
| 2 | Mengirim pertanyaan umum | Ketik "apa itu PPID?" | Bot menjawab tentang PPID | Bot menjawab penjelasan PPID dengan format markdown | ✅ Berhasil |
| 3 | Meminta terhubung ke CS | Ketik "Hubungi CS" | Status berubah ke "waiting", pesan konfirmasi muncul | Pesan "Mohon tunggu sebentar..." tampil, status sesi → waiting | ✅ Berhasil |
| 4 | Mengirim pesan saat status "waiting" | Ketik pesan apapun | Bot memberi tahu untuk menunggu | Pesan "Mohon tunggu sebentar, petugas kami sedang menuju..." | ✅ Berhasil |
| 5 | Reset obrolan | Klik tombol reset (🔄) | Sesi baru dibuat, riwayat terhapus | Pesan sambutan baru tampil, session ID baru dibuat | ✅ Berhasil |
| 6 | Chatbot saat API key kosong | Hapus `GROQ_API_KEY` dari `.env` | Pesan error "API Key hilang" | Pesan "Sistem chatbot tidak aktif (API Key hilang)" | ✅ Berhasil |

### 1.6 Modul Live Chat Operator

| No | Skenario Pengujian | Input | Hasil yang Diharapkan | Hasil Aktual | Status |
|---|---|---|---|---|---|
| 1 | Melihat antrean chat | Login operator, buka `/operator/livechat` | Daftar sesi chat yang menunggu/aktif | Daftar sesi tampil dengan status dan waktu | ✅ Berhasil |
| 2 | Operator membalas pesan | Ketik balasan lalu kirim | Pesan terkirim ke pengunjung, status → "live" | Pesan tampil di widget chatbot pengunjung | ✅ Berhasil |
| 3 | Operator menutup sesi | Klik tombol "Tutup Sesi" | Sesi ditutup, status → "closed" | Redirect ke daftar antrean, status sesi berubah | ✅ Berhasil |
| 4 | Notifikasi suara saat terhubung CS | Pengunjung kirim "Hubungi CS", operator balas | Bunyi "ting" satu kali di sisi pengunjung | Suara notifikasi terdengar satu kali saat CS pertama membalas | ✅ Berhasil |

### 1.7 Modul Admin — Manajemen Konten

| No | Skenario Pengujian | Input | Hasil yang Diharapkan | Hasil Aktual | Status |
|---|---|---|---|---|---|
| 1 | Tambah berita baru | Judul, konten, kategori, gambar | Berita tersimpan, tampil di daftar | Berita berhasil disimpan, slug otomatis dibuat | ✅ Berhasil |
| 2 | Edit berita | Ubah judul berita yang ada | Data terupdate di database | Judul berita berubah sesuai input baru | ✅ Berhasil |
| 3 | Hapus berita | Klik hapus pada berita | Berita terhapus dari database | Berita tidak lagi tampil di daftar | ✅ Berhasil |
| 4 | Tambah dokumen dengan upload file | Judul, kategori, file PDF | Dokumen tersimpan, file ter-upload | File berhasil diupload, metadata tersimpan | ✅ Berhasil |
| 5 | Tambah FAQ | Pertanyaan dan jawaban | FAQ tersimpan, tampil di halaman publik | FAQ muncul di halaman `/faq` | ✅ Berhasil |
| 6 | Tambah Knowledge Base Chatbot | Judul dan konten referensi | Data tersimpan, digunakan sebagai konteks AI | AI menjawab berdasarkan knowledge yang baru ditambahkan | ✅ Berhasil |
| 7 | Update pengaturan umum | Ubah nomor WhatsApp | Nomor WhatsApp pada tombol floating berubah | Tombol WhatsApp mengarah ke nomor baru | ✅ Berhasil |
| 8 | Approve ulasan pengunjung | Klik approve pada ulasan | Ulasan tampil di halaman publik | Ulasan muncul di `/ulasan` | ✅ Berhasil |
| 9 | Respon permohonan informasi | Isi respon admin, ubah status | Status permohonan terupdate | Status berubah dan respon tersimpan | ✅ Berhasil |

---

## 2. Flowchart Sistem

### 2.1 Flowchart Utama Sistem

```mermaid
flowchart TD
    A([Mulai]) --> B{Pengunjung / User}
    
    B -->|Akses Halaman Publik| C[Beranda / Profil / Berita / FAQ / DIP]
    B -->|Permohonan Informasi| D[Isi Formulir Permohonan]
    B -->|Cek Status| E[Masukkan Nomor Registrasi]
    B -->|Buka Chatbot| F[Widget Chatbot AI]
    B -->|Login| G{Autentikasi}
    
    C --> C1([Tampil Halaman])
    
    D --> D1{Validasi Input}
    D1 -->|Valid| D2[Simpan ke Database]
    D2 --> D3[Tampil Nomor Registrasi]
    D1 -->|Tidak Valid| D4[Tampilkan Error]
    D4 --> D
    
    E --> E1{Data Ditemukan?}
    E1 -->|Ya| E2[Tampil Status Permohonan]
    E1 -->|Tidak| E3[Tampil Pesan Tidak Ditemukan]
    
    F --> F1[Kirim Pesan]
    F1 --> F2{Deteksi Handoff?}
    F2 -->|Ya| F3[Status → Waiting]
    F3 --> F4[Operator Mengambil Alih]
    F4 --> F5[Live Chat dengan Operator]
    F2 -->|Tidak| F6[Kirim ke Groq AI API]
    F6 --> F7[Tampilkan Balasan AI]
    
    G -->|Admin| H[Dashboard Admin]
    G -->|Operator| I[Dashboard Operator / Live Chat]
    G -->|Gagal| J[Tampilkan Error Login]
    J --> G
    
    H --> H1[Kelola Berita / Dokumen / FAQ / DIP]
    H --> H2[Moderasi Ulasan]
    H --> H3[Respon Permohonan]
    H --> H4[Pengaturan Website]
    H --> H5[Knowledge Base Chatbot]
    
    I --> I1[Lihat Antrean Chat]
    I --> I2[Balas Pesan Pengunjung]
    I --> I3[Tutup Sesi Chat]
```

### 2.2 Flowchart Chatbot AI dan Escalation

```mermaid
flowchart TD
    A([Pengunjung Buka Chatbot]) --> B[Tampilkan Pesan Sambutan]
    B --> C[Pengunjung Mengetik Pesan]
    C --> D[Simpan Pesan ke Database]
    D --> E{Cek Status Sesi}
    
    E -->|Status: live| F[Teruskan ke Operator]
    F --> F1[Operator Balas via Dashboard]
    F1 --> F2[Polling Ambil Pesan Baru]
    F2 --> C
    
    E -->|Status: waiting| G["Tampilkan: Mohon tunggu..."]
    G --> C
    
    E -->|Status: bot| H{Deteksi Keyword Handoff?}
    
    H -->|Ya: Hubungi CS| I[Ubah Status → waiting]
    I --> J["Tampilkan: Menghubungkan ke CS..."]
    J --> C
    
    H -->|Tidak| K[Ambil Knowledge Base]
    K --> L[Ambil 10 Pesan Terakhir]
    L --> M[Kirim Request ke Groq API]
    M --> N{Response Berhasil?}
    
    N -->|Ya 200 OK| O[Parse Jawaban AI]
    O --> P[Simpan Balasan Bot ke DB]
    P --> Q[Tampilkan Balasan dengan Markdown]
    Q --> C
    
    N -->|Tidak: Error / Timeout| R[Log Error]
    R --> S["Tampilkan Pesan Fallback + Arahkan ke WhatsApp"]
    S --> C
```

### 2.3 Flowchart Login dan Role-Based Routing

```mermaid
flowchart TD
    A([Akses Halaman Login]) --> B[Tampilkan Form Login]
    B --> C[User Input Email dan Password]
    C --> D{Validasi Kredensial}
    
    D -->|Gagal| E[Tampilkan Pesan Error]
    E --> B
    
    D -->|Berhasil| F{Cek Role User}
    
    F -->|role = admin| G[Redirect ke /admin/dashboard]
    G --> G1[Tampilkan Panel Admin]
    G1 --> G2[Akses CRUD Berita, Dokumen, FAQ, DIP, dll]
    
    F -->|role = operator| H[Redirect ke /operator/livechat]
    H --> H1[Tampilkan Dashboard Live Chat]
    H1 --> H2[Lihat Antrean dan Balas Pesan]
    
    G2 --> I{Logout?}
    H2 --> I
    I -->|Ya| J[Hapus Sesi]
    J --> K[Redirect ke Beranda /]
    I -->|Tidak| L[Lanjut Menggunakan Sistem]
```

---

## 3. Analisis Code Error Laravel

### 3.1 Error #1 — Broken Brace Nesting di ChatbotController

**File:** `app/Http/Controllers/ChatbotController.php`
**Tanggal Ditemukan:** 15 Mei 2026
**Severity:** 🔴 Critical (500 Internal Server Error)

#### Deskripsi Error

Terjadi kesalahan penempatan kurung kurawal (`}`) pada method `chat()` di `ChatbotController`. Hal ini menyebabkan blok kode penanganan respons API berada di luar scope yang benar, sehingga setiap pesan yang dikirim pengunjung selalu menghasilkan respons error, bukan jawaban dari AI.

#### Kode yang Error (Sebelum Perbaikan)

```php
// ❌ KODE BERMASALAH — ChatbotController.php

if ($response->successful()) {
    $data = $response->json();
    $reply = $data['candidates'][0]['content']['parts'][0]['text'] 
        ?? 'Maaf, saya tidak mengerti.';
} // ← Kurung penutup if BENAR

    $botMsg = ChatMessage::create([
        'chat_session_id' => $session->id, 
        'sender_type' => 'bot', 
        'message' => $reply
    ]);
    return response()->json([
        'reply' => $reply, 
        'status' => 'bot', 
        'messages' => [$userMsg->id, $botMsg->id]
    ]);
} // ← Kurung penutup ini SALAH POSISI — menutup method terlalu awal

// Kode error handling di bawah ini TIDAK PERNAH tereksekusi
// karena sudah berada di luar method chat()
\Log::error('Gemini API Error: ' . $response->body());

$errorReply = 'Terjadi kesalahan pada server AI...';
$botMsg = ChatMessage::create([...]);

return response()->json([...]); // ← UNREACHABLE CODE
```

#### Dampak Error

1. Ketika API berhasil: variabel `$reply` terdefinisi di dalam blok `if`, tapi `ChatMessage::create()` berada di luar blok tersebut — **masih bisa jalan secara kebetulan**
2. Ketika API **gagal**: variabel `$reply` **tidak terdefinisi** → Laravel melempar `Undefined variable` exception → menghasilkan **500 Internal Server Error**
3. Error handling (`Log::error` dan pesan fallback) berada di luar method → **tidak pernah dieksekusi**
4. Semua pesan chatbot menghasilkan: *"Terjadi kesalahan pada server AI"*

#### Kode Setelah Perbaikan

```php
// ✅ KODE DIPERBAIKI — ChatbotController.php

if ($response->successful()) {
    $data = $response->json();
    $reply = $data['candidates'][0]['content']['parts'][0]['text'] 
        ?? 'Maaf, saya tidak mengerti.';

    $botMsg = ChatMessage::create([
        'chat_session_id' => $session->id,
        'sender_type' => 'bot',
        'message' => $reply
    ]);
    return response()->json([
        'reply' => $reply,
        'status' => 'bot',
        'messages' => [$userMsg->id, $botMsg->id]
    ]);
} // ← Kurung penutup if sekarang mencakup return

// Error handling sekarang BISA tereksekusi jika API gagal
\Log::error('Groq API Error: ' . $response->body());

$errorReply = 'Maaf, layanan AI kami sedang sibuk...';
$botMsg = ChatMessage::create([
    'chat_session_id' => $session->id,
    'sender_type' => 'bot',
    'message' => $errorReply
]);

return response()->json([
    'reply' => $errorReply,
    'status' => 'bot',
    'messages' => [$userMsg->id, $botMsg->id]
]);
```

#### Solusi yang Diterapkan

- Memindahkan `ChatMessage::create()` dan `return response()` ke **dalam** blok `if ($response->successful())`
- Memastikan error handling berada di **luar** blok `if` tapi **masih di dalam** method `chat()`
- Menambahkan logging error dengan `Log::error()` agar error API tercatat di `storage/logs/laravel.log`

#### Log Error Terkait di `storage/logs/laravel.log`

```
[2026-05-15 11:47:18] local.ERROR: Gemini API Error: {
  "error": {
    "code": 429,
    "message": "You exceeded your current quota...",
    "status": "RESOURCE_EXHAUSTED"
  }
}
```

---

### 3.2 Error #2 — Route [user.dashboard] Not Defined

**File:** `resources/views/layouts/app.blade.php`
**Tanggal Ditemukan:** 15 Mei 2026
**Severity:** 🔴 Critical (500 Internal Server Error pada seluruh halaman publik)

#### Deskripsi Error

Setelah penghapusan role **User** (pengguna publik) dari sistem dan konsolidasi menjadi hanya **Admin** dan **Operator**, route bernama `user.dashboard` dihapus dari `routes/web.php`. Namun, file layout utama `app.blade.php` yang digunakan oleh **seluruh halaman publik** masih merujuk ke route tersebut di bagian navigasi.

Akibatnya, **semua halaman publik website** mengalami crash (500 error) ketika seorang Operator melakukan login dan kemudian membuka halaman publik.

#### Kode yang Error (Sebelum Perbaikan)

```php
// ❌ KODE BERMASALAH — resources/views/layouts/app.blade.php (Navigasi Desktop)

@auth
    @if(auth()->user()->isAdmin())
        <a href="{{ route('admin.dashboard') }}">Dashboard Admin</a>
    @else
        {{-- Route ini sudah DIHAPUS dari web.php! --}}
        <a href="{{ route('user.dashboard') }}">Dashboard</a>  ← ERROR
    @endif
@else
    <a href="{{ route('login') }}">Login</a>
@endauth
```

```php
// ❌ KODE BERMASALAH — resources/views/layouts/app.blade.php (Navigasi Mobile)

@auth
    @if(auth()->user()->isAdmin())
        <a href="{{ route('admin.dashboard') }}">Dashboard Admin</a>
    @else
        {{-- Route ini juga sudah DIHAPUS! --}}
        <a href="{{ route('user.dashboard') }}">Dashboard Saya</a>  ← ERROR
    @endif
@else
    <a href="{{ route('login') }}">Login</a>
@endauth
```

#### Dampak Error

1. **Seluruh halaman publik** (beranda, berita, profil, FAQ, dll) mengembalikan **500 Internal Server Error** saat seorang Operator sedang login
2. Error terjadi di **dua tempat**: navigasi desktop (line ~90) dan navigasi mobile (line ~117)
3. Pengunjung biasa (guest) tidak terpengaruh karena blok `@else` milik `@auth` menampilkan tombol Login
4. Admin juga tidak terpengaruh karena masuk ke blok `@if(isAdmin())`
5. **Hanya Operator** yang terdampak karena role-nya bukan admin, sehingga masuk ke blok `@else` yang berisi route yang sudah dihapus

#### Log Error di `storage/logs/laravel.log`

```
[2026-05-15] local.ERROR: Route [user.dashboard] not defined. 
{"exception":"[object] (Symfony\\Component\\Routing\\Exception\\
RouteNotFoundException(code: 0): Route [user.dashboard] not defined. 
at vendor/laravel/framework/src/Illuminate/Routing/UrlGenerator.php:546)

[previous exception] [object] (Symfony\\Component\\Routing\\Exception\\
RouteNotFoundException(code: 0): Route [user.dashboard] not defined. 
at vendor/.../UrlGenerator.php:546)
[stacktrace]
#0 vendor/.../helpers.php(870): route()
#1 storage/framework/views/7556d2ba01ee...php(90): route('user.dashboard')
```

#### Kode Setelah Perbaikan

```php
// ✅ KODE DIPERBAIKI — resources/views/layouts/app.blade.php (Navigasi Desktop)

@auth
    @if(auth()->user()->isAdmin())
        <a href="{{ route('admin.dashboard') }}">Dashboard Admin</a>
    @elseif(auth()->user()->isOperator())
        <a href="{{ route('operator.livechat.index') }}">CS Dashboard</a>
    @endif
@else
    <a href="{{ route('login') }}">Login</a>
@endauth
```

```php
// ✅ KODE DIPERBAIKI — resources/views/layouts/app.blade.php (Navigasi Mobile)

@auth
    @if(auth()->user()->isAdmin())
        <a href="{{ route('admin.dashboard') }}">Dashboard Admin</a>
    @elseif(auth()->user()->isOperator())
        <a href="{{ route('operator.livechat.index') }}">Dashboard CS</a>
    @endif
@else
    <a href="{{ route('login') }}">Login</a>
@endauth
```

#### Solusi yang Diterapkan

1. Mengganti `@else` menjadi `@elseif(auth()->user()->isOperator())` agar hanya role yang dikenali yang memiliki tombol dashboard
2. Mengarahkan Operator ke route `operator.livechat.index` yang merupakan dashboard khusus Live Chat
3. Perbaikan diterapkan pada **kedua** navigasi (desktop dan mobile) agar konsisten
4. Menambahkan method `isOperator()` pada model `User.php` sebagai pengecekan role

---

## Ringkasan Error

| # | Error | File | Penyebab | Dampak | Status |
|---|---|---|---|---|---|
| 1 | Broken Brace Nesting | `ChatbotController.php` | Kurung kurawal salah posisi menyebabkan error handling unreachable | Chatbot selalu menampilkan pesan error | ✅ Diperbaiki |
| 2 | Route Not Defined | `layouts/app.blade.php` | Route `user.dashboard` dihapus tapi masih dirujuk di view | 500 error pada seluruh halaman publik saat Operator login | ✅ Diperbaiki |

---

*Dokumen analisis ini terakhir diperbarui pada: **1 Juli 2026***
*Dibuat oleh: Syawqi Developer*
