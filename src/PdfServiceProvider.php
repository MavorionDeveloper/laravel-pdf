<?php

namespace Mavorion\LaravelPdf;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Mavorion\LaravelPdf\Caching\DefaultPdfCache;
use Mavorion\LaravelPdf\Caching\PdfCache;
use Mavorion\LaravelPdf\Drivers\BrowsershotDriver;
use Mavorion\LaravelPdf\Drivers\PdfDriver;

class PdfServiceProvider extends ServiceProvider
{
    public function register()
    {
        $this->mergeConfigFrom(__DIR__.'/../config/laravel-pdf.php', 'laravel-pdf');

        $this->app->singleton('laravel-pdf.driver.browsershot', function () {
            return new BrowsershotDriver(config('laravel-pdf.browsershot', []));
        });

        $this->app->singleton(PdfDriver::class, function () {
            return $this->app->make('laravel-pdf.driver.browsershot');
        });

        $this->app->bind(PdfCache::class, function () {
            return $this->app->make(config('laravel-pdf.cache.class', DefaultPdfCache::class));
        });

        $this->app->singleton(PdfFactory::class);
    }

    public function boot()
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/laravel-pdf.php' => config_path('laravel-pdf.php'),
            ], 'laravel-pdf-config');
        }

        Blade::directive('pageBreak', function () {
            return "<?php echo '<div style=\"page-break-after: always;\"></div>'; ?>";
        });

        Blade::directive('pageNumber', function () {
            return "<?php echo '<span class=\"pageNumber\"></span>'; ?>";
        });

        Blade::directive('totalPages', function () {
            return "<?php echo '<span class=\"totalPages\"></span>'; ?>";
        });

        Blade::directive('inlinedImage', function ($url) {
            return "<?php
                \$url = trim(trim({$url}), \"'\\\"\");

                if (! \Illuminate\Support\Str::startsWith(\$url, ['http://', 'https://'])) {
                    \$content = @file_get_contents(\$url);

                    if (\$content === false) {
                        throw \Mavorion\LaravelPdf\Exceptions\CouldNotLoadImage::notFound(\$url);
                    }
                } else {
                    \$content = @file_get_contents(\$url);

                    if (\$content === false) {
                        throw \Mavorion\LaravelPdf\Exceptions\CouldNotLoadImage::fetchFailed(\$url);
                    }
                }

                \$mime = (new finfo(FILEINFO_MIME_TYPE))->buffer(\$content) ?: 'image/png';

                echo '<img src=\"data:'.\$mime.';base64,'.base64_encode(\$content).'\">';
            ?>";
        });
    }
}
