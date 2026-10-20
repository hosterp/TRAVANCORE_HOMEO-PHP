<?php

namespace App\Services\Pharmacy;

use Illuminate\Support\Facades\Process;
use RuntimeException;

class WkhtmlToPdf
{
    public function __construct(
        private readonly string $binary = '/usr/local/bin/wkhtmltopdf',
    ) {}

    /**
     * @param  array{
     *     orientation?: string,
     *     page_size?: string,
     *     margin_top?: string,
     *     margin_bottom?: string,
     *     margin_left?: string,
     *     margin_right?: string,
     *     smart_shrinking?: bool,
     *     viewport_size?: string
     * }  $options
     */
    public function fromHtml(string $html, array $options = []): string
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

        $orientation = $options['orientation'] ?? 'Portrait';
        if (! in_array($orientation, ['Portrait', 'Landscape'], true)) {
            $orientation = 'Portrait';
        }

        $pageSize = $options['page_size'] ?? 'A4';
        $args = [
            $this->binary,
            '--quiet',
            '--page-size', $pageSize,
            '--orientation', $orientation,
            '--margin-top', $options['margin_top'] ?? '5mm',
            '--margin-bottom', $options['margin_bottom'] ?? '5mm',
            '--margin-left', $options['margin_left'] ?? '5mm',
            '--margin-right', $options['margin_right'] ?? '5mm',
            '--enable-local-file-access',
            '--print-media-type',
        ];

        if (! empty($options['viewport_size'])) {
            $args[] = '--viewport-size';
            $args[] = (string) $options['viewport_size'];
        }

        // Keep existing invoice PDFs stable unless a caller opts into smart shrinking.
        if (($options['smart_shrinking'] ?? false) !== true) {
            $args[] = '--disable-smart-shrinking';
        }

        $args[] = $htmlFile;
        $args[] = $pdfFile;

        try {
            file_put_contents($htmlFile, $html);

            $result = Process::timeout(60)->run($args);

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
