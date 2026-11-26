<?php

class SimplePdf
{
    private $pages = array();
    private $currentPage = -1;
    private $width = 595;
    private $height = 842;

    public function addPage()
    {
        $this->pages[] = '';
        $this->currentPage = count($this->pages) - 1;
    }

    public function text($x, $top, $text, $size = 10, $bold = false, $color = array(0.08, 0.13, 0.2))
    {
        $this->ensurePage();
        $font = $bold ? 'F2' : 'F1';
        $encoded = $this->encodeText($text);
        $y = $this->height - $top - $size;
        $this->command(
            'BT /' . $font . ' ' . $this->number($size) . ' Tf '
            . $this->color($color) . ' rg 1 0 0 1 '
            . $this->number($x) . ' ' . $this->number($y)
            . ' Tm (' . $encoded . ') Tj ET'
        );
    }

    public function line($x1, $top1, $x2, $top2, $color = array(0.84, 0.88, 0.92), $width = 1)
    {
        $this->ensurePage();
        $this->command(
            $this->color($color) . ' RG ' . $this->number($width) . ' w '
            . $this->number($x1) . ' ' . $this->number($this->height - $top1) . ' m '
            . $this->number($x2) . ' ' . $this->number($this->height - $top2) . ' l S'
        );
    }

    public function rect($x, $top, $width, $height, $color)
    {
        $this->ensurePage();
        $y = $this->height - $top - $height;
        $this->command(
            $this->color($color) . ' rg '
            . $this->number($x) . ' ' . $this->number($y) . ' '
            . $this->number($width) . ' ' . $this->number($height) . ' re f'
        );
    }

    public function output()
    {
        if (!$this->pages) {
            $this->addPage();
        }

        $objects = array();
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';

        $kids = array();
        foreach ($this->pages as $index => $content) {
            $pageId = 5 + ($index * 2);
            $contentId = $pageId + 1;
            $kids[] = $pageId . ' 0 R';
            $objects[$pageId] =
                '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 ' . $this->width . ' ' . $this->height . '] '
                . '/Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> '
                . '/Contents ' . $contentId . ' 0 R >>';
            $objects[$contentId] = '<< /Length ' . strlen($content) . " >>\nstream\n" . $content . "endstream";
        }
        $objects[2] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . count($kids) . ' >>';
        ksort($objects);

        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = array(0);
        $maxId = max(array_keys($objects));
        for ($id = 1; $id <= $maxId; $id++) {
            $offsets[$id] = strlen($pdf);
            $pdf .= $id . " 0 obj\n" . $objects[$id] . "\nendobj\n";
        }

        $xref = strlen($pdf);
        $pdf .= "xref\n0 " . ($maxId + 1) . "\n";
        $pdf .= "0000000000 65535 f \n";
        for ($id = 1; $id <= $maxId; $id++) {
            $pdf .= sprintf('%010d 00000 n ', $offsets[$id]) . "\n";
        }
        $pdf .= 'trailer << /Size ' . ($maxId + 1) . " /Root 1 0 R >>\n";
        $pdf .= "startxref\n" . $xref . "\n%%EOF";
        return $pdf;
    }

    private function ensurePage()
    {
        if ($this->currentPage < 0) {
            $this->addPage();
        }
    }

    private function command($command)
    {
        $this->pages[$this->currentPage] .= $command . "\n";
    }

    private function encodeText($text)
    {
        $text = str_replace(array("\r", "\n", "\t"), ' ', (string) $text);
        $encoded = iconv('UTF-8', 'Windows-1252//TRANSLIT', $text);
        if ($encoded === false) {
            $encoded = preg_replace('/[^\x20-\x7E]/', '?', $text);
        }
        return str_replace(array('\\', '(', ')'), array('\\\\', '\\(', '\\)'), $encoded);
    }

    private function color($color)
    {
        return $this->number($color[0]) . ' ' . $this->number($color[1]) . ' ' . $this->number($color[2]);
    }

    private function number($value)
    {
        return rtrim(rtrim(number_format((float) $value, 2, '.', ''), '0'), '.');
    }
}

function pdf_wrap_text($text, $maxLength)
{
    $words = preg_split('/\s+/u', trim((string) $text));
    $lines = array();
    $line = '';
    foreach ($words as $word) {
        $candidate = $line === '' ? $word : $line . ' ' . $word;
        if (mb_strlen($candidate, 'UTF-8') <= $maxLength) {
            $line = $candidate;
            continue;
        }
        if ($line !== '') {
            $lines[] = $line;
        }
        $line = $word;
    }
    if ($line !== '') {
        $lines[] = $line;
    }
    return $lines ?: array('');
}
