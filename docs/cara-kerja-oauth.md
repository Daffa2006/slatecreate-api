# Cara Kerja Login OAuth (Google & GitHub) di Slatecrate API

Dokumen ini menjelaskan apa yang terjadi dari saat user klik "Login dengan GitHub/Google" sampai user memegang token untuk memanggil API.

---

## 1. Gambaran singkat

Ada **dua token yang berbeda** dalam alur ini. Ini bagian yang paling sering bikin bingung:

| | Token dari provider (GitHub/Google) | Token dari Sanctum (aplikasi kita) |
|---|---|---|
| Dibuat oleh | GitHub / Google | Laravel Sanctum |
| Dipakai untuk | Mengambil profil user dari GitHub/Google (sekali saja) | Memanggil endpoint API kita (`/api/user`, dll.) |
| Disimpan di database kita? | **Tidak** | Ya, di tabel `personal_access_tokens` (dalam bentuk hash) |
| Dikirim ke frontend? | Tidak | **Ya**, ini `token` di respons login |

Intinya: **GitHub/Google hanya dipakai untuk membuktikan "orang ini benar pemilik akun X"**. Setelah terbukti, aplikasi kita membuat user di database sendiri dan memberi token Sanctum milik kita.

---

## 2. Alur lengkap

```mermaid
sequenceDiagram
    participant B as Browser / Frontend
    participant API as Slatecrate API
    participant P as GitHub / Google

    B->>API: GET /api/auth/github/redirect
    API-->>B: { "url": "https://github.com/login/oauth/authorize?client_id=...&redirect_uri=..." }
    B->>P: Buka url tersebut
    P->>B: Halaman login + "Authorize slatecrate?"
    B->>P: User login & klik Authorize
    P-->>B: Redirect ke /api/auth/github/callback?code=abc123
    B->>API: GET /api/auth/github/callback?code=abc123
    API->>P: Tukar code → access token GitHub (server ke server, pakai CLIENT_SECRET)
    P-->>API: access token GitHub
    API->>P: Ambil profil user (id, nama, email, avatar)
    P-->>API: Data profil
    API->>API: Cari / buat user di DB, hubungkan social_accounts
    API->>API: Buat token Sanctum
    API-->>B: { "data": {user}, "token": "1|xxxx" }
```

### Langkah demi langkah

**Langkah 1: Minta URL login**
`GET /api/auth/github/redirect`
API membuat URL halaman login GitHub yang berisi `client_id` dan `redirect_uri`. API **tidak** langsung me-redirect, tapi mengembalikan JSON `{ "url": ... }` supaya frontend (web/mobile) bebas menentukan cara membukanya.

Kode: `SocialLoginController@redirect` di [app/Http/Controllers/Api/Auth/SocialLoginController.php](../app/Http/Controllers/Api/Auth/SocialLoginController.php)

**Langkah 2: User login di GitHub/Google**
Ini terjadi sepenuhnya di website GitHub/Google. Password user **tidak pernah** sampai ke aplikasi kita.

**Langkah 3: Provider mengembalikan user ke callback**
GitHub me-redirect browser ke `redirect_uri` yang sudah didaftarkan, sambil membawa `?code=...`. `code` ini sekali pakai dan berumur pendek.

Kalau user klik "Cancel", provider mengirim `?error=access_denied` → API membalas **401 "Authorization was denied."**

**Langkah 4: API menukar `code` dengan data profil**
Laravel Socialite mengirim `code` + `CLIENT_SECRET` ke GitHub (dari server, bukan dari browser), mendapat access token GitHub, lalu memakainya untuk mengambil profil user. Access token GitHub ini **langsung dibuang** setelah profil didapat.

Inilah alasan `CLIENT_SECRET` harus rahasia: siapa pun yang punya secret itu bisa menukar `code` atas nama aplikasi kita.

**Langkah 5: Cari atau buat user di database kita**
Urutan pengecekan (`resolveUser()` di controller yang sama):

1. Apakah sudah ada baris di `social_accounts` dengan `provider = github` dan `provider_user_id = <id GitHub>`?
   → Ya: pakai user itu (meskipun email di GitHub sudah berubah).
2. Kalau belum: apakah ada user di tabel `users` dengan email yang sama?
   → Ya: hubungkan akun GitHub ke user tersebut.
   → Tidak: buat user baru (nama & email dari GitHub, email langsung ditandai terverifikasi).
3. Simpan hubungan di `social_accounts`.

Kalau akun GitHub tidak membagikan email (email diset privat), API membalas **422**.

**Langkah 6: Buat token Sanctum dan kirim ke frontend**
`$user->issueApiToken()` membuat token baru. Respons:

