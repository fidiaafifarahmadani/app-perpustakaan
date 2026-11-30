Dokumentasi API Perpustakaan

1. Informasi Umum

Base URL:

"http://127.0.0.1:8011/api"

Format pertukaran data menggunakan JSON.

2. API Buku (Books)

2.1 Menampilkan Daftar Buku

- Method: GET
- Endpoint: "/books"

Menampilkan daftar buku dengan pagination sebanyak 10 data per halaman.

Query Parameters:

Parameter| Keterangan
"judul"| Mencari buku berdasarkan judul
"category_id"| Filter berdasarkan ID kategori
"page"| Nomor halaman

Contoh:

"GET /api/books?judul=Laravel&page=1"

2.2 Menambahkan Buku

- Method: POST
- Endpoint: "/books"

Request Body:

{
  "judul": "Belajar Laravel",
  "penulis": "Andi",
  "penerbit": "Informatika",
  "tahun_terbit": 2025,
  "isbn": "9781234567890",
  "stok": 10,
  "category_id": 1
}

Response: HTTP 201 Created jika berhasil.

2.3 Melihat Detail Buku

- Method: GET
- Endpoint: "/books/{id}"

Menampilkan detail buku berdasarkan ID.

Contoh:

"GET /api/books/1"

2.4 Mengubah Data Buku

- Method: PUT
- Endpoint: "/books/{id}"

Request Body:

{
  "judul": "Belajar Laravel 12",
  "penulis": "Andi",
  "penerbit": "Informatika",
  "tahun_terbit": 2025,
  "isbn": "9781234567890",
  "stok": 15,
  "category_id": 1
}

2.5 Menghapus Buku

- Method: DELETE
- Endpoint: "/books/{id}"

Contoh:

"DELETE /api/books/1"

Response berhasil:

{
  "message": "Buku berhasil dihapus."
}

Ketentuan:

Buku yang sudah memiliki riwayat peminjaman tidak dapat dihapus.

Jika buku memiliki riwayat peminjaman, API mengembalikan HTTP 409 Conflict.

3. API Anggota (Members)

3.1 Menampilkan Daftar Anggota

- Method: GET
- Endpoint: "/members"

Menampilkan daftar anggota perpustakaan dengan pagination sebanyak 10 data per halaman.

Contoh:

"GET /api/members?page=1"

3.2 Melihat Detail Anggota

- Method: GET
- Endpoint: "/members/{id}"

Menampilkan detail anggota berdasarkan ID.

Contoh:

"GET /api/members/1"

Catatan:

- Data anggota ditampilkan menggunakan "MemberResource".
- Jika ID anggota tidak ditemukan, API mengembalikan respons 404 Not Found.

4. API Peminjaman (Loans)

4.1 Menampilkan Daftar Peminjaman

- Method: GET
- Endpoint: "/loans"

Menampilkan daftar peminjaman beserta data anggota, petugas, dan buku. Data menggunakan pagination sebanyak 10 data per halaman.

Contoh:

"GET /api/loans?page=1"

4.2 Melihat Detail Peminjaman

- Method: GET
- Endpoint: "/loans/{id}"

Menampilkan detail peminjaman berdasarkan ID.

Contoh:

"GET /api/loans/1"

4.3 Menambahkan Peminjaman

- Method: POST
- Endpoint: "/loans"

Request Body:

{
  "member_id": 1,
  "user_id": 1,
  "tanggal_pinjam": "2026-11-17",
  "tanggal_kembali": "2026-11-24",
  "book_ids": [1, 2]
}

Keterangan:

- "member_id": ID anggota.
- "user_id": ID petugas.
- "tanggal_pinjam": Tanggal peminjaman.
- "tanggal_kembali": Batas tanggal pengembalian.
- "book_ids": Daftar ID buku yang dipinjam.

Ketentuan:

- Peminjaman berhasil jika data yang dikirim valid dan stok buku tersedia.
- Stok buku otomatis berkurang ketika peminjaman berhasil.
- Jika stok buku habis, peminjaman ditolak.

