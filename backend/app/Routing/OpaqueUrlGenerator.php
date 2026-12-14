<?php

namespace App\Routing;

use App\Support\OpaqueId;
use Illuminate\Contracts\Routing\UrlRoutable;
use Illuminate\Routing\Route;
use Illuminate\Routing\UrlGenerator;
use Illuminate\Support\Arr;

/**
 * Custom UrlGenerator that automatically encodes numeric route ID parameters
 * on web routes into cryptographic 19-character OpaqueId tokens.
 */
class OpaqueUrlGenerator extends UrlGenerator
{
    /**
     * Get the URL for a given route instance.
     *
     * @param  \Illuminate\Routing\Route  $route
     * @param  mixed  $parameters
     * @param  bool  $absolute
     * @return string
     */
    public function toRoute($route, $parameters, $absolute)
    {
        if ($route instanceof Route && !$this->isApiRoute($route)) {
            $parameters = $this->encodeOpaqueRouteParameters($route, $parameters);
        }

        return parent::toRoute($route, $parameters, $absolute);
    }

    protected function isApiRoute(Route $route): bool
    {
        $uri = ltrim($route->uri(), '/');

        return str_starts_with($uri, 'api/') || $uri === 'api';
    }

    /**
     * Encode any route parameter listed in OpaqueId::ROUTE_PARAM_NAMES.
     *
     * @param  \Illuminate\Routing\Route  $route
     * @param  mixed  $parameters
     * @return mixed
     */
    protected function encodeOpaqueRouteParameters(Route $route, mixed $parameters): mixed
    {
        $paramNames = $route->parameterNames();
        if (empty($paramNames)) {
            return $parameters;
        }

        $hasProtectedParam = false;
        foreach ($paramNames as $name) {
            if (in_array($name, OpaqueId::ROUTE_PARAM_NAMES, true)) {
                $hasProtectedParam = true;
                break;
            }
        }

        if (!$hasProtectedParam) {
            return $parameters;
        }

        $wrapped = Arr::wrap($parameters);
        $positionalIndex = 0;

        foreach ($paramNames as $name) {
            $isProtected = in_array($name, OpaqueId::ROUTE_PARAM_NAMES, true);

            if (array_key_exists($name, $wrapped)) {
                if ($isProtected) {
                    $wrapped[$name] = $this->encodeSingleValue($wrapped[$name]);
                }
                continue;
            }

            if (array_key_exists($positionalIndex, $wrapped)) {
                if ($isProtected) {
                    $wrapped[$positionalIndex] = $this->encodeSingleValue($wrapped[$positionalIndex]);
                }
                $positionalIndex++;
            }
        }

        return $wrapped;
    }

    protected function encodeSingleValue(mixed $value): mixed
    {
        if ($value instanceof UrlRoutable) {
            $key = $value->getRouteKey();
            if (is_int($key) || (is_string($key) && ctype_digit($key))) {
                $intKey = (int) $key;
                if ($intKey > 0) {
                    return OpaqueId::encode($intKey);
                }
            }

            return $value;
        }

        if (is_int($value) && $value > 0) {
            return OpaqueId::encode($value);
        }

        if (is_string($value) && ctype_digit($value)) {
            $intVal = (int) $value;
            if ($intVal > 0) {
                return OpaqueId::encode($intVal);
            }
        }

        return $value;
    }
}
