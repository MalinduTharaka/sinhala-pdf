<?php

namespace Msof\SinhalaPdf\Console;

use Illuminate\Console\Command;
use Msof\SinhalaPdf\SinhalaPdf;
use Symfony\Component\Process\Process;

class CheckFontsCommand extends Command
{
    protected $signature   = 'sinhala-pdf:check';
    protected $description = 'Check Sinhala fonts and the Node/Chromium setup';

    public function handle(): int
    {
        $ok = true;

        // Fonts
        $dir = config('sinhala-pdf.font_path');
        $this->info("Font folder: {$dir}");

        $fonts = is_dir($dir) ? SinhalaPdf::discoverFonts($dir) : [];
        if (!$fonts) {
            $this->error('No fonts found. Put .ttf/.otf/.woff/.woff2 files in that folder.');
            $ok = false;
        } else {
            $this->table(['File', 'CSS font-family', 'Weight', 'Style', 'Variable'], array_map(fn($f) => [
                basename($f['file']),
                $f['family'],
                $f['weight'],
                $f['style'],
                $f['variable'] ? 'yes' : 'no',
            ], $fonts));
        }

        // Node / npm
        foreach ([
            'node' => config('sinhala-pdf.node_binary') ?: 'node',
            'npm'  => config('sinhala-pdf.npm_binary') ?: 'npm'
        ] as $label => $bin) {
            $p = new Process([$bin, '-v']);
            try {
                $p->run();
            } catch (\Throwable $e) {
                // handled below
            }
            if ($p->isSuccessful()) {
                $this->line("{$label}: ".trim($p->getOutput()));
            } else {
                $this->error("{$label} not found. Install Node.js or set SINHALA_PDF_".strtoupper($label).'.');
                $ok = false;
            }
        }

        return $ok ? self::SUCCESS : self::FAILURE;
    }
}