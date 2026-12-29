# Catatan Export XLSX (ZIP + XML)

## Ringkasan
XLSX pada dasarnya adalah ZIP yang berisi file XML. Struktur dasar:

- `[Content_Types].xml` — mendefinisikan tipe dokumen.
- `xl/workbook.xml` — menyatakan sheet aktif.
- `xl/worksheets/sheet1.xml` — data sel.
- `xl/styles.xml` — styling (opsional).

## Struktur File (Tabel)
Berikut contoh isi folder XLSX.

| Path                | Isi                            |
|---------------------|--------------------------------|
| `[Content_Types].xml` | daftar tipe XML               |
| `xl/workbook.xml`  | definisi workbook              |
| `xl/worksheets/sheet1.xml` | data sheet              |
| `xl/styles.xml`    | gaya sel (opsional)          |

## Contoh Potongan XML (Sheet)
```xml
<?xml version="1.0" encoding="UTF-8"?>
<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
  <sheetData>
    <row r="1"><c r="A1" t="inlineStr"><is><t>Nama</t></is></c><c r="B1" t="inlineStr"><is><t>Nilai</t></is></c></row>
  </sheetData>
</worksheet>
```

## Checklist Dokumentasi
- [ ] Daftar struktur file XLSX (folder & file XML).
- [ ] Sertakan contoh struktur workbook.xml.
- [ ] Sertakan contoh potongan sheet1.xml.
- [ ] Jelaskan cara menambah sheet (xml:sheet element).
- [ ] Referensi spesifikasi OOXML.

*Catatan: Repo ini berisi dokumentasi spesifikasi; implementasi kode XLSX masih roadmap.*
