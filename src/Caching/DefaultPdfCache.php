<?php

namespace Mavorion\LaravelPdf\Caching;

use Closure;
use Illuminate\Support\Facades\Cache;

class DefaultPdfCache implements PdfCache
{
    /**
     * @return string
     */
    public function remember($fingerprint, $key, $ttl, Closure $generate)
    {
        $store = Cache::store(config('laravel-pdf.cache.store'));

        $cacheKey = $this->cacheKey($fingerprint, $key);

        if ($ttl === null) {
            $ttl = config('laravel-pdf.cache.ttl');
        }

        $encode = function () use ($generate) {
            return base64_encode($generate());
        };

        $cached = $ttl === null
            ? $store->rememberForever($cacheKey, $encode)
            : $store->remember($cacheKey, $ttl, $encode);

        return base64_decode($cached);
    }

    /**
     * @return string
     */
    protected function cacheKey($fingerprint, $key)
    {
        $prefix = config('laravel-pdf.cache.prefix', 'laravel-pdf');

        return $prefix.':'.($key !== null ? $key : sha1($fingerprint));
    }
}
