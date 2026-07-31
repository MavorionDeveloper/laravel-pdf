<?php

namespace Mavorion\LaravelPdf\Tests\Unit;

use Illuminate\Support\Facades\Route;
use Mavorion\LaravelPdf\Facades\Pdf;
use Mavorion\LaravelPdf\FakePdfBuilder;
use Mavorion\LaravelPdf\PdfBuilder;
use Mavorion\LaravelPdf\Tests\TestCase;

use function Mavorion\LaravelPdf\Support\pdf;

class PdfBuilderTest extends TestCase
{
    protected function setUp()
    {
        parent::setUp();

        Pdf::fake();
    }

    public function test_pdf_function_returns_the_fake_builder_once_faked()
    {
        $this->assertInstanceOf(FakePdfBuilder::class, pdf());
    }

    public function test_pdf_function_accepts_a_view_and_parameters()
    {
        $builder = pdf('test', ['bar' => 'bax']);

        $this->assertSame('test', $builder->viewName);
        $this->assertSame(['bar' => 'bax'], $builder->viewData);
    }

    public function test_name_accepts_a_name_parameter_and_sets_download_name()
    {
        $builder = pdf('test')->name('baz.pdf');

        $this->assertSame('baz.pdf', $builder->downloadName);
    }

    public function test_download_accepts_a_name_parameter_and_sets_download_name()
    {
        $builder = pdf('test')->download('baz.pdf');

        $this->assertSame('baz.pdf', $builder->downloadName);
    }

    public function test_download_assigns_the_default_name_when_none_is_specified()
    {
        $builder = pdf('test')->download();

        $this->assertSame('download.pdf', $builder->downloadName);
    }

    public function test_it_can_determine_the_view_that_was_used()
    {
        Pdf::view('test')->save('my-custom-name.pdf');

        Pdf::assertViewIs('test');
    }

    public function test_it_can_determine_that_a_view_data_key_was_passed()
    {
        Pdf::view('test', ['foo' => 'bar'])->save('my-custom-name.pdf');

        Pdf::assertViewHas('foo');
        Pdf::assertViewHas('foo', 'bar');
    }

    public function test_it_can_determine_that_the_pdf_content_contains_a_string()
    {
        Pdf::view('test')->save('my-custom-name.pdf');

        Pdf::assertSee('test');
        Pdf::assertSee(['This', 'test']);
    }

    public function test_it_can_determine_that_the_pdf_content_does_not_contain_a_string()
    {
        Pdf::view('test')->save('my-custom-name.pdf');

        Pdf::assertDontSee('this-string-does-not-exist');
    }

    public function test_it_can_determine_that_a_pdf_was_saved_at_a_path()
    {
        Pdf::view('test')->save('my-custom-name.pdf');

        Pdf::assertSaved('my-custom-name.pdf');
    }

    public function test_it_can_determine_that_a_pdf_was_saved_with_certain_properties()
    {
        Pdf::view('test')->save('my-custom-name.pdf');
        Pdf::view('another-test')->save('my-other-custom-name.pdf');

        Pdf::assertSaved(function (PdfBuilder $pdf) {
            return $pdf->viewName === 'test';
        });
    }

    public function test_it_can_determine_properties_of_a_pdf_returned_in_a_response()
    {
        Route::get('pdf', function () {
            return pdf('test')->inline()->toResponse(request());
        });

        $this->get('pdf')->assertSuccessful();

        Pdf::assertRespondedWithPdf(function (PdfBuilder $pdf) {
            return $pdf->viewName === 'test' && $pdf->isInline();
        });
    }

    public function test_it_can_determine_that_a_pdf_contains_text_in_a_response()
    {
        Route::get('pdf', function () {
            return pdf('test')->inline()->toResponse(request());
        });

        $this->get('pdf')->assertSuccessful();

        Pdf::assertRespondedWithPdf(function (PdfBuilder $pdf) {
            return $pdf->contains('test');
        });
    }

    public function test_it_records_metadata_scale_pageranges_and_tagged_on_a_saved_pdf()
    {
        Pdf::view('test')
            ->meta('Invoice #123', 'Acme Corp')
            ->scale(0.75)
            ->pageRanges('1-3, 5')
            ->tagged()
            ->save('invoice.pdf');

        Pdf::assertSaved(function (PdfBuilder $pdf) {
            return $pdf->metadata->title === 'Invoice #123'
                && $pdf->metadata->author === 'Acme Corp'
                && $pdf->scale === 0.75
                && $pdf->pageRanges === '1-3, 5'
                && $pdf->tagged === true;
        });
    }

    public function test_it_can_assert_a_pdf_was_queued_with_a_string_path()
    {
        Pdf::view('test')->saveQueued('queued.pdf');

        Pdf::assertQueued('queued.pdf');
    }

    public function test_it_can_assert_a_pdf_was_queued_with_a_callable()
    {
        Pdf::view('test')->saveQueued('queued.pdf');

        Pdf::assertQueued(function (PdfBuilder $pdf, $path) {
            return $path === 'queued.pdf' && $pdf->viewName === 'test';
        });
    }

    public function test_it_can_assert_no_pdfs_were_queued()
    {
        Pdf::assertNotQueued();
    }

    public function test_when_and_unless_helpers_are_conditional()
    {
        $builder = pdf('test')
            ->when(true, function (PdfBuilder $pdf) {
                $pdf->name('when-true.pdf');
            })
            ->unless(true, function (PdfBuilder $pdf) {
                $pdf->name('unless-true.pdf');
            });

        $this->assertSame('when-true.pdf', $builder->downloadName);
    }
}
