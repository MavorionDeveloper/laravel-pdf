<?php

namespace Mavorion\LaravelPdf\Tests\Unit;

use ErrorException;
use Mavorion\LaravelPdf\Exceptions\CouldNotLoadImage;
use Mavorion\LaravelPdf\Tests\TestCase;

class BladeDirectivesTest extends TestCase
{
    public function test_page_break_directive_renders_a_page_break_div()
    {
        $html = view('blade-directives.body')->render();

        $this->assertContains('First page', $html);
        $this->assertContains('page-break-after: always', $html);
        $this->assertContains('Second page', $html);
    }

    public function test_page_number_and_total_pages_directives_render_spans()
    {
        $html = view('blade-directives.footer')->render();

        $this->assertContains('class="pageNumber"', $html);
        $this->assertContains('class="totalPages"', $html);
    }

    public function test_it_can_inline_a_local_image_as_a_base64_data_uri()
    {
        $logoPath = __DIR__.'/../../workbench/public/assets/logo.svg';

        $html = view('blade-directives.image-header-using-a-variable', [
            'logo' => $logoPath,
        ])->render();

        // The exact detected mime type depends on the libmagic version available in
        // the environment (it may sniff this SVG as image/svg+xml or text/html) -
        // assert the image was inlined as a base64 data URI, not the exact mime.
        $this->assertContains('data:', $html);
        $this->assertContains(';base64,', $html);
        $this->assertContains(base64_encode(file_get_contents($logoPath)), $html);
    }

    public function test_it_throws_when_the_local_image_is_not_found()
    {
        // Laravel 5.5's Blade CompilerEngine wraps every exception raised while
        // rendering a view in an ErrorException (see CompilerEngine::handleViewException) -
        // the original CouldNotLoadImage is available as ->getPrevious().
        $this->expectException(ErrorException::class);
        $this->expectExceptionMessageRegExp('/Image not found:/');

        try {
            view('blade-directives.image-header-using-a-variable', [
                'logo' => __DIR__.'/does-not-exist.png',
            ])->render();
        } catch (ErrorException $exception) {
            $this->assertInstanceOf(CouldNotLoadImage::class, $exception->getPrevious());

            throw $exception;
        }
    }
}
