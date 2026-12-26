<?php

declare(strict_types=1);

namespace Flutterwave\Test\Unit\Helper;

use Flutterwave\Helper\LogPath;
use PHPUnit\Framework\TestCase;

class LogPathTest extends TestCase
{
    private array $env;
    private array $server;
    /** @var string|false */
    private $processEnv;

    protected function setUp(): void
    {
        $this->env = $_ENV;
        $this->server = $_SERVER;
        $this->processEnv = getenv(LogPath::ENV_KEY);
        unset($_ENV[LogPath::ENV_KEY], $_SERVER[LogPath::ENV_KEY]);
        putenv(LogPath::ENV_KEY);
    }

    protected function tearDown(): void
    {
        $_ENV = $this->env;
        $_SERVER = $this->server;
        putenv($this->processEnv === false ? LogPath::ENV_KEY : LogPath::ENV_KEY . '=' . $this->processEnv);
    }

    public function testDefaultsToLogsDirectoryUnderRoot(): void
    {
        self::assertSame('/app' . DIRECTORY_SEPARATOR . 'logs', LogPath::resolve('/app/'));
    }

    public function testEmptyValueFallsBackToDefault(): void
    {
        $_ENV[LogPath::ENV_KEY] = ' ';
        self::assertSame('/app' . DIRECTORY_SEPARATOR . 'logs', LogPath::resolve('/app'));
    }

    public function testRelativeDirectoryIsResolvedFromRoot(): void
    {
        $_ENV[LogPath::ENV_KEY] = 'storage/logs';
        self::assertSame('/app' . DIRECTORY_SEPARATOR . 'storage/logs', LogPath::resolve('/app'));
    }

    /**
     * @dataProvider absolutePaths
     */
    public function testAbsoluteDirectoryIsUsedAsIs(string $path): void
    {
        $_ENV[LogPath::ENV_KEY] = $path;
        self::assertSame($path, LogPath::resolve('/app'));
    }

    public static function absolutePaths(): array
    {
        return [['/var/log/flutterwave'], ['C:\\logs'], ['C:/logs']];
    }

    public function testReadsProcessEnvironment(): void
    {
        putenv(LogPath::ENV_KEY . '=/var/log/flutterwave');
        self::assertSame('/var/log/flutterwave', LogPath::resolve('/app'));
    }
}
