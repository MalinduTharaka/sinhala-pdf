<?php

namespace Msof\SinhalaPdf\Tests;

use Msof\SinhalaPdf\Facades\SinhalaPdf;
use Msof\SinhalaPdf\SinhalaPdf as Engine;
use RuntimeException;
use Symfony\Component\Process\Process;

class SinhalaPdfTest extends TestCase
{
    public function test_font_name_parsing(): void
    {
        $this->assertSame(['NotoSansSinhala', '400', 'normal', false], Engine::parseFontFile('NotoSansSinhala-Regular.ttf'));
        $this->assertSame(['NotoSansSinhala', '700', 'normal', false], Engine::parseFontFile('NotoSansSinhala-Bold.ttf'));
        $this->assertSame(['NotoSansSinhala', '100 900', 'normal', true], Engine::parseFontFile('NotoSansSinhala[wdth,wght].ttf'));
        $this->assertSame(['NotoSansSinhala', '100 900', 'normal', true], Engine::parseFontFile('NotoSansSinhala-VariableFont_wdth,wght.ttf'));
    }

    public function test_font_face_css_is_generated(): void
    {
        $css = SinhalaPdf::fontFaceCss();

        $this->assertStringContainsString("font-family:'NotoSansSinhala'", $css);
        $this->assertStringContainsString('base64,', $css);
    }

    public function test_it_fails_clearly_when_font_folder_is_missing(): void
    {
        config(['sinhala-pdf.font_path' => '/does/not/exist']);

        $this->expectException(RuntimeException::class);
        SinhalaPdf::fontFaceCss();
    }

    public function test_it_generates_a_pdf(): void
    {
        $node = new Process(['node', '-v']);
        try {
            $node->run();
        } catch (\Throwable $e) {
        }
        if (!$node->isSuccessful()) {
            $this->markTestSkipped('Node.js is not available.');
        }

        $pdf = SinhalaPdf::loadHtml('<p>කෙළින්, ශ්‍රී ලංකාව</p>')
            ->setHeader('ශ්‍රී ලංකා')
            ->setFooter('ස්තූතියි')
            ->setPageNumbers('පිටුව {page} / {pages}')
            ->output();

        $this->assertStringStartsWith('%PDF', $pdf);
    }
}