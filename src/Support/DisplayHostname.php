<?php

namespace CustomDisplayAddress\Support;

use App\Models\Allocation;

final class DisplayHostname
{
    public const MAX_LENGTH = 253;

    public static function invalidMessage(): string
    {
        return 'Enter a valid hostname or IP address without a protocol, port, path, or whitespace.';
    }

    public static function normalize(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $hostname = trim($value);

        if ($hostname === '') {
            return null;
        }

        if (
            strlen($hostname) >= 2
            && $hostname[0] === '['
            && $hostname[strlen($hostname) - 1] === ']'
        ) {
            $inner = substr($hostname, 1, -1);

            if (filter_var($inner, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false) {
                $hostname = $inner;
            }
        }

        if (str_contains($hostname, ':') === false && str_ends_with($hostname, '.')) {
            $hostname = substr($hostname, 0, -1);
        }

        return strtolower($hostname);
    }

    public static function isValidInput(mixed $value): bool
    {
        if ($value === null) {
            return true;
        }

        if (! is_string($value)) {
            return false;
        }

        $hostname = self::normalize($value);

        if ($hostname === null) {
            return true;
        }

        return self::isValid($hostname);
    }

    public static function isValid(string $hostname): bool
    {
        if ($hostname === '' || strlen($hostname) > self::MAX_LENGTH) {
            return false;
        }

        if (preg_match('/[\x00-\x20\x7F]/', $hostname) === 1 || preg_match('/\s/u', $hostname) === 1) {
            return false;
        }

        foreach (['://', '/', '?', '#', '@', '\\', '[', ']'] as $forbidden) {
            if (str_contains($hostname, $forbidden)) {
                return false;
            }
        }

        if (
            filter_var($hostname, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false
            || filter_var($hostname, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false
        ) {
            return true;
        }

        if (str_contains($hostname, ':')) {
            return false;
        }

        if (preg_match('/^[0-9.]+$/', $hostname) === 1) {
            return false;
        }

        return preg_match(
            '/^(?=.{1,253}$)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)*[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?$/i',
            $hostname
        ) === 1;
    }

    public static function format(string $hostname, Allocation $allocation): ?string
    {
        $hostname = self::normalize($hostname);

        if ($hostname === null || ! self::isValid($hostname)) {
            return null;
        }

        $port = $allocation->port;

        if (! is_int($port) && ! (is_string($port) && ctype_digit($port))) {
            return null;
        }

        $port = (int) $port;

        if ($port < 1 || $port > 65535) {
            return null;
        }

        $host = filter_var($hostname, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false
            ? "[{$hostname}]"
            : $hostname;

        return $allocation->show_port ? "{$host}:{$port}" : $host;
    }
}
