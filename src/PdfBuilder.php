<?php

namespace Mavorion\LaravelPdf;

use Closure;
use Illuminate\Contracts\Support\Responsable;
use Illuminate\Foundation\Bus\PendingDispatch;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Support\Traits\Macroable;
use Mavorion\LaravelPdf\Caching\PdfCache;
use Mavorion\LaravelPdf\Drivers\PdfDriver;
use Mavorion\LaravelPdf\Drivers\SupportsReadiness;
use Mavorion\LaravelPdf\Enums\Orientation;
use Mavorion\LaravelPdf\Exceptions\CouldNotGeneratePdf;
use Mavorion\LaravelPdf\Jobs\GeneratePdfJob;
use Spatie\TemporaryDirectory\TemporaryDirectory;

class PdfBuilder implements Responsable
{
    use Macroable;

    /** @var string */
    public $viewName = '';

    /** @var array */
    public $viewData = [];

    /** @var string */
    public $html = '';

    /** @var string */
    public $headerViewName = '';

    /** @var array */
    public $headerData = [];

    /** @var string|null */
    public $headerHtml;

    /** @var string */
    public $footerViewName = '';

    /** @var array */
    public $footerData = [];

    /** @var string|null */
    public $footerHtml;

    /** @var string */
    public $downloadName = '';

    /** @var string|null */
    public $format;

    /** @var array|null */
    public $paperSize;

    /** @var string|null */
    public $orientation;

    /** @var array|null */
    public $margins;

    /** @var float|null */
    public $scale;

    /** @var string|null */
    public $pageRanges;

    /** @var bool */
    public $tagged = false;

    /** @var string|null */
    public $waitForReady;

    /** @var int|null */
    public $waitForReadyTimeout;

    /** @var PdfMetadata|null */
    public $metadata;

    /** @var string */
    protected $visibility = 'private';

    /** @var array */
    protected $responseHeaders = [
        'Content-Type' => 'application/pdf',
    ];

    /** @var bool */
    protected $onLambda = false;

    /** @var string|null */
    protected $diskName;

    /** @var PdfDriver|null */
    protected $driver;

    /** @var string|null */
    protected $driverName;

    /** @var bool|null */
    protected $shouldCache;

    /** @var \DateTimeInterface|\DateInterval|int|null */
    protected $cacheTtl;

    /** @var string|null */
    protected $cacheKey;

    /**
     * @return $this
     */
    public function when($condition, callable $callback, callable $default = null)
    {
        if ($condition) {
            $callback($this, $condition);
        } elseif ($default) {
            $default($this, $condition);
        }

        return $this;
    }

    /**
     * @return $this
     */
    public function unless($condition, callable $callback, callable $default = null)
    {
        return $this->when(! $condition, $callback, $default);
    }

    public function setDriver(PdfDriver $driver)
    {
        $this->driver = $driver;

        return $this;
    }

    public function driver($driverName)
    {
        $this->driverName = $driverName;

        $this->driver = null;

        return $this;
    }

    /**
     * @return PdfDriver
     */
    protected function getDriver()
    {
        if ($this->driver) {
            $driver = $this->driver;
        } elseif ($this->driverName) {
            $driver = app("laravel-pdf.driver.{$this->driverName}");
        } else {
            $driver = app(PdfDriver::class);
        }

        $this->configureBrowsershotDriver($driver);

        $this->ensureDriverSupportsReadiness($driver);

        return $driver;
    }

    protected function ensureDriverSupportsReadiness(PdfDriver $driver)
    {
        if ($this->waitForReady === null) {
            return;
        }

        if ($driver instanceof SupportsReadiness) {
            return;
        }

        throw CouldNotGeneratePdf::driverDoesNotSupportReadiness(
            $this->driverName ?: config('laravel-pdf.driver', 'browsershot')
        );
    }

    public function view($view, array $data = [])
    {
        $this->viewName = $view;

        $this->viewData = $data;

        return $this;
    }

    public function headerView($view, array $data = [])
    {
        $this->headerViewName = $view;

        $this->headerData = $data;

        return $this;
    }

    public function footerView($view, array $data = [])
    {
        $this->footerViewName = $view;

        $this->footerData = $data;

        return $this;
    }

    public function landscape()
    {
        return $this->orientation(Orientation::Landscape);
    }

    public function portrait()
    {
        return $this->orientation(Orientation::Portrait);
    }

    public function orientation($orientation)
    {
        $this->orientation = $orientation;

        return $this;
    }

    public function inline($downloadName = '')
    {
        $this->name($downloadName);

        $this->addHeaders([
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$this->downloadName.'"',
        ]);

        return $this;
    }

    public function html($html)
    {
        $this->html = $html;

        return $this;
    }

    public function headerHtml($html)
    {
        $this->headerHtml = $html;

        return $this;
    }

    public function footerHtml($html)
    {
        $this->footerHtml = $html;

        return $this;
    }

