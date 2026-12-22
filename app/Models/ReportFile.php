<?php

namespace App\Models;

use ZipArchive;

final class ReportFile
{
    public static function download(string $format, array $rows)
    {
        $headers = ['Content-Disposition' => 'attachment; filename="inventory.'.$format.'"', 'X-Content-Type-Options' => 'nosniff'];
        if ($format === 'json') {
            return response()->json($rows, 200, $headers);
        }
        $table = [array_keys($rows[0] ?? ['code' => '', 'name' => '', 'category' => '', 'unit' => '', 'available' => '', 'reserved' => '', 'loaned' => '', 'faulty' => '', 'owned' => '', 'physical' => ''])];
        if (request()->has('lang')) {
            $table[0] = array_map(fn ($column) => __('report.'.$column), $table[0]);
        }
        foreach ($rows as $row) {
            $table[] = array_values($row);
        }
        if ($format === 'csv') {
            $stream = fopen('php://memory', 'w+');
            fwrite($stream, "\xEF\xBB\xBF");
            foreach ($table as $line) {
                fputcsv($stream, array_map(fn ($v) => preg_match('/^[\p{Z}\p{C}]*[=+\-@]/u', (string) $v) ? "'".$v : $v, $line), ';', '"', '', "\r\n");
            }
            rewind($stream);
            $out = stream_get_contents($stream);
            fclose($stream);

            return response($out, 200, $headers + ['Content-Type' => 'text/csv; charset=utf-8']);
        }
        abort_unless($format === 'xlsx', 422);
        $path = tempnam(sys_get_temp_dir(), 'bkr');
        abort_unless($path, 500);
        try {
            $z = new ZipArchive;
            abort_unless($z->open($path, ZipArchive::OVERWRITE | ZipArchive::CREATE) === true, 500);
            $ns = 'http://schemas.openxmlformats.org';
            $z->addFromString('[Content_Types].xml', '<Types xmlns="'.$ns.'/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/></Types>');
            foreach (['_rels/.rels' => ['officeDocument', 'xl/workbook.xml'], 'xl/_rels/workbook.xml.rels' => ['worksheet', 'worksheets/sheet1.xml']] as $file => [$type,$target]) {
                $z->addFromString($file, '<Relationships xmlns="'.$ns.'/package/2006/relationships"><Relationship Id="rId1" Type="'.$ns.'/officeDocument/2006/relationships/'.$type.'" Target="'.$target.'"/></Relationships>');
            }
            $z->addFromString('xl/workbook.xml', '<workbook xmlns="'.$ns.'/spreadsheetml/2006/main" xmlns:r="'.$ns.'/officeDocument/2006/relationships"><sheets><sheet name="Envanter" sheetId="1" r:id="rId1"/></sheets></workbook>');
            $xml = '<worksheet xmlns="'.$ns.'/spreadsheetml/2006/main"><sheetData>';
            foreach ($table as $i => $line) {
                $xml .= '<row r="'.($i + 1).'">';
                foreach ($line as $value) {
                    $xml .= '<c t="inlineStr"><is><t xml:space="preserve">'.htmlspecialchars((string) $value, ENT_XML1 | ENT_DISALLOWED | ENT_SUBSTITUTE, 'UTF-8').'</t></is></c>';
                }
                $xml .= '</row>';
            }
            $z->addFromString('xl/worksheets/sheet1.xml', $xml.'</sheetData></worksheet>');
            abort_unless($z->close(), 500);

            return response(file_get_contents($path), 200, $headers + ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
        } finally {
            if (is_file($path)) {
                unlink($path);
            }
        }
    }
}
