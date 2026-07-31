<?php

namespace Mavorion\LaravelPdf\Exceptions;

use Exception;

class CouldNotGeneratePdf extends Exception
{
    /**
     * @return self
     */
    public static function browsershotNotInstalled()
    {
        return new self(
            'The spatie/browsershot package is required to use the Browsershot driver. '
            .'Install it with: composer require spatie/browsershot'
        );
    }

    /**
     * @return self
     */
    public static function driverDoesNotSupportReadiness($driverName)
    {
        return new self(
            "The [{$driverName}] driver does not support waiting for readiness."
        );
    }

    /**
     * @return self
     */
    public static function onLambdaNotSupported()
    {
        return new self(
            'onLambda() is not supported on this PHP 7.1 / Laravel 5.5 branch: '
            .'wnx/sidecar-browsershot has no release compatible with PHP 7.1.'
        );
    }

    /**
     * @return self
     */
    public static function browsershotOptionNotSupported($option)
    {
        return new self(
            "The [{$option}] PDF option is not supported by the Browsershot version pinned on this branch "
            .'(spatie/browsershot ^3.26, the last release whose symfony/process constraint is still '
            .'compatible with Laravel 5.5).'
        );
    }
}
