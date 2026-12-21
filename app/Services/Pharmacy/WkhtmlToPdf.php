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
        'C:\\Program Files\\wkhtmltopdf\\bin\\wkhtmltopdf.exe',
        'C:\\Program Files (x86)\\wkhtmltopdf\\bin\\wkhtmltopdf.exe',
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
        $tempDir = sys_get_temp_dir();
        $htmlPath = tempnam($tempDir, 'si-html-');
        $pdfPath = tempnam($tempDir, 'si-pdf-');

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
            '--dpi', (string) ($options['dpi'] ?? 96),
            '--zoom', (string) ($options['zoom'] ?? 1),
        ];

        if (! empty($options['viewport_size'])) {
            $args[] = '--viewport-size';
            $args[] = (string) $options['viewport_size'];
        }

        if (($options['smart_shrinking'] ?? false) !== true) {
            $args[] = '--disable-smart-shrinking';
        }

        $args[] = $htmlFile;
        $args[] = $pdfFile;

        try {
            file_put_contents($htmlFile, $html);

            $result = Process::timeout(60)
                ->env(['HOME' => $tempDir])
                ->run($args);

            $pdf = is_file($pdfFile) ? file_get_contents($pdfFile) : false;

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

    public function isInstalled(): bool
    {
        return $this->installed();
    }

    public function installed(): bool
    {
        try {
            $this->resolveBinary();

            return true;
        } catch (RuntimeException $e) {
            return false;
        }
    }

    public function available(): bool
    {
        return $this->installed();
    }

    public function check(): void
    {
        $this->resolveBinary();
    }

    public function ensureInstalled(): void
    {
        $this->check();
    }

    private function resolveBinary(): string
    {
        $configured = $this->binary
            ?? config('services.wkhtmltopdf.bin')
            ?? config('services.wkhtmltopdf.binary')
            ?? env('WKHTMLTOPDF_BINARY');

        if (is_string($configured) && $configured !== '') {
            $configured = trim($configured, "\"'");
            if (is_file($configured)) {
                return $configured;
            }
            // Allow bare command names resolvable on PATH.
            $onPath = $this->findOnPath($configured);
            if ($onPath !== null) {
                return $onPath;
            }
        }

        foreach (self::BINARY_CANDIDATES as $candidate) {
            if (is_file($candidate)) {
                return $candidate;
            }
        }

        $found = $this->findOnPath($this->isWindows() ? 'wkhtmltopdf.exe' : 'wkhtmltopdf');
        if ($found !== null) {
            return $found;
        }

        throw new RuntimeException(
            'wkhtmltopdf is not installed or could not be found. '.
            'Set WKHTMLTOPDF_BINARY (or services.wkhtmltopdf.bin) to the binary path, '.
            'e.g. C:\\Program Files\\wkhtmltopdf\\bin\\wkhtmltopdf.exe.'
        );
    }

    private function isWindows(): bool
    {
        return PHP_OS_FAMILY === 'Windows';
    }

    private function findOnPath(string $name): ?string
    {
        $path = getenv('PATH');
        if (! is_string($path) || $path === '') {
            return null;
        }
        $sep = $this->isWindows() ? '\\' : '/';
        foreach (explode(PATH_SEPARATOR, $path) as $dir) {
            if ($dir === '') {
                continue;
            }
            $base = rtrim($dir, $sep);
            foreach ([$name, $name.'.exe', preg_replace('/\.exe$/i', '', $name)] as $variant) {
                $candidate = $base.$sep.$variant;
                if (is_file($candidate)) {
                    return $candidate;
                }
            }
        }

        return null;
    }
}