    public function download($downloadName = null)
    {
        $this->downloadName ?: $this->name($downloadName ?: 'download');

        $this->addHeaders([
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$this->downloadName.'"',
        ]);

        return $this;
    }

    public function headers(array $headers)
    {
        $this->addHeaders($headers);

        return $this;
    }

    public function name($downloadName)
    {
        if (! Str::endsWith(strtolower($downloadName), '.pdf')) {
            $downloadName .= '.pdf';
        }

        $this->downloadName = $downloadName;

        return $this;
    }

    public function base64()
    {
        return base64_encode($this->generatePdfContent());
    }

    public function margins($top = 0, $right = 0, $bottom = 0, $left = 0, $unit = 'mm')
    {
        $this->margins = compact(
            'top',
            'right',
            'bottom',
            'left',
            'unit'
        );

        return $this;
    }

    public function format($format)
    {
        $this->format = $format;

        return $this;
    }

    public function paperSize($width, $height, $unit = 'mm')
    {
        $this->paperSize = compact(
            'width',
            'height',
            'unit'
        );

        return $this;
    }

    public function scale($scale)
    {
        $this->scale = $scale;

        return $this;
    }

    public function pageRanges($pageRanges)
    {
        $this->pageRanges = $pageRanges;

        return $this;
    }

    public function tagged()
    {
        $this->tagged = true;

        return $this;
    }

    public function waitUntilReady($expression = null, $timeout = null)
    {
        $this->waitForReady = $expression ?: 'window.pdfReady === true';

        $this->waitForReadyTimeout = $timeout;

        return $this;
    }

    public function cache($ttl = null, $key = null)
    {
        $this->shouldCache = true;

        $this->cacheTtl = $ttl;

        $this->cacheKey = $key;

        return $this;
    }

    public function dontCache()
    {
        $this->shouldCache = false;

        return $this;
    }

    /**
     * @return bool
     */
    protected function shouldCache()
    {
        if ($this->shouldCache !== null) {
            return $this->shouldCache;
        }

        return config('laravel-pdf.cache.automatic', false);
    }

    public function meta(
        $title = null,
        $author = null,
        $subject = null,
        $keywords = null,
        $creator = null,
        $creationDate = null
    ) {
        if ($creationDate instanceof \DateTimeInterface) {
            $offset = str_replace(':', "'", $creationDate->format('P'))."'";
            $creationDate = 'D:'.$creationDate->format('YmdHis').$offset;
        }

        $this->metadata = new PdfMetadata($title, $author, $subject, $keywords, $creator, $creationDate);

        return $this;
    }

    public function onLambda()
    {
        $this->onLambda = true;

        return $this;
    }

    public function save($path)
    {
        if ($this->diskName) {
            return $this->saveOnDisk($this->diskName, $path);
        }

        if ($this->shouldCache() || $this->hasMetadata()) {
            file_put_contents($path, $this->generatePdfContent());

            return $this;
        }

        $this->getDriver()->savePdf(
            $this->getHtml(),
            $this->getHeaderHtml(),
            $this->getFooterHtml(),
            $this->buildOptions(),
            $path
        );

        return $this;
    }

    /**
     * @return QueuedPdfResponse
     */
    public function saveQueued($path, $connection = null, $queue = null)
    {
        $driverName = $this->driverName ?: config('laravel-pdf.driver', 'browsershot');

        $jobClass = config('laravel-pdf.job', GeneratePdfJob::class);

        $job = new $jobClass(
            $this->getHtml(),
            $this->getHeaderHtml(),
            $this->getFooterHtml(),
            $this->buildOptions(),
            $path,
            $this->diskName,
            $this->visibility,
            $driverName,
            $this->metadata
        );

        if ($connection) {
            $job->onConnection($connection);
        }

        if ($queue) {
            $job->onQueue($queue);
        }

        $dispatch = new PendingDispatch($job);

        return new QueuedPdfResponse($dispatch, $job);
    }

    public function disk($diskName, $visibility = 'private')
    {
        $this->diskName = $diskName;
        $this->visibility = $visibility;

        return $this;
    }

    protected function saveOnDisk($diskName, $path)
    {
        if ($this->shouldCache()) {
            Storage::disk($diskName)->put($path, $this->generatePdfContent(), $this->visibility);

            return $this;
        }

        $fileName = pathinfo($path, PATHINFO_BASENAME);

        $temporaryDirectory = (new TemporaryDirectory)->create();

        $this->getDriver()->savePdf(
            $this->getHtml(),
            $this->getHeaderHtml(),
            $this->getFooterHtml(),
            $this->buildOptions(),
            $temporaryDirectory->path($fileName)
        );

        $content = file_get_contents($temporaryDirectory->path($fileName));

        $temporaryDirectory->delete();

        $content = $this->applyMetadata($content);

        Storage::disk($diskName)->put($path, $content, $this->visibility);

        return $this;
    }