Response: HTTP 201 Created jika berhasil.

4.4 Mengubah Data Peminjaman

- Method: PUT
- Endpoint: "/loans/{id}"

Request Body:

{
  "member_id": 1,
  "user_id": 2,
  "tanggal_pinjam": "2026-11-23",
  "tanggal_kembali": "2026-11-30",
  "book_ids": [2]
}

Mengubah data peminjaman dan daftar buku yang dipinjam berdasarkan ID peminjaman.

Ketentuan:

- Data peminjaman dapat diubah selama status masih "dipinjam".
- Peminjaman yang sudah dikembalikan tidak dapat diubah.
- Stok buku lama otomatis bertambah ketika daftar buku diganti.
- Stok buku baru otomatis berkurang setelah perubahan berhasil.
- Jika stok buku baru habis, perubahan ditolak dan data peminjaman serta stok sebelumnya tetap dipertahankan.
- Jika data tidak valid atau peminjaman sudah dikembalikan, API mengembalikan HTTP 422 Unprocessable Entity.
- Response: HTTP 200 OK jika berhasil.

4.5 Mengembalikan Buku

- Method: PUT
- Endpoint: "/loans/{id}/kembalikan"

Contoh:

"PUT /api/loans/1/kembalikan"

Mengubah status peminjaman menjadi "dikembalikan" dan mencatat tanggal pengembalian.

Ketentuan pengembalian:

- Jika tidak terlambat, denda sebesar Rp0.
- Jika terlambat, denda sebesar Rp1.000 per hari.
- Tanggal pengembalian dicatat secara otomatis.
- Stok buku otomatis bertambah setelah pengembalian berhasil.
- Peminjaman yang sudah dikembalikan tidak dapat dikembalikan kembali.

Jika peminjaman sudah dikembalikan sebelumnya, API mengembalikan HTTP 422 Unprocessable Entity.

4.6 Menampilkan Total Denda

- Method: GET
- Endpoint: "/loans/total-denda"

Contoh:

"GET /api/loans/total-denda"

Contoh Response:

{
  "total_denda": 0
}

Total denda dihitung dari seluruh peminjaman dengan status "dikembalikan".

Perhitungan denda menggunakan tarif Rp1.000 per hari keterlambatan.

5. API Statistik (Stats)

5.1 Menampilkan Statistik Perpustakaan

- Method: GET
- Endpoint: "/stats"

Menampilkan ringkasan statistik perpustakaan.

Contoh:

"GET /api/stats"

Contoh Response:

{
  "total_buku": 20,
  "total_anggota": 15,
  "peminjaman_aktif": 5,
  "peminjaman_dikembalikan": 10,
  "total_denda": 5000
}

Keterangan:

Field| Fungsi
"total_buku"| Jumlah seluruh buku
"total_anggota"| Jumlah seluruh anggota
"peminjaman_aktif"| Jumlah peminjaman yang masih berlangsung
"peminjaman_dikembalikan"| Jumlah peminjaman yang sudah dikembalikan
"total_denda"| Total denda dari peminjaman yang sudah dikembalikan

6. Penanganan Error

API dapat mengembalikan beberapa kode status HTTP berikut:

Status| Keterangan
200 OK| Permintaan berhasil
201 Created| Data berhasil ditambahkan
404 Not Found| Data yang dicari tidak ditemukan
409 Conflict| Buku tidak dapat dihapus karena memiliki riwayat peminjaman
422 Unprocessable Entity| Data tidak valid, stok buku habis, atau buku sudah dikembalikan

7. Catatan

- Semua endpoint menggunakan format JSON.
- "{id}" merupakan ID data yang ingin diakses.
- Endpoint API dijalankan melalui server internal Laravel.
- Data ditampilkan menggunakan API Resource untuk buku, anggota, dan peminjaman.
- Pagination menggunakan 10 data per halaman.
- Pengelolaan stok dilakukan ketika peminjaman dan pengembalian buku berhasil.