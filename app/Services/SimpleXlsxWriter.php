<?php

namespace App\Services;

use Symfony\Component\HttpFoundation\StreamedResponse;

class SimpleXlsxWriter
{
    public const STYLE_DEFAULT = 0;

    public const STYLE_TITLE = 1;

    public const STYLE_SECTION = 2;

    public const STYLE_TABLE_HEADER = 3;

    public const STYLE_LABEL = 4;

    public const STYLE_TEXT = 5;

    public const STYLE_CURRENCY = 6;

    public const STYLE_NUMBER = 7;

    public const STYLE_CURRENCY_NET = 8;

    public const STYLE_CURRENCY_CANCELLED = 9;

    /**
     * @var array<int, array{name: string, rows: array<int, array<int, array{type: string, value: string|int|float, style: int}>>, widths: array<int, float>}>
     */
    protected array $sheets = [];

    /**
     * Buat sel teks.
     *
     * @return array{type: string, value: string, style: int}
     */
    public static function text(string $value, int $style = self::STYLE_TEXT): array
    {
        return [
            'type' => 's',
            'value' => $value,
            'style' => $style,
        ];
    }

    /**
     * Buat sel nominal Rupiah.
     *
     * @return array{type: string, value: float, style: int}
     */
    public static function currency(float|int $value, int $style = self::STYLE_CURRENCY): array
    {
        return [
            'type' => 'n',
            'value' => (float) $value,
            'style' => $style,
        ];
    }

    /**
     * Buat sel angka bulat.
     *
     * @return array{type: string, value: int, style: int}
     */
    public static function number(int|float $value, int $style = self::STYLE_NUMBER): array
    {
        return [
            'type' => 'n',
            'value' => (int) $value,
            'style' => $style,
        ];
    }

    /**
     * Tambahkan worksheet baru ke workbook.
     *
     * @param  array<int, array<int, array{type: string, value: string|int|float, style: int}>>  $rows
     * @param  array<int, float>  $columnWidths
     */
    public function addSheet(string $name, array $rows, array $columnWidths = []): self
    {
        $sanitized = preg_replace('/[\\\\\\/\\?\\*\\[\\]:]/', '-', $name) ?: 'Sheet';
        $sanitized = mb_substr(trim($sanitized), 0, 31);

        $this->sheets[] = [
            'name' => $sanitized,
            'rows' => $rows,
            'widths' => $columnWidths,
        ];

        return $this;
    }

    /**
     * Bangun konten biner file .xlsx (OOXML ZIP archive).
     */
    public function toBinary(): string
    {
        if (empty($this->sheets)) {
            $this->addSheet('Data', []);
        }

        $files = [
            '[Content_Types].xml' => $this->buildContentTypesXml(),
            '_rels/.rels' => $this->buildRootRelsXml(),
            'xl/workbook.xml' => $this->buildWorkbookXml(),
            'xl/_rels/workbook.xml.rels' => $this->buildWorkbookRelsXml(),
            'xl/styles.xml' => $this->buildStylesXml(),
        ];

        foreach ($this->sheets as $index => $sheet) {
            $sheetNumber = $index + 1;
            $files["xl/worksheets/sheet{$sheetNumber}.xml"] = $this->buildSheetXml($sheet['rows'], $sheet['widths']);
        }

        return $this->packZipArchive($files);
    }

