# Catatan: Cara Membaca XLSX / CSV dengan Validasi Header dan Laporan Baris Gagal

Modul Laporan NEXTEAM membaca file XLSX (dari ZIP + XML) atau CSV dengan ZipArchive + XML, lalu menormalkan header dan melaporkan status tiap baris. Dokumentasi ini menjelaskan cara membaca file dengan baik serta menambahkan mekanisme laporan error.

## 1. Membaca XLSX dengan ZipArchive

```php
$zip = new ZipArchive();
$zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
$zip->addFromString('[Content_Types].xml', $contentTypes);
$zip->addFromString('xl/worksheets/sheet1.xml', $sheet);
$zip->close();
```

Setelah membuka ZIP, ambil `sheet1.xml` untuk parsing XML dan mendapatkan data.

## 2. Membaca CSV dengan fgetcsv

```php
$handle = fopen($csvPath, 'r');
while (($row = fgetcsv($handle)) !== false) {
    // normalisasi header
    $header = array_map('strtolower', $row);
    // ... processing ...
}
fclose($handle);
```

## 3. Validasi Header

- Pastikan nama kolom sesuai aturan aplikasi (misal: `id`, `nama`, `tanggal`).
- Jika tidak sesuai, tandai baris sebagai **failed** dan lanjutkan ke baris berikutnya.
- Simpan baris yang lolos ke dalam array `$validRows`.

## 4. Laporan Baris Gagal

Buat file `failed_rows.txt` atau log JSON berisi:

```json
[
  {
    "row_number": 5,
    "error": "Kolom 'tanggal' tidak valid (format harus YYYY-MM-DD)",
    "raw": "5,John Doe,05/01/2024, ..."
  },
  ...
]
```

## 5. Checklist Implementasi

- [ ] Baca file XLSX atau CSV dengan ZipArchive / fgetcsv
- [ ] Parsing header dan data, konversi ke array
- [ ] Validasi nama kolom sesuai aturan aplikasi
- [ ] Tandai baris gagal dengan detail error yang jelas
- [ ] Simpan laporan error dalam format JSON atau teks
- [ ] Pastikan aplikasi tidak crash bila ada baris tidak valid
- [ ] Catat jumlah baris sukses/failed untuk audit

---
*Catatan ini merupakan bagian dari spesifikasi modul Laporan NEXTEAM; implementasi kode menyusul.*