```json
{
  "data": {
    "id": 1,
    "name": "Daffa",
    "email": "daffa@example.com",
    "email_verified_at": "2026-12-09T03:00:00.000000Z",
    "created_at": "2026-12-09T03:00:00.000000Z"
  },
  "token": "1|aBcDeF..."
}
```

---

## 3. Jadi, setelah klik link, apakah sudah login?

**Ya.** Begitu callback mengembalikan JSON berisi `token`, user sudah dianggap login. Tapi di API tidak ada "session" seperti website biasa. "Login" artinya **frontend memegang token**, dan setiap request berikutnya harus membawa token itu:

```
GET /api/user
Authorization: Bearer 1|aBcDeF...
```

Tanpa header itu, API membalas **401**.

## 4. Data user itu dari GitHub?

**Asalnya dari GitHub, tapi yang dikembalikan adalah data dari database kita.**

- Saat login pertama, nama, email, dan avatar **diambil dari GitHub** lalu **disimpan** ke tabel `users` dan `social_accounts`.
- `data` di respons adalah isi tabel `users` kita (lihat [app/Http/Resources/UserResource.php](../app/Http/Resources/UserResource.php)). Contohnya, `id` adalah ID di database kita, bukan ID GitHub.
- Login berikutnya **tidak menimpa** nama user dengan nama GitHub. Yang diperbarui hanya `avatar_url` di `social_accounts`.

## 5. Token itu dari Sanctum?

**Ya.** Token di respons dibuat oleh Laravel Sanctum, bukan GitHub.

- Format: `<id>|<string acak>`, contoh `1|aBcDeF...`
- Di database, tabel `personal_access_tokens` hanya menyimpan **hash** dari token. Kalau token hilang, tidak bisa dilihat lagi, jadi harus login ulang.
- Satu user bisa punya banyak token (misalnya login dari laptop dan HP).
- `POST /api/auth/logout` hanya menghapus token yang sedang dipakai. Token di perangkat lain tetap aktif.

---

## 6. Tabel yang terlibat

| Tabel | Isi |
|---|---|
| `users` | Data user aplikasi kita (nama, email, `email_verified_at`). `password` boleh kosong. |
| `social_accounts` | Hubungan user ↔ akun provider: `user_id`, `provider` (`google`/`github`), `provider_user_id`, `avatar_url`. Satu user bisa punya Google **dan** GitHub. |
| `personal_access_tokens` | Token Sanctum (hash). |

---

## 7. Konfigurasi

Di `.env`:

```
GITHUB_CLIENT_ID=...
GITHUB_CLIENT_SECRET=...
GITHUB_REDIRECT_URI="${APP_URL}/api/auth/github/callback"

GOOGLE_CLIENT_ID=...
GOOGLE_CLIENT_SECRET=...
GOOGLE_REDIRECT_URI="${APP_URL}/api/auth/google/callback"
```

Nilai ini dibaca di [config/services.php](../config/services.php).

**Penting:** `REDIRECT_URI` di `.env` harus **sama persis** dengan yang didaftarkan di GitHub/Google (termasuk `http`/`https`, port, dan tanpa garis miring di akhir). Kalau beda sedikit saja, muncul error `redirect_uri mismatch`.

---

## 8. Kalau nanti ada frontend terpisah

Sekarang callback langsung ke API, jadi hasil JSON-nya muncul di browser. Itu cocok untuk testing. Untuk aplikasi sungguhan, biasanya:

1. Daftarkan redirect URI ke **halaman frontend**, misalnya `http://localhost:3000/auth/github/callback`, dan samakan `GITHUB_REDIRECT_URI` di `.env`.
2. Halaman frontend itu menerima `?code=...` lalu meneruskannya ke API:
   `GET http://localhost:8000/api/auth/github/callback?code=...`
3. Frontend menyimpan `token` dari respons dan memakainya di header `Authorization`.

---

## 9. Kenapa pakai `stateless()`?

OAuth biasanya memakai parameter `state` yang disimpan di **session** untuk mencegah serangan CSRF. API kita tidak memakai session (pakai token), jadi Socialite dijalankan dalam mode `stateless()`. Konsekuensinya, pengecekan `state` tidak dilakukan oleh API. Kalau nanti ada frontend, sebaiknya frontend yang membuat dan memeriksa `state` sendiri.

---

## 10. Ringkasan respons error

| Status | Kapan |
|---|---|
| 401 `Authorization was denied.` | User klik Cancel di halaman GitHub/Google |
| 401 `Unable to authenticate with github.` | `code` tidak valid, sudah dipakai, atau kedaluwarsa |
| 404 | Provider tidak didukung (selain `google` / `github`) |
| 422 | Akun provider tidak membagikan email |
| 429 | Callback dipanggil lebih dari 10x per menit dari IP yang sama. Endpoint `/redirect` tidak dibatasi. |
