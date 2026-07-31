<?php

use Mavorion\LaravelPdf\Caching\DefaultPdfCache;
use Mavorion\LaravelPdf\Jobs\GeneratePdfJob;

return [
    /*
     * This branch only ships the Browsershot-style driver (PHP 7.1 / Laravel 5.2-5.5 target).
     */
    'driver' => env('LARAVEL_PDF_DRIVER', 'browsershot'),

    /*
     * Render caching. When you call `->cache()` on a PDF, the generated
     * content is stored so identical renders are served from the cache.
     *
     * Swap `class` for your own implementation of the PdfCache contract
     * to fully customize how PDFs are keyed, stored, and expired.
     */
    'cache' => [
        'class' => DefaultPdfCache::class,

        /*
         * When set to true, every PDF is cached automatically without having
         * to call `->cache()`. Call `->cache()` or `->dontCache()` on a PDF
         * to override this.
         */
        'automatic' => env('LARAVEL_PDF_CACHE_AUTOMATIC', false),

        /*
         * The cache store to use. Leave null to use the default store.
         */
        'store' => env('LARAVEL_PDF_CACHE_STORE'),

        /*
         * The prefix prepended to every cache key.
         */
        'prefix' => 'laravel-pdf',

        /*
         * The default lifetime in seconds. Leave null to cache forever.
         */
        'ttl' => env('LARAVEL_PDF_CACHE_TTL', 60 * 60 * 24),
    ],

    /*
     * Browsershot-style driver configuration.
     *
     * This branch doesn't depend on the spatie/browsershot composer
     * package - its spatie/image requirement needs league/glide ^1.2+,
     * a hard conflict for apps still on glide 0.3.x (e.g. via
     * spatie/laravel-medialibrary + spatie/laravel-glide). Instead, the
     * same vendored bin/browser.js Node script (MIT licensed, from
     * spatie/browsershot 3.26.0) is driven directly via Symfony Process -
     * see src/Support/NodeBrowser.php. Same API surface, same options,
     * just without the composer dependency. It does not support
     * ->scale(), ->tagged(), AWS Lambda (->onLambda()), or
     * margins/paperSize in units other than mm - those throw
     * CouldNotGeneratePdf.
     */
    'browsershot' => [
        /*
         * Configure the paths to Node.js, npm, Chrome, and other binaries.
         * Leave null to use system defaults or Browsershot's auto-detection.
         */
        'node_binary' => env('LARAVEL_PDF_NODE_BINARY'),
        'npm_binary' => env('LARAVEL_PDF_NPM_BINARY'),
        'include_path' => env('LARAVEL_PDF_INCLUDE_PATH'),
        'chrome_path' => env('LARAVEL_PDF_CHROME_PATH'),
        'node_modules_path' => env('LARAVEL_PDF_NODE_MODULES_PATH'),
        'bin_path' => env('LARAVEL_PDF_BIN_PATH'),

        'no_sandbox' => env('LARAVEL_PDF_NO_SANDBOX', false),
    ],

    /*
     * The job class used for queued PDF generation.
     * You can replace this with your own class that extends GeneratePdfJob
     * to customize things like $tries, $timeout, $backoff, or default queue.
     */
    'job' => GeneratePdfJob::class,
];
