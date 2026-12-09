<?php /** @noinspection PhpPluralMixedCanBeReplacedWithArrayInspection */

namespace Bayfront\ArrayHelpers;

use Error;
use Stringable;
use TypeError;
use ValueError;

class Arr
{

    /**
     * Converts a multidimensional array to a single depth "dot" notation array,
     * optionally prepending a string to each array key.
     *
     * The key values will never be an array, even if empty. Empty arrays will be dropped.
     *
     * See also: https://stackoverflow.com/a/10424516
     *
     * @param array<mixed> $array (Original array)
     * @param string $prepend (String to prepend)
     * @return array<mixed>
     */
    public static function dot(array $array, string $prepend = ''): array
    {

        $results = [];

        foreach ($array as $key => $value) {

            if (is_array($value)) {

                // Assign individually (instead of array_merge) to preserve integer keys

                foreach (self::dot($value, $prepend . $key . '.') as $dot_key => $dot_value) {
                    $results[$dot_key] = $dot_value;
                }

            } else {

                $results[$prepend . $key] = $value;

            }

            // Empty arrays are not returned

        }

        return $results;

    }

    /**
     * Converts array in "dot" notation to a standard multidimensional array.
     *
     * @param array<mixed> $array (Array in "dot" notation)
     * @return array<mixed>
     */
    public static function undot(array $array): array
    {

        $return = [];

        foreach ($array as $key => $value) {

            self::set($return, (string)$key, $value);

        }

        return $return;

    }

    /**
     * Set an array item to a given value using "dot" notation.
     *
     * Any existing non-array value along the path is replaced with an array.
     *
     * @param array<mixed> $array (Original array)
     * @param string $key (Key to set in "dot" notation)
     * @param mixed $value (Value of key)
     * @return void
     */
    public static function set(array &$array, string $key, mixed $value): void
    {

        $keys = explode('.', $key);

        while (count($keys) > 1) {

            $key = array_shift($keys);

            /*
             * If the key doesn't exist at this depth, an empty array is created
             * to hold the next value, allowing to create the arrays to hold final
             * values at the correct depth. Then, keep digging into the array.
             */

            if (!isset($array[$key]) || !is_array($array[$key])) {

                $array[$key] = [];

            }

            $array = &$array[$key];

        }

        $array[array_shift($keys)] = $value;

    }

    /**
     * Checks if array key exists and not null using "dot" notation.
     *
     * @param array<mixed> $array (Original array)
     * @param string $key (Key to check in "dot" notation)
     * @return bool
     */
    public static function has(array $array, string $key): bool
    {
        return NULL !== self::get($array, $key);
    }

    /**
     * Get an item from an array using "dot" notation, returning an optional default value if not found.
     *
     * @param array<mixed> $array (Original array)
     * @param string $key (Key to return in "dot" notation)
     * @param mixed|null $default (Default value to return)
     * @return mixed
     */
    public static function get(array $array, string $key, mixed $default = NULL): mixed
    {

        if (isset($array[$key])) {

            return $array[$key];

        }

        // Walked here rather than with getPath() to avoid an extra call on this frequently used method

        foreach (explode('.', $key) as $segment) {

            if (!is_array($array) || !array_key_exists($segment, $array)) {

                return $default;

            }

            $array = $array[$segment];

        }

        return $array;

    }

    /**
     * Returns an array of values for a given key from an array using "dot" notation.
     *
     * @param array<array<mixed>> $array (Original array)
     * @param string $value (Value to return in "dot" notation)
     * @param string|null $key (Optionally how to key the returned array in "dot" notation)
     * @return array<mixed>
     * @throws TypeError (If an item is not an array, or a key value is an array or object)
     */
    public static function pluck(array $array, string $value, ?string $key = NULL): array
    {
        $results = [];

        foreach ($array as $item) {

            $itemValue = self::get($item, $value);

            if (is_null($key)) {

                $results[] = $itemValue;

            } else {

                $itemKey = self::get($item, $key);

                if (!is_int($itemKey) && !is_string($itemKey)) {
                    $itemKey = self::toArrayKey($itemKey);
                }

                $results[$itemKey] = $itemValue;

            }

        }

        return $results;
    }

    /**
     * Remove a single key, or an array of keys from a given array using "dot" notation.
     *
     * Keys whose path does not exist are ignored.
     *
     * @param array<mixed> $array (Original array)
     * @param array<int|string>|string $keys (Key(s) to forget in "dot" notation)
     * @return void
     */
    public static function forget(array &$array, array|string $keys): void
    {

        foreach ((array)$keys as $key) {

            $parts = explode('.', is_int($key) ? (string)$key : $key);
            $last = array_pop($parts);
            $current = &$array;

            foreach ($parts as $part) {

                if (!isset($current[$part]) || !is_array($current[$part])) {

                    // Path does not exist

                    unset($current);
                    continue 2;

                }

                $current = &$current[$part];

            }

            unset($current[$last]);
            unset($current); // Break reference before next iteration

        }

    }

