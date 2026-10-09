<?php

namespace App\Services\Pharmacy;

use Illuminate\Support\Facades\Process;
use RuntimeException;

class WkhtmlToPdf
{
    public function __construct(
        private readonly string $binary = '/usr/local/bin/wkhtmltopdf',
    ) {}

    public function fromHtml(string $html): string
    {
        $htmlPath = tempnam(sys_get_temp_dir(), 'si-html-');
        $pdfPath = tempnam(sys_get_temp_dir(), 'si-pdf-');

        if ($htmlPath === false || $pdfPath === false) {
            throw new RuntimeException('Unable to create temporary files for PDF generation.');
        }

        $htmlFile = $htmlPath.'.html';
        $pdfFile = $pdfPath.'.pdf';
        @unlink($htmlPath);
        @unlink($pdfPath);

        try {
            file_put_contents($htmlFile, $html);

            $result = Process::timeout(60)->run([
                $this->binary,
                '--quiet',
                '--page-size', 'A4',
                '--orientation', 'Portrait',
                '--margin-top', '5mm',
                '--margin-bottom', '5mm',
                '--margin-left', '5mm',
                '--margin-right', '5mm',
                '--enable-local-file-access',
                '--print-media-type',
                '--disable-smart-shrinking',
                $htmlFile,
                $pdfFile,
            ]);

            if (! $result->successful() || ! is_file($pdfFile)) {
                throw new RuntimeException(
                    'wkhtmltopdf failed: '.trim($result->errorOutput() ?: $result->output() ?: 'unknown error')
                );
            }

            $pdf = file_get_contents($pdfFile);
            if ($pdf === false || $pdf === '') {
                throw new RuntimeException('wkhtmltopdf produced an empty PDF.');
            }

            return $pdf;
        } finally {
            @unlink($htmlFile);
            @unlink($pdfFile);
        }
    }
}
