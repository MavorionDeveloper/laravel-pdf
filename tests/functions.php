<?php

function getTestSupportPath($suffix = '')
{
    return __DIR__.'/TestSupport/'.$suffix;
}

function getTempPath($suffix = '')
{
    $path = getTestSupportPath('temp/');

    if (! is_dir($path)) {
        mkdir($path, 0755, true);
    }

    return $path.$suffix;
}