    /**
     * Returns the original array except given key(s).
     *
     * @param array<mixed> $array (Original array)
     * @param array<int|string>|string $keys (Keys to remove)
     * @return array<mixed>
     */
    public static function except(array $array, array|string $keys): array
    {
        return array_diff_key($array, array_flip((array)$keys));
    }

    /**
     * Returns the original array except given value(s).
     *
     * Values are compared as strings.
     *
     * @param array<mixed> $array (Original array)
     * @param array<mixed>|string $values (Values to remove)
     * @return array<mixed>
     * @throws Error (If a value is an object which cannot be converted to a string)
     */
    public static function exceptValues(array $array, array|string $values): array
    {
        // Values which cannot be cast to a string throw an Error, as documented
        return array_values(array_diff($array, (array)$values)); // @phpstan-ignore argument.type, argument.type
    }

    /**
     * Returns only desired key(s) from an array.
     *
     * @param array<mixed> $array (Original array)
     * @param array<int|string>|string $keys (Keys to return)
     * @return array<mixed>
     */
    public static function only(array $array, array|string $keys): array
    {
        return array_intersect_key($array, array_flip((array)$keys));
    }

    /**
     * Returns array of missing keys from the original array, or an empty array if none are missing.
     *
     * @param array<mixed> $array (Original array)
     * @param array<int|string>|string $keys (Keys to check)
     * @return array<int|string>
     */
    public static function missing(array $array, array|string $keys): array
    {
        return array_values(array_flip(array_diff_key(array_flip((array)$keys), $array)));
    }

    /**
     * Checks if keys are missing from the original array
     *
     * @param array<mixed> $array (Original array)
     * @param array<int|string>|string $keys (Keys to check)
     *
     * @return bool
     */
    public static function isMissing(array $array, array|string $keys): bool
    {
        return (bool)self::missing($array, $keys);
    }

    /**
     * Sort a multidimensional array by a given key in ascending (optionally, descending) order.
     *
     * @param array<array<mixed>> $array (Original array)
     * @param string $key (Key name to sort by)
     * @param bool $descending (Sort descending)
     * @return array<array<mixed>>
     * @throws ValueError (If the key does not exist in every item)
     */
    public static function multisort(array $array, string $key, bool $descending = false): array
    {

        $columns = array_column($array, $key);

        // SORT_NUMERIC applies to $array, which is used only to order items with equal $columns values

        array_multisort($columns, $descending ? SORT_DESC : SORT_ASC, $array, SORT_NUMERIC);

        return $array;

    }

    /**
     * Sort a numerically indexed array of multidimensional arrays by a given key in ascending (optionally, descending) order.
     *
     * If every value is numeric (or missing), values are compared as numbers.
     * Otherwise, all values are compared as strings.
     * Missing values are sorted first in ascending order.
     *
     * @param array<mixed> $array (Numerically indexed array of multidimensional arrays)
     * @param string $key (Key name to sort by in dot notation)
     * @param bool $descending (Sort descending)
     * @return array<int, mixed>
     * @throws Error (If a compared value is an object which cannot be converted to a string)
     */
    public static function numericMultisort(array $array, string $key, bool $descending = false): array
    {

        // Find each value once, rather than on every comparison

        $values = [];
        $numeric = true;

        foreach ($array as $k => $item) {

            $values[$k] = self::getPath($item, $key);

            if (!is_null($values[$k]) && !is_numeric($values[$k])) {
                $numeric = false;
            }

        }

        /*
         * The comparison is chosen once for the whole array so the order is consistent.
         * Mixing numeric and string comparisons can rank the same values differently
         * depending on their original order.
         */

        if ($numeric) {

            // Missing (null) values sort before all numbers, as they do when compared as strings

            $compare = fn(mixed $a, mixed $b): int => match (true) {
                $a === null && $b === null => 0,
                $a === null => -1,
                $b === null => 1,
                default => $a <=> $b,
            };

        } else {

            $compare = fn(mixed $a, mixed $b): int => strcmp(self::toString($a), self::toString($b));

        }

        uksort($array, function (int|string $a, int|string $b) use ($values, $compare, $descending): int {

            $comparison = $compare($values[$a], $values[$b]);

            return $descending ? -$comparison : $comparison;

        });

        return array_values($array);

    }

    /**
     * Rename array keys while preserving their order.
     *
     * If a new key already exists in the array, its value will be overwritten.
     *
     * @param array<mixed> $array (Original array)
     * @param array<int|string, int|string> $keys (Key/value pairs to rename)
     * @return array<mixed>
     * @throws TypeError (If a new key is an array or object)
     */
    public static function renameKeys(array $array, array $keys): array
    {

        $new_array = [];

        foreach ($array as $k => $v) {

            if (array_key_exists($k, $keys)) {

                $new_array[$keys[$k]] = $v;

            } else {

                $new_array[$k] = $v;

            }

        }

        return $new_array;

    }

