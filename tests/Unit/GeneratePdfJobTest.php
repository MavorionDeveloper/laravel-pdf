<?php

namespace Mavorion\LaravelPdf\Tests\Unit;

use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Mavorion\LaravelPdf\Drivers\PdfDriver;
use Mavorion\LaravelPdf\Jobs\GeneratePdfJob;
use Mavorion\LaravelPdf\PdfMetadata;
use Mavorion\LaravelPdf\PdfOptions;
use Mavorion\LaravelPdf\Tests\TestCase;
use Mavorion\LaravelPdf\Tests\TestSupport\FakeDriver;
use Throwable;

class GeneratePdfJobTest extends TestCase
{
    /** @var FakeDriver */
    protected $driver;

    protected function setUp()
    {
        parent::setUp();

        $this->driver = new FakeDriver;

        app()->instance(PdfDriver::class, $this->driver);
    }

    public function test_it_saves_a_pdf_to_a_local_path()
    {
        $path = getTempPath('queued-local.pdf');

        $job = new GeneratePdfJob('<h1>Hello from job</h1>', null, null, new PdfOptions, $path);

        $job->handle();

        $this->assertFileExists($path);
        $this->assertSame($this->driver->content, file_get_contents($path));
        $this->assertSame(0, $this->driver->generateCount);
        $this->assertSame(1, $this->driver->saveCount);
    }

    public function test_it_saves_a_pdf_to_a_disk()
    {
        Storage::fake('testing');

        $job = new GeneratePdfJob('<h1>Hello from disk job</h1>', null, null, new PdfOptions, 'invoices/test.pdf', 'testing');

        $job->handle();

        Storage::disk('testing')->assertExists('invoices/test.pdf');
    }

    public function test_it_invokes_then_callback_on_success()
    {
        $path = getTempPath('queued-then.pdf');
        $callbackPath = null;

        $job = new GeneratePdfJob('<h1>Then test</h1>', null, null, new PdfOptions, $path);

        $job->then(function ($path) use (&$callbackPath) {
            $callbackPath = $path;
        });

        $job->handle();

        $this->assertSame($path, $callbackPath);
    }

    public function test_it_passes_disk_name_to_then_callback()
    {
        Storage::fake('testing');

        $callbackDisk = null;

        $job = new GeneratePdfJob('<h1>Disk callback test</h1>', null, null, new PdfOptions, 'invoices/test.pdf', 'testing');

        $job->then(function ($path, $diskName) use (&$callbackDisk) {
            $callbackDisk = $diskName;
        });

        $job->handle();

        $this->assertSame('testing', $callbackDisk);
    }

    public function test_it_passes_null_disk_name_to_then_callback_for_local_saves()
    {
        $path = getTempPath('queued-local-disk.pdf');
        $callbackDisk = 'not-null';

        $job = new GeneratePdfJob('<h1>Local callback test</h1>', null, null, new PdfOptions, $path);

        $job->then(function ($path, $diskName) use (&$callbackDisk) {
            $callbackDisk = $diskName;
        });

        $job->handle();

        $this->assertNull($callbackDisk);
    }

    public function test_it_saves_a_pdf_with_metadata_to_a_local_path()
    {
        $this->driver = new FakeDriver($this->buildMinimalPdf());
        app()->instance(PdfDriver::class, $this->driver);

        $path = getTempPath('queued-metadata.pdf');

        $job = new GeneratePdfJob(
            '<h1>Hello with metadata</h1>',
            null,
            null,
            new PdfOptions,
            $path,
            null,
            'private',
            null,
            new PdfMetadata('Queued Invoice', 'Acme Corp')
        );

        $job->handle();

        $this->assertFileExists($path);
        $this->assertSame(1, $this->driver->generateCount);

        $content = file_get_contents($path);
        $this->assertContains('/Title (Queued Invoice)', $content);
        $this->assertContains('/Author (Acme Corp)', $content);
    }

    protected function buildMinimalPdf()
    {
        $header = "%PDF-1.4\n";
        $pos = strlen($header);

        $obj1 = "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n";
        $pos += strlen($obj1);

        $obj2 = "2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n";
        $pos += strlen($obj2);

        $offset3 = $pos;
        $obj3 = "3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] >>\nendobj\n";
        $pos += strlen($obj3);

        $xrefOffset = $pos;
        $xref = "xref\n0 4\n0000000000 65535 f \n";
        $xref .= sprintf("%010d 00000 n \n", strlen($header));
        $xref .= sprintf("%010d 00000 n \n", strlen($header.$obj1));
        $xref .= sprintf("%010d 00000 n \n", $offset3);

        $trailer = "trailer\n<< /Size 4 /Root 1 0 R >>\n";
        $startxref = "startxref\n{$xrefOffset}\n%%EOF\n";

        return $header.$obj1.$obj2.$obj3.$xref.$trailer.$startxref;
    }

    public function test_it_invokes_catch_callback_on_failure()
    {
        $caughtException = null;

        $job = new GeneratePdfJob('<h1>Catch test</h1>', null, null, new PdfOptions, '/nonexistent/directory/test.pdf');

        $job->catch(function (Throwable $e) use (&$caughtException) {
            $caughtException = $e;
        });

        $job->failed(new RuntimeException('Test failure'));

        $this->assertInstanceOf(RuntimeException::class, $caughtException);
        $this->assertSame('Test failure', $caughtException->getMessage());
    }
}
