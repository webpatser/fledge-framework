<?php

namespace Illuminate\Support;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Traits\InteractsWithData;
use Stringable;

use function array_key_exists;
use function count;
use function func_get_args;
use function ini_get;
use function is_array;
use function strlen;

class UriQueryString implements Arrayable, Stringable
{
    use InteractsWithData;

    /**
     * Create a new URI query string instance.
     */
    public function __construct(protected Uri $uri)
    {
        //
    }

    /**
     * Retrieve all data from the instance.
     *
     * @param  mixed  $keys
     * @return array
     */
    public function all($keys = null)
    {
        $query = $this->toArray();

        if (! $keys) {
            return $query;
        }

        $results = [];

        foreach (is_array($keys) ? $keys : func_get_args() as $key) {
            Arr::set($results, $key, Arr::get($query, $key));
        }

        return $results;
    }

    /**
     * Retrieve data from the instance.
     *
     * @param  string|null  $key
     * @param  mixed  $default
     * @return mixed
     */
    protected function data($key = null, $default = null)
    {
        return $this->get($key, $default);
    }

    /**
     * Get a query string parameter.
     */
    public function get(?string $key = null, mixed $default = null): mixed
    {
        return data_get($this->toArray(), $key, $default);
    }

    /**
     * Get the URL decoded version of the query string.
     */
    public function decode(): string
    {
        return rawurldecode((string) $this);
    }

    /**
     * Get the string representation of the query string.
     */
    public function value(): string
    {
        return (string) $this;
    }

    /**
     * Convert the query string into an array.
     *
     * Uses a custom parser that preserves dots in keys (unlike parse_str which
     * converts dots to underscores for historical PHP reasons).
     */
    public function toArray()
    {
        return static::extractQueryString($this->value());
    }

    /**
     * Extract query string parameters while preserving dots in keys.
     *
     * PHP's parse_str() converts dots to underscores in keys due to historical
     * reasons. Apart from that key mangling, the resulting structure is the one
     * parse_str() builds, and no query string makes this method throw.
     */
    protected static function extractQueryString(string $query): array
    {
        if ($query === '') {
            return [];
        }

        $result = [];

        foreach (explode('&', $query) as $pair) {
            $parts = explode('=', $pair, 2);
            $key = rawurldecode($parts[0]);

            // Like parse_str(), ignore values without a name.
            if ($key === '') {
                continue;
            }

            $value = isset($parts[1]) ? rawurldecode($parts[1]) : '';

            if (str_contains($key, '[')) {
                static::assignNestedValue($result, $key, $value);
            } else {
                $result[$key] = $value;
            }
        }

        return $result;
    }

    /**
     * Assign a value to a key in array notation, such as "key[0]" or "key[sub][]".
     */
    protected static function assignNestedValue(array &$result, string $key, string $value): void
    {
        $open = strpos($key, '[');
        $close = strpos($key, ']', $open);

        // Without a name before the bracket, or without a closing bracket, the
        // key is not array notation and is taken literally.
        if ($open === 0 || $close === false) {
            $result[$key] = $value;

            return;
        }

        $name = substr($key, 0, $open);
        $maxDepth = (int) ini_get('max_input_nesting_level');
        $indices = [];

        do {
            // Like parse_str(), discard variables that are nested too deeply.
            if (count($indices) >= $maxDepth) {
                unset($result[$name]);

                return;
            }

            $indices[] = substr($key, $open + 1, $close - $open - 1);
            $open = $close + 1;
        } while (($key[$open] ?? '') === '[' && ($close = strpos($key, ']', $open)) !== false);

        $current = &$result[$name];

        foreach ($indices as $index) {
            // An array replaces an earlier scalar value of the same name.
            if (! is_array($current)) {
                $current = [];
            }

            if ($index === '' || (strlen($index) === 1 && ctype_space($index))) {
                // There is no next index to append to after the largest integer.
                if (array_key_exists(PHP_INT_MAX, $current)) {
                    return;
                }

                $current = &$current[];
            } else {
                // PHP itself only casts canonical integers ("1", not "01" or "1.5").
                $current = &$current[$index];
            }
        }

        $current = $value;
    }

    /**
     * Get the string representation of the query string.
     */
    public function __toString(): string
    {
        return (string) $this->uri->getUri()->getQuery();
    }
}
