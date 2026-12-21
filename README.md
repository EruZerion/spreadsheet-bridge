<div align="center">

# 📊 Spreadsheet Bridge

### Pola ekspor/impor Excel (XLSX) di aplikasi Laravel

[![Status](https://img.shields.io/badge/status-konsep%20%26%20dokumentasi-8A2BE2?style=for-the-badge)](#)
[![License](https://img.shields.io/badge/license-MIT-blue?style=for-the-badge)](LICENSE)
[![PRs](https://img.shields.io/badge/PRs-welcome-brightgreen?style=for-the-badge)](#)
[![Made with](https://img.shields.io/badge/made%20with-%E2%9D%A4%20%26%20markdown-ff69b4?style=for-the-badge)](#)

</div>

---

## Tentang

Catatan teknis dari modul Laporan NEXTEAM: menulis XLSX dengan ZipArchive + XML, membaca CSV/XLSX dari upload, menormalkan header, dan melaporkan baris yang gagal tanpa membuat aplikasi crash.

> Repo ini berisi **dokumentasi, ide, dan spesifikasi**. Implementasi kode menyusul
> (lihat roadmap) - jadi jangan berharap bisa langsung dijalankan.

## 📸 Preview

![Ringkasan Spreadsheet Bridge](docs/preview-spreadsheet-bridge.png)

<sub>Ringkasan visual dari README.</sub>

## Rencana Fitur

- Struktur minimal file XLSX (zip + XML)
- CSV UTF-8 BOM agar rapi di Excel
- Alias header dan normalisasi nama kolom
- Validasi per baris + laporan error
- Batas ukuran dan jumlah baris

## Teknologi

`PHP · Laravel · XML`

## Cuplikan

```php
$zip = new ZipArchive();
$zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
$zip->addFromString('[Content_Types].xml', $contentTypes);
$zip->addFromString('xl/worksheets/sheet1.xml', $sheet);
$zip->close();
```

## Roadmap

- [ ] Tulis contoh writer XLSX
- [ ] Contoh reader CSV/XLSX
- [ ] Format hasil impor (imported/skipped/failed)

## Kontribusi

Ide, koreksi, atau contoh data sangat welcome - lihat [CONTRIBUTING.md](CONTRIBUTING.md).

## Lisensi

[MIT](LICENSE) © 2026 Muhammad Arfan Jordan Nalole
