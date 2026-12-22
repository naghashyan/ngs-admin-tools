<?php

namespace ngs\AdminTools\util;

use InvalidArgumentException;

final class Sql
{
    /** Accept plain or backtick-quoted SQL identifiers, optionally qualified by one name. */
    public static function isIdentifier(mixed $value, bool $qualified = true): bool
    {
        $part = '(?:[A-Za-z_][A-Za-z0-9_]*|`[A-Za-z_][A-Za-z0-9_]*`)';
        return is_string($value) && preg_match('/\A' . $part . ($qualified ? '(?:\.' . $part . ')?' : '') . '\z/', $value) === 1;
    }

    public static function identifier(mixed $value, bool $qualified = true): string
    {
        if (!self::isIdentifier($value, $qualified)) {
            throw new InvalidArgumentException('Invalid SQL identifier');
        }
        return $value;
    }

    /** Build a placeholder list and append its values in the same order. */
    public static function bindList(array $values, array &$params, ?string $prefix = null): string
    {
        if ($values === []) {
            throw new InvalidArgumentException('SQL value list must not be empty');
        }
        $placeholders = [];
        foreach (array_values($values) as $index => $value) {
            if (!is_scalar($value)) {
                throw new InvalidArgumentException('Invalid SQL list value');
            }
            if ($prefix === null) {
                $params[] = $value;
                $placeholders[] = '?';
            } else {
                $name = $prefix . $index;
                $params[$name] = $value;
                $placeholders[] = ':' . $name;
            }
        }
        return implode(', ', $placeholders);
    }
}
