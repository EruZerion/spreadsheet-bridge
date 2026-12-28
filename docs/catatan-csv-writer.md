# Catatan: `CsvWriter` — CSV Aman untuk Excel

> `src/CsvWriter.php` adalah penulis CSV kecil dengan tiga tujuan: file terbaca
> rapi di Excel, karakter Indonesia tidak rusak, dan sel berbahaya tidak
> dieksekusi saat dibuka. Dokumen ini menjelaskan perilaku tiap bagian.

## 1. API

| Bagian | Signature | Keterangan |
|---|---|---|
| `open()` | `static open(string $path): self` | membuka file mode `wb`; `RuntimeException` bila gagal |
| `__construct()` | `__construct(resource $handle)` | menulis UTF-8 BOM `\xEF\xBB\xBF` segera setelah dibuka |
| `write()` | `write(array $row): void` | menulis satu baris lewat `fputcsv` |
| `writeAll()` | `writeAll(array $rows): int` | menulis banyak baris, mengembalikan jumlah baris |
| `close()` | `close(): void` | menutup handle |

```php
$writer = CsvWriter::open($path);
$writer->write(['Nama', 'HP', 'Catatan']);
$writer->writeAll([
    ['Arfan', '081234567890', 'Admin'],
    ['Nama, dengan koma', '0812', 'Kutip "ganda"'],
]);
$writer->close();
```

## 2. Tiga lapis pengamanan

1. **UTF-8 BOM.** Ditulis sekali di awal file supaya Excel (Windows) membaca
   file sebagai UTF-8, bukan ANSI. Tanpa BOM, huruf beraksen bisa berubah jadi
   karakter aneh. Konsekuensi: pembaca non-Excel harus menghapus BOM di awal.
2. **Escaping CSV.** `fputcsv` memberi kutip ganda pada field yang berisi koma,
   kutip, atau baris baru. Contoh `Nama, dengan koma` ditulis sebagai
   `"Nama, dengan koma"`; kutip ganda di dalam field menjadi dua kutip.
3. **Anti cell injection.** Nilai yang diawali `=`, `+`, `-`, atau `@` diberi
   awalan `'` supaya Excel memperlakukannya sebagai teks, bukan rumus:

| Nilai asli | Yang ditulis | Dibuka di Excel |
|---|---|---|
| `=1+1` | `'=1+1` | teks `=1+1` |
| `@SUM(A1)` | `'@SUM(A1)` | teks |
| `-5` | `'-5` | teks `-5` (angka negatif ikut terpengaruh) |

`null` selalu ditulis sebagai string kosong.

## 3. Hal yang perlu diperhatikan

- Awalan `'` juga kena pada angka negatif (`-5`); kalau kolom numerik harus
  dibaca sebagai angka oleh Excel, bersihkan dulu atau validasi per kolom.
- Pemeriksaan hanya melihat karakter pertama. Nilai dengan tab atau baris baru
  di depan belum ditangani.
- `fputcsv` dipanggil dengan `$escape = '\\'`. RFC 4180 tidak mengenal escape
  backslash; jika ingin perilaku standar, pertimbangkan `''`.
- `open()` memakai mode `wb` (menimpa isi lama), bukan `ab` (append).
- Constructor menulis BOM tanpa syarat untuk resource apa pun; jangan berikan
  handle yang dibuka mode `ab`, karena BOM akan masuk ke tengah file.
- `writeAll()` mengembalikan `count($rows)`, sedangkan nilai balik `fputcsv`
  tidak diperiksa. Angka itu berarti jumlah baris yang dicoba, bukan yang
  dipastikan tertulis (mis. saat disk penuh).
- `close()` wajib dipanggil; handle tidak ditutup otomatis karena kelas ini
  tidak punya destructor.

## Checklist

- [ ] File ditutup dengan `close()` setelah selesai
- [ ] Teks dari user ditulis lewat `CsvWriter`, bukan `fputcsv` langsung
- [ ] Handle yang diberikan ke constructor adalah file baru (mode `wb`), bukan `ab`
- [ ] Angka negatif diuji dulu di Excel sebelum dipakai di laporan
- [ ] BOM diperhitungkan bila file dibaca ulang oleh program lain
