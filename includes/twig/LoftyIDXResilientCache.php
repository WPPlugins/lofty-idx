<?php

namespace LoftyIDX\includes\twig;

use Twig\Cache\CacheInterface;

defined('ABSPATH') || exit;

/**
 * Wraps another Twig cache and degrades to no-cache instead of throwing.
 *
 * Some managed hosts (WP Engine for one) periodically revoke write access to
 * plugin subdirectories. The writability probe in
 * LoftyIDXTemplateServiceProvider::getCachePath() runs once, when the Twig
 * environment is built, so a directory that turns read-only later still blows
 * up inside FilesystemCache::write() and fatals the listing page.
 *
 * Twig\Environment::loadTemplate() falls back to eval()-ing the compiled source
 * whenever the cache behaves as a no-op, so swallowing these failures costs a
 * recompile per request but keeps the page alive.
 */
class LoftyIDXResilientCache implements CacheInterface
{
    /**
     * @var CacheInterface
     */
    private $inner;

    /**
     * Error signatures already logged during this request.
     * A single page renders dozens of templates and would otherwise
     * repeat the same message for every one of them.
     *
     * @var array<string, bool>
     */
    private $logged = [];

    public function __construct(CacheInterface $inner)
    {
        $this->inner = $inner;
    }

    public function generateKey(string $name, string $className): string
    {
        return $this->inner->generateKey($name, $className);
    }

    public function write(string $key, string $content): void
    {
        try {
            $this->inner->write($key, $content);
        } catch (\Throwable $e) {
            $this->logOnce('write', $e);
        }
    }

    public function load(string $key): void
    {
        try {
            $this->inner->load($key);
        } catch (\Throwable $e) {
            $this->logOnce('load', $e);
        }
    }

    public function getTimestamp(string $key): int
    {
        try {
            return $this->inner->getTimestamp($key);
        } catch (\Throwable $e) {
            $this->logOnce('getTimestamp', $e);

            // Treat an unreadable entry as stale so Twig recompiles.
            return 0;
        }
    }

    /**
     * Logs one warning per operation per request.
     */
    private function logOnce(string $operation, \Throwable $e): void
    {
        if (isset($this->logged[$operation])) {
            return;
        }

        $this->logged[$operation] = true;

        if (function_exists('error_log')) {
            error_log(sprintf(
                'Lofty IDX: template cache %s failed, falling back to no-cache for this request. %s',
                $operation,
                $e->getMessage()
            ));
        }
    }
}
