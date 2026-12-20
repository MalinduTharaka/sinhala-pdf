<?php

return [
    // Folder where users put their downloaded Sinhala fonts (ttf, otf, woff, woff2)
    'font_path'    => storage_path('app/sinhala-fonts'),

    // Font family used for the whole document (matched against the file names)
    'default_font' => 'NotoSansSinhala',

    'paper'        => 'A4',
    'orientation'  => 'P',            // P or L
    'margins'      => [15, 15, 15, 15], // top, right, bottom, left (mm)

    // Chromium / Node settings (null = auto-detect)
    'node_binary'  => env('SINHALA_PDF_NODE'),   // e.g. C:\Program Files\nodejs\node.exe
    'npm_binary'   => env('SINHALA_PDF_NPM'),
    'chrome_path'  => env('SINHALA_PDF_CHROME'),
    'node_modules' => env('SINHALA_PDF_NODE_MODULES'),

    'timeout'      => 60,
    'no_sandbox'   => false, // set true on Linux servers running as root / Docker
];