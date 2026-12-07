<?php

final class ReportPdf
{
    private const LEFT = 36;
    private const RIGHT = 576;
    private const TABLE_TOP = 682;
    private const TABLE_BOTTOM = 52;
    private const LINE_HEIGHT = 12;

    /**
     * Las columnas indican [título, ancho en puntos, alineación a la derecha opcional].
     * Las filas contienen texto en el mismo orden que las columnas.
     */
    public static function render(string $title, string $scope, string $summary, array $columns, array $rows): string
    {
        $pageHeader = self::text(36, 750, 'NóminaPay', 'F2', 11)
            . self::text(36, 724, $title, 'F2', 20)
            . self::text(36, 706, $scope)
            . self::text(36, 692, $summary)
            . "0.92 0.94 0.97 rg 36 662 540 20 re f 0.12 0.17 0.24 rg\n";

        $x = self::LEFT;
        foreach ($columns as [$label, $width]) {
            $pageHeader .= self::text($x + 6, self::TABLE_TOP - 13, $label, 'F2');
            $x += $width;
        }

        $pages = [];
        $page = $pageHeader;
        $y = self::TABLE_TOP - 20;
        if (!$rows) {
            $page .= self::text(42, $y - 17, 'Sin registros para este reporte.');
        }

        foreach ($rows as $row) {
            $cells = [];
            $lineCount = 1;
            foreach ($columns as $index => $column) {
                $text = self::encode($row[$index]);
                $maxChars = (int)floor(($column[1] - 12) / 5.4);
                $lines = explode("\n", wordwrap($text, $maxChars, "\n", true));
                $cells[] = $lines;
                $lineCount = max($lineCount, count($lines));
            }

            $height = $lineCount * self::LINE_HEIGHT + 8;
            if ($y - $height < self::TABLE_BOTTOM) {
                $pages[] = $page;
                $page = $pageHeader;
                $y = self::TABLE_TOP - 20;
            }

            $x = self::LEFT;
            foreach ($columns as $index => $column) {
                $width = $column[1];
                foreach ($cells[$index] as $line => $value) {
                    $left = !empty($column[2]) ? $x + $width - 6 - strlen($value) * 5.4 : $x + 6;
                    $page .= self::encodedText($left, $y - 13 - $line * self::LINE_HEIGHT, $value, 'F3', 9);
                }
                $x += $width;
            }
            $y -= $height;
            $page .= "0.87 0.90 0.94 RG " . self::LEFT . " $y m " . self::RIGHT . " $y l S\n";
        }
        $pages[] = $page;

        return self::document($pages);
    }

    private static function encode(string $text): string
    {
        $text = preg_replace('/[\p{C}\s]+/u', ' ', $text) ?? '';
        return mb_convert_encoding(trim($text), 'Windows-1252', 'UTF-8');
    }

    private static function text(float $x, int $y, string $value, string $font = 'F1', int $size = 9): string
    {
        return self::encodedText($x, $y, self::encode($value), $font, $size);
    }

    private static function encodedText(float $x, int $y, string $text, string $font, int $size): string
    {
        $escaped = strtr($text, ['\\' => '\\\\', '(' => '\\(', ')' => '\\)']);
        return sprintf("BT /%s %d Tf %.2F %d Td (%s) Tj ET\n", $font, $size, $x, $y, $escaped);
    }

    private static function document(array $pages): string
    {
        $objects = [
            1 => '<< /Type /Catalog /Pages 2 0 R >>',
            2 => '',
            3 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
            4 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>',
            5 => '<< /Type /Font /Subtype /Type1 /BaseFont /Courier /Encoding /WinAnsiEncoding >>',
        ];
        $pageRefs = [];
        $pageCount = count($pages);
        foreach ($pages as $index => $contents) {
            $pageId = count($objects) + 1;
            $streamId = $pageId + 1;
            $contents .= self::text(36, 33, 'Página ' . ($index + 1) . ' de ' . $pageCount);
            $pageRefs[] = "$pageId 0 R";
            $objects[$pageId] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] '
                . '/Resources << /Font << /F1 3 0 R /F2 4 0 R /F3 5 0 R >> >> '
                . "/Contents $streamId 0 R >>";
            $objects[$streamId] = '<< /Length ' . strlen($contents) . " >>\nstream\n" . $contents . 'endstream';
        }
        $objects[2] = "<< /Type /Pages /Count $pageCount /Kids [" . implode(' ', $pageRefs) . '] >>';

        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $xref = "xref\n0 " . (count($objects) + 1) . "\n0000000000 65535 f \n";
        foreach ($objects as $id => $object) {
            $xref .= sprintf("%010d 00000 n \n", strlen($pdf));
            $pdf .= "$id 0 obj\n$object\nendobj\n";
        }

        return $pdf . $xref . 'trailer << /Size ' . (count($objects) + 1)
            . " /Root 1 0 R >>\nstartxref\n" . strlen($pdf) . "\n%%EOF\n";
    }
}