    /**
     * Order an array based on an array of keys.
     *
     * Keys from the $order array which do not exist in the original array will be ignored.
     *
     * @param array<mixed> $array (Original array)
     * @param array<int|string> $order (Array of keys in the order to be returned)
     * @return array<mixed>
     */
    public static function order(array $array, array $order): array
    {
        return self::only(array_replace(array_flip($order), $array), array_keys($array));
    }

    /**
     * Get random items from array.
     *
     * If $count is greater than or equal to the number of items on the array,
     * the original array is returned in random order.
     *
     * The randomness is not cryptographically secure.
     *
     * @param array<mixed> $array (Original array)
     * @param int $count (Number of random items to return)
     * @return array<int, mixed>
     * @throws ValueError (If $count is less than 1 and the array is not empty)
     */
    public static function getRandomItems(array $array, int $count): array
    {

        if (count($array) <= $count) {
            $shuffled = $array;
            shuffle($shuffled);
            return $shuffled;
        }

        $keys = array_rand($array, $count);

        // Ensure $keys is always an array
        if (!is_array($keys)) {
            $keys = [$keys];
        }

        return array_map(fn($key) => $array[$key], $keys);

    }

    /**
     * Convert array into a query string.
     *
     * @param array<mixed> $array (Original array)
     * @return string
     */
    public static function query(array $array): string
    {
        return http_build_query($array, '', '&', PHP_QUERY_RFC3986);
    }

    /**
     * Return an array of values which exist in a given array.
     *
     * Nested values are searched, and values are compared as strings.
     *
     * @param array<mixed> $array (Original array)
     * @param array<mixed> $values (Values to search for)
     * @return array<mixed>
     * @throws Error (If a value is an object which cannot be converted to a string)
     */
    public static function getAnyValues(array $array, array $values): array
    {
        // Values which cannot be cast to a string throw an Error, as documented
        return array_intersect($values, self::dot($array)); // @phpstan-ignore argument.type, argument.type
    }

    /**
     * Do any values exist in a given array.
     *
     * Nested values are searched, and values are compared as strings.
     *
     * @param array<mixed> $array (Original array)
     * @param array<mixed> $values (Values to search for)
     * @return bool
     * @throws Error (If a value is an object which cannot be converted to a string)
     */
    public static function hasAnyValues(array $array, array $values): bool
    {
        return !empty(self::getAnyValues($array, $values));
    }

    /**
     * Do all values exist in a given array.
     *
     * Nested values are searched, and values are compared as strings.
     *
     * @param array<mixed> $array (Original array)
     * @param array<mixed> $values (Values to search for)
     * @return bool
     * @throws Error (If a value is an object which cannot be converted to a string)
     */
    public static function hasAllValues(array $array, array $values): bool
    {
        return count(self::getAnyValues($array, $values)) === count($values);
    }

    /**
     * Ensure a numerically indexed array of arrays has a given item based on a unique key.
     *
     * The item is appended if no existing item has an identical (===) value for the unique key.
     *
     * @param array<array<mixed>> $array (Numerically indexed array of arrays)
     * @param array<mixed> $item (Item to exist)
     * @param string $unique_key (Unique array key in "dot" notation)
     * @return array<array<mixed>>
     * @throws TypeError (If an existing item is not an array)
     */
    public static function ensureHas(array $array, array $item, string $unique_key): array
    {

        $item_identifier = self::get($item, $unique_key);

        foreach ($array as $v) {

            if (self::get($v, $unique_key) === $item_identifier) {
                return $array;
            }

        }

        $array[] = $item;

        return $array;

    }

    /**
     * Get an item from an array by walking each "dot" notation segment.
     *
     * @param mixed $array
     * @param string $key
     * @param mixed $default
     * @return mixed
     */
    private static function getPath(mixed $array, string $key, mixed $default = NULL): mixed
    {

        foreach (explode('.', $key) as $segment) {

            if (!is_array($array) || !array_key_exists($segment, $array)) {

                return $default;

            }

            $array = $array[$segment];

        }

        return $array;

    }

    /**
     * Convert a value to an array key the same way PHP does.
     *
     * @param mixed $key
     * @return int|string
     * @throws TypeError
     */
    private static function toArrayKey(mixed $key): int|string
    {

        if (is_int($key) || is_string($key)) {
            return $key;
        }

        if (is_null($key)) {
            return '';
        }

        if (is_bool($key) || is_float($key)) {
            return (int)$key;
        }

        if (is_resource($key) || gettype($key) === 'resource (closed)') {
            return (int)$key;
        }

        throw new TypeError('Illegal offset type');

    }

    /**
     * Convert a value to a string the same way PHP does.
     *
     * @param mixed $value
     * @return string
     * @throws Error
     */
    private static function toString(mixed $value): string
    {

        if (is_scalar($value) || is_null($value) || $value instanceof Stringable) {
            return (string)$value;
        }

        if (is_array($value)) {
            return 'Array';
        }

        if (is_object($value)) {
            throw new Error(sprintf('Object of class %s could not be converted to string', get_class($value)));
        }

        return print_r($value, true); // Open or closed resource, as "Resource id #n"

    }

}
