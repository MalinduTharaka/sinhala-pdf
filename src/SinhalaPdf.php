<?php

namespace Msof\SinhalaPdf;

use Illuminate\Support\Facades\View;
use RuntimeException;
use Spatie\Browsershot\Browsershot;

class SinhalaPdf
{
    protected string  $html               = '';
    protected ?string $header             = null;
    protected ?string $footer             = null;
    protected ?string $format             = null;
    protected ?string $orientation        = null;
    protected ?array  $margins            = null;
    protected array   $callbacks          = [];
    protected ?string $pageNumbers        = null;
    protected string  $pageNumberPosition = 'center';
    protected ?array  $paperSize          = null;

    public function loadView(string $view, array $data = []): static
    {
        $this->html = View::make($view, $data)->render();
        return $this;
    }

    public function loadHtml(string $html): static
    {
        $this->html = $html;
        return $this;
    }

    /** Custom page size in millimetres, e.g. setPaperSize(52, 27) for a label. */
    public function setPaperSize(float $width, float $height): static
    {
        $this->paperSize = [$width, $height];
        return $this;
    }

    /** Margins in millimetres. */
    public function setMargins(float $top, float $right, float $bottom, float $left): static
    {
        $this->margins = [$top, $right, $bottom, $left];
        return $this;
    }

    /** Use <span class="pageNumber"></span> and <span class="totalPages"></span> in header/footer. */
    public function setHeader(string $html): static
    {
        $this->header = $html;
        return $this;
    }

    public function setFooter(string $html): static
    {
        $this->footer = $html;
        return $this;
    }

    /**
     * Page numbers, e.g. setPageNumbers('පිටුව {page} / {pages}', 'center').
     * Position: left, center or right (printed in the bottom margin).
     */
    public function setPageNumbers(string $format = 'Page {page} / {pages}', string $position = 'center'): static
    {
        $this->pageNumbers        = $format;
        $this->pageNumberPosition = in_array($position, ['left', 'center', 'right'], true) ? $position : 'center';
        return $this;
    }

    /** Access the raw Browsershot instance: ->withBrowsershot(fn ($b) => $b->scale(0.9)) */
    public function withBrowsershot(callable $callback): static
    {
        $this->callbacks[] = $callback;
        return $this;
    }

    // ---------------------------------------------------------------- fonts

    /**
     * "NotoSansSinhala-Bold.ttf"            => ['NotoSansSinhala', '700', 'normal', false]
     * "NotoSansSinhala[wdth,wght].ttf"      => ['NotoSansSinhala', '100 900', 'normal', true]
     */
    public static function parseFontFile(string $file): array
    {
        $base = pathinfo($file, PATHINFO_FILENAME);

        // Variable fonts
        if (str_contains($base, '[') || stripos($base, 'VariableFont') !== false) {
            $family = preg_replace('/(\[.*\]|[-_ ]?VariableFont.*)$/i', '', $base);
            $italic = stripos($base, 'Italic') !== false;
            return [$family, '100 900', $italic ? 'italic' : 'normal', true];
        }

        $weights = [
            'thin'       => 100,
            'extralight' => 200,
            'light'      => 300,
            'regular'    => 400,
            'medium'     => 500,
            'semibold'   => 600,
            'bold'       => 700,
            'extrabold'  => 800,
            'black'      => 900,
        ];

        if (preg_match('/^(.+?)[-_ ]([A-Za-z]+)$/', $base, $m)) {
            $word  = strtolower($m[2]);
            $style = str_contains($word, 'italic') ? 'italic' : 'normal';
            $word  = str_replace('italic', '', $word);

            if ($word === '' || isset($weights[$word])) {
                return [$m[1], (string) ($weights[$word] ?? 400), $style, false];
            }
        }

        return [$base, '400', 'normal', false];
    }

    public static function discoverFonts(string $dir): array
    {
        $fonts = [];
        $dir   = rtrim($dir, '/\\');

        foreach (scandir($dir) ?: [] as $name) {
            if (!preg_match('/\.(ttf|otf|woff2?)$/i', $name)) {
                continue;
            }

            $file                                 = $dir.DIRECTORY_SEPARATOR.$name;
            [$family, $weight, $style, $variable] = static::parseFontFile($file);
            $fonts[]                              = compact('file', 'family', 'weight', 'style', 'variable');
        }

        return $fonts;
    }

    public function fontFaceCss(?string $onlyFamily = null): string
    {
        $dir = config('sinhala-pdf.font_path');

        if (!is_dir($dir)) {
            throw new RuntimeException("Sinhala font folder not found: {$dir}");
        }

        $formats = [
            'ttf'   => ['font/ttf', 'truetype'],
            'otf'   => ['font/otf', 'opentype'],
            'woff'  => ['font/woff', 'woff'],
            'woff2' => ['font/woff2', 'woff2']
        ];

        $css = '';
        foreach (static::discoverFonts($dir) as $font) {
            if ($onlyFamily && strcasecmp($font['family'], $onlyFamily) !== 0) {
                continue;
            }

            $ext             = strtolower(pathinfo($font['file'], PATHINFO_EXTENSION));
            [$mime, $format] = $formats[$ext];
            $data            = base64_encode(file_get_contents($font['file']));

            $css .= "@font-face{font-family:'{$font['family']}';font-weight:{$font['weight']};"
                ."font-style:{$font['style']};src:url(data:{$mime};base64,{$data}) format('{$format}');}\n";
        }

        if ($css === '') {
            throw new RuntimeException("No font files found in: {$dir}");
        }

        return $css;
    }

