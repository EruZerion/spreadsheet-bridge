# Catatan Keamanan: Memproses File XLSX / CSV dari Upload

> File spreadsheet yang diunggah user bukan sekadar data. XLSX adalah ZIP berisi
> XML, dan CSV hanyalah teks yang dibuka Excel dengan aturan tersendiri. Keduanya
> bisa dipakai untuk menyerang server atau membahayakan user lain yang membuka
> hasil ekspor. Dokumen ini merangkum risiko yang paling sering muncul dan
> langkah mitigasinya.
>
> Status repo ini adalah dokumentasi/spesifikasi; sebagian pemeriksaan di bawah
> masih berupa rencana. Yang sudah benar-benar diterapkan di kode hanya
> anti-injection pada `src/CsvWriter.php`.

## 1. Peta Risiko

| Risiko | Arah | Contoh serangan | Mitigasi utama |
|---|---|---|---|
| Zip bomb | Impor | `sheet1.xml` 4 GB dari ZIP 40 KB | Batas ukuran hasil unzip & rasio kompresi |
| XXE / entity expansion | Impor | `<!DOCTYPE x [ <!ENTITY ...> ]>` di XML sheet | Matikan entity loader, pakai parser aman |
| Path traversal di ZIP | Impor | Entri bernama `../../app/config.php` | Baca entri dari memori, jangan ekstrak ke disk |
| Formula / cell injection | Ekspor | Sel berisi `=HYPERLINK(...)` atau `=cmd|...` | Awali dengan `'` atau buang karakter pembuka |
| CSV delimiter / encoding salah | Ekspor | Header terbaca satu kolom di Excel | UTF-8 BOM, koma konsisten, kutip sesuai RFC 4180 |
| File terlalu besar / baris terlalu banyak | Impor | Upload 500 MB sampai memori habis | Batas `upload_max_filesize`, batas baris, streaming |
| Ekstensi / MIME dipalsukan | Impor | `laporan.xlsx` berisi PHP | Cek magic bytes, simpan di luar webroot |

## 2. Formula Injection pada Ekspor

Excel mengeksekusi sel yang dimulai dengan `=`, `+`, `-`, atau `@`. Kalau nilai itu
berasal dari input user, hasil ekspor bisa berisi rumus berbahaya
(`=HYPERLINK(...)`, `=cmd|'/c calc'!A1` pada versi lama, atau DDE).

`CsvWriter` di repo ini sudah menambahkan awalan `'` untuk nilai berbahaya:

```php
// src/CsvWriter.php (ringkas)
$text = (string) $value;
if ($text !== '' && in_array($text[0], ['=', '+', '-', '@'], true)) {
    $text = "'" . $text;
}
```

Contoh hasil:

| Nilai asli | Ditulis | Dibuka di Excel |
|---|---|---|
| `=1+1` | `'=1+1` | teks `=1+1` |
| `@SUM(A1)` | `'@SUM(A1)` | teks |
| `-5` | `'-5` | teks `-5` (angka negatif ikut kena) |

Catatan: karakter pembuka lain seperti tab atau baris baru belum diperiksa, dan
angka negatif juga ikut diawali `'`. Untuk kolom numerik, validasi tipenya dulu
sebelum menulis.

## 3. Membaca ZIP dengan Aman

Jangan langsung `extractTo()` file dari user. Baca hanya entri yang dikenal, dengan
batas ukuran:

```php
$zip = new ZipArchive();
if ($zip->open($path) !== true) {
    throw new RuntimeException('Bukan file XLSX yang valid');
}

$maxUnzip = 50 * 1024 * 1024; // 50 MB
$stat = $zip->statName('xl/worksheets/sheet1.xml');
if ($stat === false || $stat['size'] > $maxUnzip) {
    throw new RuntimeException('Sheet terlalu besar');
}

$xml = $zip->getFromName('xl/worksheets/sheet1.xml');
$zip->close();
```

Poin penting:

- `statName()['size']` adalah ukuran *setelah* dekompresi; bandingkan dengan batas.
- Hanya baca nama entri yang diharapkan (`[Content_Types].xml`,
  `xl/workbook.xml`, `xl/worksheets/sheet1.xml`), jangan iterasi semua entri.
- Jangan pernah memakai nama entri sebagai path file di disk.

## 4. Parsing XML Tanpa XXE

`SimpleXMLElement`/`DOMDocument` bisa memproses entity eksternal bila dikonfigurasi
salah. Matikan secara eksplisit:

```php
$previous = libxml_use_internal_errors(true);
$dom = new DOMDocument();
$dom->loadXML($xml, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
libxml_clear_errors();
libxml_use_internal_errors($previous); // kembalikan status global
```

- `LIBXML_NONET` mencegah akses jaringan selama parsing.
- Sejak PHP 8.0 entity eksternal tidak dimuat secara default, tetapi jangan
  bergantung pada default: jangan pernah memakai `LIBXML_NOENT`.
- Batasi panjang teks sel setelah parsing (mis. 32 KB per sel).

## 5. Membaca CSV dari Upload

```php
$handle = fopen($path, 'rb');
$header = fgetcsv($handle, 0, ',', '"', '');
$rowNumber = 1;
$maxRows = 10000;

while (($row = fgetcsv($handle, 0, ',', '"', '')) !== false) {
    $rowNumber++;
    if ($rowNumber > $maxRows) {
        break; // catat: file dipotong
    }
    // normalisasi header + validasi per baris
}
fclose($handle);
```

- Argumen `$escape` sebaiknya `''` (perilaku RFC 4180), bukan default `'\\'`.
- Hapus UTF-8 BOM di awal header (`"\xEF\xBB\xBF"`), karena `CsvWriter` menulis BOM.
- Hitung dan laporkan baris yang gagal, jangan hentikan seluruh proses.

## 6. Batas Ukuran yang Disarankan

| Batas | Nilai awal | Diatur di |
|---|---|---|
| Ukuran file upload | 10 MB | validasi Laravel / `upload_max_filesize` |
| Ukuran hasil unzip | 50 MB | kode pembaca ZIP |
| Jumlah baris | 10 000 | kode pembaca |
| Panjang sel | 32 KB | kode pembaca |
| Panjang header | 255 karakter | normalisasi header |

Nilai ini awal yang masuk akal; sesuaikan dengan kebutuhan modul Laporan.

## 7. Checklist

- [ ] Ekstensi dan magic bytes file diperiksa sebelum diproses
- [ ] File disimpan di luar webroot dengan nama acak, bukan nama asli user
- [ ] Ukuran hasil unzip ZIP dibatasi; rasio kompresi diperiksa
- [ ] Hanya entri ZIP yang dikenal yang dibaca; tidak ada `extractTo()`
- [ ] XML diparse dengan `LIBXML_NONET`; `LIBXML_NOENT` tidak pernah dipakai
- [ ] Jumlah baris, panjang sel, dan panjang header dibatasi
- [ ] Baris yang gagal dilaporkan per baris (nomor baris + alasan)
- [ ] Setiap nilai yang diekspor lewat `CsvWriter` / dibersihkan dari pembuka rumus
- [ ] Baris yang dipotong karena batas dicatat di laporan impor
