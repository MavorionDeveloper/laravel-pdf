<?php

namespace Mavorion\LaravelPdf\Jobs;

use Closure;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;
use Opis\Closure\SerializableClosure;
use Mavorion\LaravelPdf\Drivers\PdfDriver;
use Mavorion\LaravelPdf\PdfMetadata;
use Mavorion\LaravelPdf\PdfMetadataWriter;
use Mavorion\LaravelPdf\PdfOptions;
use Spatie\TemporaryDirectory\TemporaryDirectory;
use Throwable;

class GeneratePdfJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    /** @var string */
    public $html;

    /** @var string|null */
    public $headerHtml;

    /** @var string|null */
    public $footerHtml;

    /** @var PdfOptions */
    public $options;

    /** @var string */
    public $path;

    /** @var string|null */
    public $diskName;

    /** @var string */
    public $visibility = 'private';

    /** @var string|null */
    public $driverName;

    /** @var PdfMetadata|null */
    public $metadata;

    /** @var SerializableClosure[] */
    protected $thenCallbacks = [];

    /** @var SerializableClosure[] */
    protected $catchCallbacks = [];

    public function __construct(
        $html,
        $headerHtml,
        $footerHtml,
        PdfOptions $options,
        $path,
        $diskName = null,
        $visibility = 'private',
        $driverName = null,
        PdfMetadata $metadata = null
    ) {
        $this->html = $html;
        $this->headerHtml = $headerHtml;
        $this->footerHtml = $footerHtml;
        $this->options = $options;
        $this->path = $path;
        $this->diskName = $diskName;
        $this->visibility = $visibility;
        $this->driverName = $driverName;
        $this->metadata = $metadata;
    }

    /**
     * @return $this
     */
    public function then(Closure $callback)
    {
        $this->thenCallbacks[] = new SerializableClosure($callback);

        return $this;
    }

    /**
     * @return $this
     */
    public function catch(Closure $callback)
    {
        $this->catchCallbacks[] = new SerializableClosure($callback);

        return $this;
    }

    public function handle()
    {
        $driver = $this->resolveDriver();

        $this->generatePdf($driver);

        foreach ($this->thenCallbacks as $callback) {
            call_user_func($callback->getClosure(), $this->path, $this->diskName);
        }
    }

    protected function generatePdf(PdfDriver $driver)
    {
        if ($this->diskName) {
            $this->saveOnDisk($driver);

            return;
        }

        if ($this->hasMetadata()) {
            $content = $driver->generatePdf(
                $this->html,
                $this->headerHtml,
                $this->footerHtml,
                $this->options
            );

            $content = $this->applyMetadata($content);

            file_put_contents($this->path, $content);

            return;
        }

        $driver->savePdf(
            $this->html,
            $this->headerHtml,
            $this->footerHtml,
            $this->options,
            $this->path
        );
    }

    public function failed(Throwable $exception)
    {
        foreach ($this->catchCallbacks as $callback) {
            call_user_func($callback->getClosure(), $exception);
        }
    }

    /**
     * @return PdfDriver
     */
    protected function resolveDriver()
    {
        if ($this->driverName) {
            return app("laravel-pdf.driver.{$this->driverName}");
        }

        return app(PdfDriver::class);
    }

    protected function saveOnDisk(PdfDriver $driver)
    {
        $fileName = pathinfo($this->path, PATHINFO_BASENAME);

        $temporaryDirectory = (new TemporaryDirectory)->create();

        $driver->savePdf(
            $this->html,
            $this->headerHtml,
            $this->footerHtml,
            $this->options,
            $temporaryDirectory->path($fileName)
        );

        $content = file_get_contents($temporaryDirectory->path($fileName));

        $temporaryDirectory->delete();

        $content = $this->applyMetadata($content);

        Storage::disk($this->diskName)->put($this->path, $content, $this->visibility);
    }

    /**
     * @return string
     */
    protected function applyMetadata($pdfContent)
    {
        if ($this->hasMetadata()) {
            $pdfContent = PdfMetadataWriter::write($pdfContent, $this->metadata);
        }

        return $pdfContent;
    }

    /**
     * @return bool
     */
    protected function hasMetadata()
    {
        return $this->metadata !== null && ! $this->metadata->isEmpty();
    }
}
