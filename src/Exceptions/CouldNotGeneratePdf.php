<?php

namespace Mavorion\LaravelPdf\Exceptions;

use Exception;

class CouldNotGeneratePdf extends Exception
{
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
            'onLambda() is not supported on this PHP 7.1 branch: '
            .'wnx/sidecar-browsershot has no release compatible with PHP 7.1.'
        );
    }

    /**
     * @return self
     */
    public static function browsershotOptionNotSupported($option)
    {
        return new self(
            "The [{$option}] PDF option is not supported by the Browsershot-style driver on this branch "
            .'(based on spatie/browsershot 3.26.0\'s vendored browser.js - see src/Support/NodeBrowser.php).'
        );
    }
}