    /**
     * Kembalikan HTTP download response berformat .xlsx.
     */
    public function download(string $filename): StreamedResponse
    {
        $binary = $this->toBinary();
        $safeFilename = preg_replace('/[^A-Za-z0-9._-]/', '-', $filename) ?: 'export.xlsx';

        return response()->streamDownload(function () use ($binary): void {
            echo $binary;
        }, $safeFilename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0, no-cache, no-store, must-revalidate',
        ]);
    }

    protected function buildContentTypesXml(): string
    {
        $overrides = '';
        foreach ($this->sheets as $index => $sheet) {
            $sheetNumber = $index + 1;
            $overrides .= '<Override PartName="/xl/worksheets/sheet'.$sheetNumber.'.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            .$overrides
            .'</Types>';
    }

    protected function buildRootRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>';
    }

    protected function buildWorkbookXml(): string
    {
        $sheetsXml = '';
        foreach ($this->sheets as $index => $sheet) {
            $sheetNumber = $index + 1;
            $escapedName = $this->escapeXml($sheet['name']);
            $sheetsXml .= "<sheet name=\"{$escapedName}\" sheetId=\"{$sheetNumber}\" r:id=\"rId{$sheetNumber}\"/>";
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            ."<sheets>{$sheetsXml}</sheets>"
            .'</workbook>';
    }

    protected function buildWorkbookRelsXml(): string
    {
        $relsXml = '';
        foreach ($this->sheets as $index => $sheet) {
            $sheetNumber = $index + 1;
            $relsXml .= "<Relationship Id=\"rId{$sheetNumber}\" Type=\"http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet\" Target=\"worksheets/sheet{$sheetNumber}.xml\"/>";
        }
        $stylesRelId = count($this->sheets) + 1;
        $relsXml .= "<Relationship Id=\"rId{$stylesRelId}\" Type=\"http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles\" Target=\"styles.xml\"/>";

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .$relsXml
            .'</Relationships>';
    }

    protected function buildStylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<numFmts count="2">'
            .'<numFmt numFmtId="164" formatCode="&quot;Rp &quot;#,##0"/>'
            .'<numFmt numFmtId="165" formatCode="#,##0"/>'
            .'</numFmts>'
            .'<fonts count="6">'
            .'<font><sz val="10"/><color rgb="FF2D2422"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="13"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="10"/><color rgb="FF3D231D"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="10"/><color rgb="FF047857"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="10"/><color rgb="FFB91C1C"/><name val="Calibri"/></font>'
            .'</fonts>'
            .'<fills count="7">'
            .'<fill><patternFill patternType="none"/></fill>'
            .'<fill><patternFill patternType="gray125"/></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FF3D231D"/></patternFill></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFF5E6D3"/></patternFill></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFFAF6F0"/></patternFill></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFECFDF5"/></patternFill></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFFEF2F2"/></patternFill></fill>'
            .'</fills>'
            .'<borders count="2">'
            .'<border><left/><right/><top/><bottom/><diagonal/></border>'
            .'<border>'
            .'<left style="thin"><color rgb="FFEADBCE"/></left>'
            .'<right style="thin"><color rgb="FFEADBCE"/></right>'
            .'<top style="thin"><color rgb="FFEADBCE"/></top>'
            .'<bottom style="thin"><color rgb="FFEADBCE"/></bottom>'
            .'<diagonal/>'
            .'</border>'
            .'</borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="10">'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            .'<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"><alignment vertical="center"/></xf>'
            .'<xf numFmtId="0" fontId="2" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"><alignment vertical="center"/></xf>'
            .'<xf numFmtId="0" fontId="3" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"><alignment horizontal="center" vertical="center"/></xf>'
            .'<xf numFmtId="0" fontId="2" fillId="4" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"><alignment vertical="center"/></xf>'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1"><alignment vertical="center"/></xf>'
            .'<xf numFmtId="164" fontId="2" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyBorder="1"><alignment horizontal="right" vertical="center"/></xf>'
            .'<xf numFmtId="165" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyBorder="1"><alignment horizontal="center" vertical="center"/></xf>'
            .'<xf numFmtId="164" fontId="4" fillId="5" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1"><alignment horizontal="right" vertical="center"/></xf>'
            .'<xf numFmtId="164" fontId="5" fillId="6" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1"><alignment horizontal="right" vertical="center"/></xf>'
            .'</cellXfs>'
            .'</styleSheet>';
    }

    /**
     * @param  array<int, array<int, array{type: string, value: string|int|float, style: int}>>  $rows
     * @param  array<int, float>  $columnWidths
     */
    protected function buildSheetXml(array $rows, array $columnWidths): string
    {
        $colsXml = '';
        if (! empty($columnWidths)) {
            $colsXml .= '<cols>';
            foreach ($columnWidths as $colIdx => $width) {
                $colNum = $colIdx + 1;
                $colsXml .= '<col min="'.$colNum.'" max="'.$colNum.'" width="'.$width.'" customWidth="1"/>';
            }
            $colsXml .= '</cols>';
        }

        $rowsXml = '';
        foreach ($rows as $rowIdx => $row) {
            $rowNum = $rowIdx + 1;
            $rowsXml .= "<row r=\"{$rowNum}\">";

            foreach ($row as $colIdx => $cell) {
                $cellRef = $this->columnIndexToLetters($colIdx).$rowNum;
                $style = (int) ($cell['style'] ?? self::STYLE_DEFAULT);

                if (($cell['type'] ?? 's') === 'n') {
                    $numVal = is_numeric($cell['value']) ? (string) $cell['value'] : '0';
                    $rowsXml .= "<c r=\"{$cellRef}\" s=\"{$style}\" t=\"n\"><v>{$numVal}</v></c>";
                } else {
                    $textVal = $this->escapeXml((string) ($cell['value'] ?? ''));
                    $rowsXml .= "<c r=\"{$cellRef}\" s=\"{$style}\" t=\"inlineStr\"><is><t xml:space=\"preserve\">{$textVal}</t></is></c>";
                }
            }

            $rowsXml .= '</row>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .$colsXml
            ."<sheetData>{$rowsXml}</sheetData>"
            .'</worksheet>';
    }

    protected function columnIndexToLetters(int $index): string
    {
        $letters = '';
        $num = $index + 1;

        while ($num > 0) {
            $remainder = ($num - 1) % 26;
            $letters = chr(65 + $remainder).$letters;
            $num = intdiv($num - 1, 26);
        }

        return $letters;
    }

    protected function escapeXml(string $value): string
    {
        $cleaned = preg_replace('/[^\x{0009}\x{000A}\x{000D}\x{0020}-\x{D7FF}\x{E000}-\x{FFFD}]+/u', '', $value) ?? $value;

        return htmlspecialchars($cleaned, ENT_XML1 | ENT_COMPAT, 'UTF-8');
    }

    /**
     * Kemas daftar file menjadi arsip ZIP standar (tanpa ekstensi ext-zip).
     *
     * @param  array<string, string>  $files
     */
    protected function packZipArchive(array $files): string
    {
        $localData = '';
        $centralDir = '';
        $offset = 0;
        $entryCount = 0;

        foreach ($files as $path => $content) {
            $compressed = gzdeflate($content, 6);
            $crc = crc32($content) & 0xFFFFFFFF;
            $uncompressedSize = strlen($content);
            $compressedSize = strlen($compressed);
            $nameLength = strlen($path);

            // Local file header (30 bytes + filename + compressed payload)
            $localHeader = pack(
                'VvvvvvVVVvv',
                0x04034B50,
                20,
                0x0800,
                8,
                0,
                0,
                $crc,
                $compressedSize,
                $uncompressedSize,
                $nameLength,
                0
            );

            $localData .= $localHeader.$path.$compressed;

            // Central directory file header (46 bytes + filename)
            $centralHeader = pack(
                'VvvvvvvVVVvvvvvVV',
                0x02014B50,
                20,
                20,
                0x0800,
                8,
                0,
                0,
                $crc,
                $compressedSize,
                $uncompressedSize,
                $nameLength,
                0,
                0,
                0,
                0,
                0,
                $offset
            );

            $centralDir .= $centralHeader.$path;
            $offset += strlen($localHeader) + $nameLength + $compressedSize;
            $entryCount++;
        }

        $centralDirSize = strlen($centralDir);

        // End of central directory record (22 bytes)
        $eocd = pack(
            'VvvvvVVv',
            0x06054B50,
            0,
            0,
            $entryCount,
            $entryCount,
            $centralDirSize,
            $offset,
            0
        );

        return $localData.$centralDir.$eocd;
    }
}
