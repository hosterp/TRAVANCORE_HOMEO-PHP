<?php

namespace App\Services\Pharmacy;

use Illuminate\Support\Facades\Process;
use RuntimeException;

class WkhtmlToPdf
{
    /**
     * @var list<string>
     */
    private const BINARY_CANDIDATES = [
        '/usr/local/bin/wkhtmltopdf',
        '/usr/bin/wkhtmltopdf',
    ];

    public function __construct(
        private readonly ?string $binary = null,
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
     *     viewport_size?: string,
     *     dpi?: int,
     *     zoom?: float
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
            $this->resolveBinary(),
            '--quiet',
            '--page-size', $pageSize,
            '--orientation', $orientation,
            '--margin-top', $options['margin_top'] ?? '5mm',
            '--margin-bottom', $options['margin_bottom'] ?? '5mm',
            '--margin-left', $options['margin_left'] ?? '5mm',
            '--margin-right', $options['margin_right'] ?? '5mm',
            '--enable-local-file-access',
            '--print-media-type',
            // 1 px = 0.75 pt: keep the page at 100% so the CSS millimetre box lands where drawn.
            '--dpi', (string) ($options['dpi'] ?? 96),
            '--zoom', (string) ($options['zoom'] ?? 1),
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

            // PHP-FPM workers often have no writable HOME, which makes wkhtmltopdf's Qt fail.
            $result = Process::timeout(60)
                ->env(['HOME' => sys_get_temp_dir()])
                ->run($args);

            $pdf = is_file($pdfFile) ? file_get_contents($pdfFile) : false;

            // wkhtmltopdf exits non-zero for non-fatal asset warnings while still writing a valid PDF.
            if ($pdf === false || ! str_starts_with($pdf, '%PDF')) {
                throw new RuntimeException(
                    'wkhtmltopdf failed: '.trim($result->errorOutput() ?: $result->output() ?: 'unknown error')
                );
            }

            return $pdf;
        } finally {
            @unlink($htmlFile);
            @unlink($pdfFile);
        }
    }

    private function resolveBinary(): string
    {
        $configured = $this->binary ?? config('services.wkhtmltopdf.binary');
        if (is_string($configured) && $configured !== '') {
            return $configured;
        }

        foreach (self::BINARY_CANDIDATES as $candidate) {
            if (is_executable($candidate)) {
                return $candidate;
            }
        }

        return self::BINARY_CANDIDATES[0];
    }
}
