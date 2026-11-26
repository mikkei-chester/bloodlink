<?php

namespace App\Support\Simulation;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * DEMO DATA ONLY. A one-page PDF that says it is not real, standing in for the document a simulated
 * applicant would upload, so an administrator's "Open" link has something to open.
 */
class SampleDocument
{
    /** Write one on the private disk and return its path. The name is unique, so runs never share a file. */
    public static function store(string $folder, string $for): string
    {
        $path = $folder.'/simulated-'.Str::uuid().'.pdf';

        Storage::disk('local')->put($path, self::pdf(['SAMPLE DOCUMENT - NOT REAL', "Made by bloodlink:simulate for {$for}."]));

        return $path;
    }

    /** @param list<string> $lines plain ASCII text, one line each */
    private static function pdf(array $lines): string
    {
        $text = 'BT /F1 14 Tf 56 760 Td';
        foreach ($lines as $i => $line) {
            $escaped = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $line);
            $text .= ($i ? ' 0 -26 Td' : '')." ({$escaped}) Tj";
        }
        $text .= ' ET';

        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
            '<< /Length '.strlen($text)." >>\nstream\n{$text}\nendstream",
        ];

        // A PDF ends with a table of where each object starts, in bytes.
        $pdf = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objects as $i => $body) {
            $offsets[] = strlen($pdf);
            $pdf .= ($i + 1)." 0 obj\n{$body}\nendobj\n";
        }

        $table = strlen($pdf);
        $size = count($objects) + 1;
        $pdf .= "xref\n0 {$size}\n0000000000 65535 f \n";
        foreach ($offsets as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }

        return $pdf."trailer\n<< /Size {$size} /Root 1 0 R >>\nstartxref\n{$table}\n%%EOF\n";
    }
}
