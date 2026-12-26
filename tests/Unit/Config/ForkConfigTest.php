<?php

declare(strict_types=1);

namespace Flutterwave\Test\Unit\Config;

use Flutterwave\Config\AbstractConfig;
use Flutterwave\Config\ForkConfig;
use Flutterwave\Helper\LogPath;
use Flutterwave\Monitoring\SignozServiceLogger;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use ReflectionProperty;

class ForkConfigTest extends TestCase
{
    /** @var array<int, array{0: ReflectionProperty, 1: mixed}> */
    private array $statics = [];
    private ?string $previousDir;
    private string $logDir;

    protected function setUp(): void
    {
        // no cached config, and no telemetry call while the config is built.
        $this->setStatic(AbstractConfig::class, 'instance', null);
        $this->setStatic(SignozServiceLogger::class, 'appCreatedSent', true);

        $this->previousDir = $_ENV[LogPath::ENV_KEY] ?? null;
        $this->logDir = sys_get_temp_dir() . '/' . uniqid('flw-logs-', true);
        $_ENV[LogPath::ENV_KEY] = $this->logDir;
    }

    protected function tearDown(): void
    {
        foreach ($this->statics as [$property, $value]) {
            $property->setValue(null, $value);
        }

        if ($this->previousDir === null) {
            unset($_ENV[LogPath::ENV_KEY]);
        } else {
            $_ENV[LogPath::ENV_KEY] = $this->previousDir;
        }

        array_map('unlink', glob($this->logDir . '/*') ?: []);
        if (is_dir($this->logDir)) {
            rmdir($this->logDir);
        }
    }

    public function testWritesLogsToConfiguredDirectory(): void
    {
        ForkConfig::setUp('secret', 'public', 'enc', 'staging')->getLoggerInstance()->notice('test');

        self::assertCount(1, glob($this->logDir . '/flutterwave-php-*.log'));
    }

    public function testUsesCustomLogger(): void
    {
        $logger = new NullLogger();
        $config = ForkConfig::setUp('secret', 'public', 'enc', 'staging', $logger);

        self::assertSame($logger, $config->getLoggerInstance());
    }

    /**
     * @param mixed $value
     */
    private function setStatic(string $class, string $name, $value): void
    {
        $property = new ReflectionProperty($class, $name);
        $property->setAccessible(true);
        $this->statics[] = [$property, $property->getValue()];
        $property->setValue(null, $value);
    }
}
