<?php

namespace Mavorion\LaravelPdf\Tests\Concerns;

use ReflectionClass;

trait InteractsWithPrivates
{
    protected function callMethod($object, $method, array $args = [])
    {
        $reflection = new ReflectionClass($object);
        $reflectionMethod = $reflection->getMethod($method);
        $reflectionMethod->setAccessible(true);

        return $reflectionMethod->invokeArgs($object, $args);
    }

    protected function getProperty($object, $property)
    {
        $reflection = new ReflectionClass($object);
        $reflectionProperty = $reflection->getProperty($property);
        $reflectionProperty->setAccessible(true);

        return $reflectionProperty->getValue($object);
    }

    protected function getBrowsershotAdditionalOption($browsershot, $key)
    {
        $options = $this->getProperty($browsershot, 'additionalOptions');

        return isset($options[$key]) ? $options[$key] : null;
    }
}