    /**
     * @return string
     */
    public function getHtml()
    {
        if ($this->viewName) {
            $this->html = view($this->viewName, $this->viewData)->render();
        }

        if ($this->html) {
            return $this->html;
        }

        return '&nbsp';
    }

    /**
     * @return string|null
     */
    public function getHeaderHtml()
    {
        if ($this->headerViewName) {
            $this->headerHtml = view($this->headerViewName, $this->headerData)->render();
        }

        if ($this->headerHtml) {
            return $this->headerHtml;
        }

        return null;
    }

    /**
     * @return string|null
     */
    public function getFooterHtml()
    {
        if ($this->footerViewName) {
            $this->footerHtml = view($this->footerViewName, $this->footerData)->render();
        }

        if ($this->footerHtml) {
            return $this->footerHtml;
        }

        return null;
    }

    /**
     * @return string
     */
    protected function getAllHtml()
    {
        return implode(PHP_EOL, [
            $this->getHeaderHtml(),
            $this->getHtml(),
            $this->getFooterHtml(),
        ]);
    }

    /**
     * @return PdfOptions
     */
    protected function buildOptions()
    {
        $options = new PdfOptions;

        $options->format = $this->format;
        $options->paperSize = $this->paperSize;
        $options->margins = $this->margins;
        $options->orientation = $this->orientation;
        $options->scale = $this->scale;
        $options->pageRanges = $this->pageRanges;
        $options->tagged = $this->tagged;
        $options->waitForReady = $this->waitForReady;
        $options->waitForReadyTimeout = $this->waitForReadyTimeout;

        return $options;
    }

    /**
     * @return string
     */
    public function generatePdfContent()
    {
        $html = $this->getHtml();
        $headerHtml = $this->getHeaderHtml();
        $footerHtml = $this->getFooterHtml();
        $options = $this->buildOptions();

        if (! $this->shouldCache()) {
            return $this->processPdfContent($html, $headerHtml, $footerHtml, $options);
        }

        $builder = $this;

        return app(PdfCache::class)->remember(
            $this->cacheFingerprint($html, $headerHtml, $footerHtml, $options),
            $this->cacheKey,
            $this->cacheTtl,
            function () use ($builder, $html, $headerHtml, $footerHtml, $options) {
                return $builder->processPdfContent($html, $headerHtml, $footerHtml, $options);
            }
        );
    }

    /**
     * @return string
     */
    public function processPdfContent($html, $headerHtml, $footerHtml, PdfOptions $options)
    {
        $content = $this->getDriver()->generatePdf($html, $headerHtml, $footerHtml, $options);

        return $this->applyMetadata($content);
    }

    /**
     * @return string
     */
    protected function cacheFingerprint($html, $headerHtml, $footerHtml, PdfOptions $options)
    {
        return serialize([
            $html,
            $headerHtml,
            $footerHtml,
            $options,
            $this->metadata,
            $this->driverName,
            $this->onLambda,
        ]);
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

    protected function configureBrowsershotDriver(PdfDriver $driver)
    {
        if (! $driver instanceof Drivers\BrowsershotDriver) {
            return;
        }

        $driver->onLambda($this->onLambda);
    }

    /**
     * @param  \Illuminate\Http\Request  $request
     * @return Response
     */
    public function toResponse($request)
    {
        if (! $this->hasHeader('Content-Disposition')) {
            $this->inline($this->downloadName);
        }

        $pdfContent = $this->generatePdfContent();

        return response($pdfContent, 200, $this->responseHeaders);
    }

    /**
     * Attach the generated PDF to a Mailable using the pre-Attachable
     * `attachData()` API (there is no Attachable contract in this
     * Laravel version).
     *
     * @param  \Illuminate\Mail\Mailable  $mailable
     * @return \Illuminate\Mail\Mailable
     */
    public function attachTo($mailable)
    {
        return $mailable->attachData($this->generatePdfContent(), $this->downloadName, [
            'mime' => 'application/pdf',
        ]);
    }

    protected function addHeaders(array $headers)
    {
        $this->responseHeaders = array_merge($this->responseHeaders, $headers);

        return $this;
    }

    /**
     * @return bool
     */
    protected function hasHeader($headerName)
    {
        return array_key_exists($headerName, $this->responseHeaders);
    }

    /**
     * @return bool
     */
    public function isInline()
    {
        if (! $this->hasHeader('Content-Disposition')) {
            return false;
        }

        return Str::contains($this->responseHeaders['Content-Disposition'], 'inline');
    }

    /**
     * @return bool
     */
    public function isDownload()
    {
        if (! $this->hasHeader('Content-Disposition')) {
            return false;
        }

        return Str::contains($this->responseHeaders['Content-Disposition'], 'attachment');
    }

    /**
     * @param  string|array  $text
     * @return bool
     */
    public function contains($text)
    {
        if (is_string($text)) {
            $text = [$text];
        }

        $html = $this->getAllHtml();

        foreach ($text as $singleText) {
            if (Str::contains($html, $singleText)) {
                return true;
            }
        }

        return false;
    }
}
