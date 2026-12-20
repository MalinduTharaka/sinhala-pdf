# Sinhala PDF for Laravel

Generate PDFs in Laravel with **perfectly rendered Sinhala** (කෙ, ශ්‍රී, ක්‍ෂ්‍ර, ප්‍රයෝජන, ව්‍යාපාර...) and full HTML/CSS support.

Built on Chromium through [spatie/browsershot](https://github.com/spatie/browsershot), so Sinhala is shaped by HarfBuzz, the same engine Google Chrome uses. Any Sinhala font works, including fonts that PHP-only PDF libraries cannot read.

## Features

- Correct Sinhala shaping: vowel signs, conjuncts, rakaransaya, yansaya
- Tables, borders, colspan and rowspan, background colors, gradients
- Images (base64 or URL), SVG, QR codes and barcodes as SVG
- Flexbox and CSS grid
- Header, footer and page numbers on every page
- Page breaks, repeating table headers, A4/A3/Letter, portrait or landscape, custom margins
- Use your own fonts: just drop them in a folder (`.ttf`, `.otf`, `.woff`, `.woff2`, variable fonts too)
- Simple dompdf-like API: `loadView()`, `download()`, `stream()`

## Requirements

- PHP 8.1+
- Laravel 10, 11 or 12
- Node.js (LTS) and npm
- Puppeteer (which downloads Chrome)

## Installation

### 1. Install the package

```bash
composer require msof/sinhala-pdf
```

### 2. Install Node.js and Puppeteer

Install Node.js LTS from https://nodejs.org, then:

```bash
npm install -g puppeteer
```

### 3. Add your Sinhala font

Download a font from [Google Fonts](https://fonts.google.com/?subset=sinhala) (for example **Noto Sans Sinhala**) and copy the `.ttf` files into:

```
storage/app/sinhala-fonts
```

For example `NotoSansSinhala-Regular.ttf` and `NotoSansSinhala-Bold.ttf`. Variable fonts also work.

### 4. Tell the package where Puppeteer is (if needed)

If Node cannot find Puppeteer, add this to your `.env`. Get the path from `npm root -g`.

```env
# Windows (use forward slashes)
SINHALA_PDF_NODE_MODULES="C:/Users/YourName/AppData/Roaming/npm/node_modules"

# Linux / macOS
SINHALA_PDF_NODE_MODULES=/usr/lib/node_modules
```

Then run `php artisan config:clear`.

### 5. Check your setup

```bash
php artisan sinhala-pdf:check
```

It lists your fonts and checks Node and npm.

## Usage

```php
use Msof\SinhalaPdf\Facades\SinhalaPdf;

Route::get('/invoice', function () {
    return SinhalaPdf::loadView('invoice', ['customer' => 'කසුන් පෙරේරා'])
        ->setPaper('A4', 'P')
        ->setMargins(15, 12, 18, 12)
        ->setFooter('<div style="text-align:center">ස්තූතියි!</div>')
        ->setPageNumbers('පිටුව {page} / {pages}', 'right')
        ->stream('invoice.pdf');
});
```

You do not need to set `font-family`. The package applies your default font to the whole document.

### Methods

| Method                                         | Description                                                          |
| ---------------------------------------------- | -------------------------------------------------------------------- |
| `loadView($view, $data = [])`                  | Render a Blade view                                                  |
| `loadHtml($html)`                              | Use a raw HTML string                                                |
| `setPaper($format = 'A4', $orientation = 'P')` | `A4`, `A3`, `Letter`...; `P` portrait or `L` landscape               |
| `setMargins($top, $right, $bottom, $left)`     | Margins in millimetres                                               |
| `setHeader($html)`                             | HTML repeated at the top of every page                               |
| `setFooter($html)`                             | HTML repeated at the bottom of every page                            |
| `setPageNumbers($format, $position)`           | e.g. `'Page {page} / {pages}'`; position `left`, `center` or `right` |
| `withBrowsershot(fn ($b) => ...)`              | Access the underlying Browsershot instance                           |
| `output()`                                     | Returns the PDF as a string                                          |
| `save($path)`                                  | Saves the PDF to a file                                              |
| `download($name)`                              | Returns a download response                                          |
| `stream($name)`                                | Shows the PDF in the browser                                         |

### Images

Embed images as base64 so the PDF never depends on an HTTP request back to your own server (this avoids hangs with `php artisan serve`):

```blade
@php
    $logo = 'data:image/png;base64,' . base64_encode(file_get_contents(public_path('logo/logo.png')));
@endphp

<img src="{{ $logo }}" height="150" alt="">
```

### Repeating table headers and page breaks

```css
thead {
  display: table-header-group;
}
tr {
  break-inside: avoid;
}
.new-page {
  break-before: page;
}
```

### Using a different font

Put the font file in `storage/app/sinhala-fonts`, then publish the config and set the family name:

```bash
php artisan vendor:publish --tag=sinhala-pdf-config
```

```php
// config/sinhala-pdf.php
'default_font' => 'NotoSerifSinhala',
```

The family name is the file name before `-Regular`, `-Bold` and so on. `php artisan sinhala-pdf:check` shows it.

## Configuration

`config/sinhala-pdf.php`:

| Key            | Default                     | Description                                           |
| -------------- | --------------------------- | ----------------------------------------------------- |
| `font_path`    | `storage/app/sinhala-fonts` | Font folder                                           |
| `default_font` | `NotoSansSinhala`           | Default font family                                   |
| `paper`        | `A4`                        | Default paper size                                    |
| `orientation`  | `P`                         | `P` or `L`                                            |
| `margins`      | `[15, 15, 15, 15]`          | Top, right, bottom, left (mm)                         |
| `node_binary`  | `null`                      | Path to `node` (auto-detected)                        |
| `npm_binary`   | `null`                      | Path to `npm` (auto-detected)                         |
| `chrome_path`  | `null`                      | Path to a Chrome executable                           |
| `node_modules` | `null`                      | Path to global `node_modules`                         |
| `timeout`      | `60`                        | Seconds before PDF generation fails                   |
| `no_sandbox`   | `false`                     | Set `true` on Linux when running as root or in Docker |

Environment variables: `SINHALA_PDF_NODE`, `SINHALA_PDF_NPM`, `SINHALA_PDF_CHROME`, `SINHALA_PDF_NODE_MODULES`.

## Linux server setup (Ubuntu)

```bash
sudo apt update
sudo apt install -y nodejs npm
sudo npm install -g puppeteer --unsafe-perm=true

# Libraries Chrome needs
sudo apt install -y libnss3 libatk-bridge2.0-0 libcups2 libxkbcommon0 libxcomposite1 \
  libxdamage1 libxrandr2 libgbm1 libpango-1.0-0 libcairo2 libasound2t64
```

On Ubuntu 22.04 or older use `libasound2` instead of `libasound2t64`.

Puppeteer stores Chrome in the cache folder of the user who installed it. If your web server runs as another user (for example `www-data`), set the Chrome path in `.env`:

```env
SINHALA_PDF_CHROME=/path/to/chrome
SINHALA_PDF_NODE_MODULES=/usr/lib/node_modules
```

If the app runs as root or in Docker, set `'no_sandbox' => true` in the config.

## Tips

- Each PDF starts Chrome and takes about 1 to 3 seconds. For bulk PDFs or emails, generate them in a queued job.
- With a header or footer, keep top and bottom margins at 15 mm or more.
- Run `php artisan sinhala-pdf:check` first when something does not work.

## Troubleshooting

| Problem                                     | Fix                                                                                   |
| ------------------------------------------- | ------------------------------------------------------------------------------------- |
| `Cannot find module 'puppeteer'`            | Set `SINHALA_PDF_NODE_MODULES` to the output of `npm root -g`                         |
| `The environment file is invalid` (Windows) | Use forward slashes in `.env` paths                                                   |
| `Could not find Chrome`                     | Run `npx puppeteer browsers install chrome` or set `SINHALA_PDF_CHROME`               |
| Blank page or hang with an image            | Use a base64 image instead of `asset()`                                               |
| Sinhala shown as boxes                      | The font file has no Sinhala glyphs. Use a Sinhala font and check `sinhala-pdf:check` |
| `No font files found`                       | Put fonts in `storage/app/sinhala-fonts`                                              |

## Testing

```bash
composer install
vendor/bin/phpunit
```

## Fonts and licensing

This package does not ship fonts for your application. Download fonts yourself and check their license. Fonts from Google Fonts are open source (mostly SIL OFL).

## License

MIT. See [LICENSE](LICENSE).
