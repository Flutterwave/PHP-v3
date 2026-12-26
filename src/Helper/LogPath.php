<?php

declare(strict_types=1);

namespace Flutterwave\Helper;

/**
 * Resolves the directory the SDK writes its log files to.
 */
final class LogPath
{
    public const ENV_KEY = 'FLW_LOG_DIR';
    public const DEFAULT_DIR = 'logs';

    /**
     * An absolute FLW_LOG_DIR is used as is, a relative one is resolved from $rootPath.
     */
    public static function resolve(string $rootPath): string
    {
        $dir = $_ENV[self::ENV_KEY] ?? $_SERVER[self::ENV_KEY] ?? getenv(self::ENV_KEY);
        $dir = is_string($dir) ? trim($dir) : '';

        if ($dir === '') {
            $dir = self::DEFAULT_DIR;
        }

        if (self::isAbsolute($dir)) {
            return $dir;
        }

        return rtrim($rootPath, '/\\') . DIRECTORY_SEPARATOR . $dir;
    }

    private static function isAbsolute(string $path): bool
    {
        return preg_match('~^([a-zA-Z]:)?[/\\\\]~', $path) === 1;
    }
}