    public function defaultFamily(): string
    {
        $wanted = config('sinhala-pdf.default_font');
        $fonts  = static::discoverFonts(config('sinhala-pdf.font_path'));

        foreach ($fonts as $font) {
            if (strcasecmp($font['family'], $wanted) === 0) {
                return $font['family'];
            }
        }

        if (!$fonts) {
            throw new RuntimeException('No font files found in: '.config('sinhala-pdf.font_path'));
        }

        return $fonts[0]['family'];
    }

    // ------------------------------------------------------------- building

    protected function pageNumberCss(string $family): string
    {
        if ($this->pageNumbers === null) {
            return '';
        }

        $parts   = preg_split('/(\{page\}|\{pages\})/', $this->pageNumbers, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);
        $content = [];
        foreach ($parts as $part) {
            $content[] = match ($part) {
                '{page}'  => 'counter(page)',
                '{pages}' => 'counter(pages)',
                default   => '"'.addcslashes($part, "\"\\\n").'"',
            };
        }

        return '@page{@bottom-'.$this->pageNumberPosition.'{content:'.implode(' ', $content)
            .";font-family:'{$family}',sans-serif;font-size:10px;}}\n";
    }

    protected function buildHtml(): string
    {
        $family = $this->defaultFamily();

        $css = $this->fontFaceCss()
            ."html,body{font-family:'{$family}',sans-serif;}\n"
            ."body{-webkit-print-color-adjust:exact;print-color-adjust:exact;}\n"
            .".sinhala-pdf-layout{width:100%;border-collapse:collapse;}\n"
            .".sinhala-pdf-layout>thead>tr>td,.sinhala-pdf-layout>tfoot>tr>td,.sinhala-pdf-layout>tbody>tr>td{padding:0;}\n"
            .".sinhala-pdf-layout>thead>tr>td,.sinhala-pdf-layout>tfoot>tr>td{font-size:10px;}\n"
            .$this->pageNumberCss($family);

        $start = '';
        $end   = '';
        if ($this->header !== null || $this->footer !== null) {
            $start = '<table class="sinhala-pdf-layout">'
                .($this->header !== null ? '<thead><tr><td>'.$this->header.'</td></tr></thead>' : '')
                .($this->footer !== null ? '<tfoot><tr><td>'.$this->footer.'</td></tr></tfoot>' : '')
                .'<tbody><tr><td>';
            $end   = '</td></tr></tbody></table>';
        }

        if (stripos($this->html, '</head>') !== false) {
            $html = preg_replace('/<\/head>/i', '<style>'.addcslashes($css, '\\$').'</style></head>', $this->html, 1);

            if ($start !== '') {
                $html = preg_replace('/(<body[^>]*>)/i', '$1'.addcslashes($start, '\\$'), $html, 1);
                $pos  = strripos($html, '</body>');
                $html = $pos !== false
                    ? substr_replace($html, $end, $pos, 0)
                    : $html.$end;
            }

            return $html;
        }

        return '<!DOCTYPE html><html><head><meta charset="utf-8"><style>'.$css.'</style></head><body>'
            .$start.$this->html.$end.'</body></html>';
    }


    public function browsershot(): Browsershot
    {
        $b = Browsershot::html($this->buildHtml())
            ->showBackground()
            ->timeout((int) config('sinhala-pdf.timeout'));

        if ($this->paperSize) {
            $b->paperSize($this->paperSize[0], $this->paperSize[1], 'mm');
        } else {
            $b->format($this->format ?? config('sinhala-pdf.paper'))
                ->landscape(($this->orientation ?? config('sinhala-pdf.orientation')) === 'L');
        }

        [$t, $r, $bm, $l] = $this->margins ?? config('sinhala-pdf.margins');
        $b->margins($t, $r, $bm, $l, 'mm');

        if ($v = config('sinhala-pdf.node_binary')) {
            $b->setNodeBinary($v);
        }
        if ($v = config('sinhala-pdf.npm_binary')) {
            $b->setNpmBinary($v);
        }
        if ($v = config('sinhala-pdf.chrome_path')) {
            $b->setChromePath($v);
        }
        if ($v = config('sinhala-pdf.node_modules')) {
            $b->setNodeModulePath($v);
        }
        if (config('sinhala-pdf.no_sandbox')) {
            $b->noSandbox();
        }

        foreach ($this->callbacks as $callback) {
            $callback($b);
        }

        return $b;
    }

    public function output(): string
    {
        return $this->browsershot()->pdf();
    }

    public function save(string $path): bool
    {
        return file_put_contents($path, $this->output()) !== false;
    }

    public function download(string $name = 'document.pdf')
    {
        return response($this->output(), 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$name.'"',
        ]);
    }

    public function stream(string $name = 'document.pdf')
    {
        return response($this->output(), 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$name.'"',
        ]);
    }
}