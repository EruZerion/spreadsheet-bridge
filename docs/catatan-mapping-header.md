# Catatan: Mapping Alias Header & Normalisasi Nama Kolom

> Spreadsheet buatan manusia jarang konsisten. Kolom "Nama Barang", "nama_barang",
> dan "NAMA BARANG" adalah tiga hal yang sama bagi manusia, tapi tiga string berbeda
> bagi program. Dokumen ini merangkum strategi mapping header yang dipakai modul impor
> agar satu file template tidak harus dipaksakan ke semua pengguna.

## 1. Alur Normalisasi Header

Pipeline normalisasi dilakukan **per baris header** sebelum data diproses:

```
raw header
   │
   ▼
trim() ──► hapus spasi & karakter tak kasatmata (NBSP, zero-width)
   │
   ▼
lowercase ──► "Nama Barang" → "nama barang"
   │
   ▼
ganti non-alfanumerik jadi "_" ──► "nama barang" → "nama_barang"
   │
   ▼
collapse "_" berulang + trim "_" ──► "nama__barang_" → "nama_barang"
   │
   ▼
lookup alias map ──► "nama_barang" → key internal "product_name"
```

Mengapa mapping ke **key internal** (bukan memakai nama kolom langsung)? Karena
nama kolom di file pengguna boleh berubah-ubah, sedangkan kode program harus
membaca satu nama yang stabil.

## 2. Tabel Alias yang Sering Muncul

| Key internal | Alias yang diterima (setelah normalisasi) | Wajib? | Tipe data |
|---|---|---|---|
| `product_name` | `nama_barang`, `nama_produk`, `item`, `nama` | ✅ | string |
| `qty` | `jumlah`, `kuantitas`, `qty`, `banyaknya` | ✅ | int > 0 |
| `unit_price` | `harga_satuan`, `harga`, `price`, `biaya` | ✅ | decimal ≥ 0 |
| `unit` | `satuan`, `satuan_barang`, `uom`, `unit` | ❌ | string, default `pcs` |
| `sku` | `sku`, `kode_barang`, `kode_item`, `kode` | ❌ | string |
| `note` | `catatan`, `keterangan`, `remark`, `notes` | ❌ | string, default `null` |

Kolom wajib yang tidak ditemukan → file ditolak **sebelum** baris data dibaca
(fail fast), karena melanjutkan berarti semua baris pasti gagal.

## 3. Contoh Implementasi Normalisasi (PHP)

```php
/**
 * "Nama  Barang (Gudang)" → "nama_barang_gudang"
 */
function normalizeHeader(string $raw): string
{
    $s = mb_strtolower(trim($raw));
    // buang karakter tak kasatmata: NBSP (U+00A0), zero-width space (U+200B)
    $s = str_replace(["\u{00A0}", "\u{200B}"], '', $s);
    $s = preg_replace('/[^a-z0-9_]+/', '_', $s);
    $s = preg_replace('/_+/', '_', $s);

    return trim($s, '_');
}

/**
 * Peta header → key internal. Dicari berdasarkan hasil normalizeHeader().
 */
const HEADER_ALIASES = [
    'product_name' => ['nama_barang', 'nama_produk', 'item', 'nama'],
    'qty'          => ['jumlah', 'kuantitas', 'qty', 'banyaknya'],
    'unit_price'   => ['harga_satuan', 'harga', 'price', 'biaya'],
];

function mapHeaders(array $rawHeaders): array
{
    $required = ['product_name', 'qty', 'unit_price'];
    $map = [];

    foreach ($rawHeaders as $index => $raw) {
        $normalized = normalizeHeader((string) $raw);
        foreach (HEADER_ALIASES as $key => $aliases) {
            if (in_array($normalized, $aliases, true)) {
                $map[$index] = $key; // index kolom file → key internal
            }
        }
    }

    foreach ($required as $key) {
        if (!in_array($key, $map, true)) {
            throw new InvalidArgumentException(
                "Kolom wajib tidak ditemukan: {$key}"
            );
        }
    }

    return $map;
}
```

Poin penting: hasil mapping berbentuk `index kolom file → key internal`, bukan
`nama kolom → key`, sehingga kolom duplikat dan urutan kolom yang berubah
keduanya aman ditangani.

## 4. Kasus Tepi yang Harus Dijawab

| Kasus | Contoh | Perlakuan |
|---|---|---|
| Header duplikat | `harga` muncul 2× | Pakai kemunculan pertama, warning di laporan |
| Kolom tidak dikenal | `diskon_member` | Abaikan, catat sebagai `unused_column` |
| Header kosong | kolom F tanpa nama | Abaikan kolom tersebut |
| Alias bertabrakan | `nama` → `product_name` tapi juga bisa nama supplier | Pilih alias paling spesifik; `nama` hanya dipakai bila tak ada kandidat lain |
| BOM UTF-8 di sel pertama | `\u{FEFF}Nama Barang` | Strip BOM **sebelum** trim |

## 5. Checklist Review Mapping Header

- [x] Setiap alias dinormalisasi lewat pipeline yang sama (lowercase, underscore)
- [x] Kolom wajib gagal cepat sebelum baris data dibaca
- [x] Mapping memakai index kolom, bukan nama, agar tahan reorder
- [x] Header duplikat memilih kemunculan pertama + warning
- [x] BOM UTF-8 dan NBSP dibersihkan sebelum normalisasi
- [x] Kolom tak dikenal diabaikan, tidak membuat file ditolak
- [ ] Ada unit test untuk tiap alias di tabel (menyusul saat implementasi)
- [ ] Alias baru didaftarkan lewat config, bukan hardcode (menyusul)

## Referensi

- [`laporan-impor.md`](laporan-impor.md) — tempat warning kolom duplikat/unused dilaporkan
- [`checklist-impor.md`](checklist-impor.md) — checklist alur impor dari awal
