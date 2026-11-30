<?php

declare(strict_types=1);

namespace RikyMds\Magika;

/**
 * Runs Google's Magika (Python package) through proc_open() and returns one
 * Result per file.
 *
 * One Python process per call, for all the files you pass: loading the model is
 * the slow part (about 0.2 s), so identify a whole upload at once rather than
 * file by file.
 *
 * Works where exec() and shell_exec() are disabled, as long as proc_open() is
 * allowed (the usual case on shared hosting).
 */
final class Magika
{
    private string $helper;

    /**
     * @param string      $python  Path to a Python 3.8+ interpreter that has the `magika` package installed.
     * @param float       $timeout Seconds before the Python process is killed.
     * @param string|null $helper  Path to magika_helper.py (defaults to the one shipped with this package).
     */
    public function __construct(
        private string $python,
        private float $timeout = 10.0,
        ?string $helper = null,
    ) {
        $this->helper = $helper ?? dirname(__DIR__) . '/resources/magika_helper.py';
    }

    /**
     * Builds an instance from environment variables: MAGIKA_PYTHON (required)
     * and MAGIKA_TIMEOUT (optional, seconds). Returns null if MAGIKA_PYTHON is
     * not set, so you can fall back to finfo.
     *
     * @param array<string, string>|null $env Defaults to getenv().
     */
    public static function fromEnv(?array $env = null): ?self
    {
        $env ??= getenv();
        $python = trim((string) ($env['MAGIKA_PYTHON'] ?? ''));
        if ($python === '') {
            return null;
        }
        $timeout = (float) ($env['MAGIKA_TIMEOUT'] ?? 10);

        return new self($python, $timeout > 0 ? $timeout : 10.0);
    }

    /**
     * Quick check that does not start Python: proc_open() is available and the
     * interpreter and helper files exist. Use bin/magika-check for a full test.
     */
    public function isAvailable(): bool
    {
        return function_exists('proc_open') && is_file($this->python) && is_file($this->helper);
    }

    public function identifyPath(string $path): Result
    {
        return $this->identifyPaths([$path])[$path];
    }

    /**
     * @param list<string> $paths
     *
     * @return array<string, Result> Keyed by the paths you passed. A file that
     *                               could not be read gets a Result with an error.
     *
     * @throws MagikaException If Python cannot be started, times out or returns
     *                         something unexpected. Catch it to fall back to finfo.
     */
    public function identifyPaths(array $paths): array
    {
        $paths = array_values(array_unique(array_map('strval', $paths)));
        if ($paths === []) {
            return [];
        }
        $data = $this->run($paths);

        $results = [];
        foreach ($paths as $path) {
            $raw = $data['results'][$path] ?? null;
            $results[$path] = is_array($raw)
                ? Result::fromArray($path, $raw)
                : Result::failed($path, 'missing_result');
        }

        return $results;
    }

    /**
     * Versions reported by the helper, e.g. ['magika_version' => '1.0.3', 'model' => 'standard_v3_3'].
     *
     * @return array{magika_version: ?string, model: ?string}
     *
     * @throws MagikaException
     */
    public function version(): array
    {
        $data = $this->run([]);

        return [
            'magika_version' => isset($data['magika_version']) ? (string) $data['magika_version'] : null,
            'model'          => isset($data['model']) ? (string) $data['model'] : null,
        ];
    }

    /**
     * @param list<string> $paths
     *
     * @return array<string, mixed>
     */
    private function run(array $paths): array
    {
        if (!function_exists('proc_open')) {
            throw new MagikaException('proc_open() is disabled in this PHP installation.', MagikaException::UNAVAILABLE);
        }
        if (!is_file($this->python)) {
            throw new MagikaException("Python interpreter not found: {$this->python}", MagikaException::UNAVAILABLE);
        }
        if (!is_file($this->helper)) {
            throw new MagikaException("Helper script not found: {$this->helper}", MagikaException::UNAVAILABLE);
        }

        // stdout and stderr go to temporary files instead of pipes: no need to
        // read both in parallel to avoid a deadlock, and the timeout stays simple.
        $outFile = tempnam(sys_get_temp_dir(), 'mgk');
        $errFile = tempnam(sys_get_temp_dir(), 'mgk');
        if ($outFile === false || $errFile === false) {
            throw new MagikaException('Cannot create temporary files in ' . sys_get_temp_dir(), MagikaException::FAILED);
        }

        try {
            $process = @proc_open(
                [$this->python, $this->helper],
                [0 => ['pipe', 'r'], 1 => ['file', $outFile, 'w'], 2 => ['file', $errFile, 'w']],
                $pipes,
                null,
                ['OMP_NUM_THREADS' => '1'] + self::inheritedEnv(),
            );
            if (!is_resource($process)) {
                throw new MagikaException('Cannot start the Python process.', MagikaException::UNAVAILABLE);
            }

            fwrite($pipes[0], json_encode($paths, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
            fclose($pipes[0]);

            $deadline = microtime(true) + $this->timeout;
            do {
                $status = proc_get_status($process);
                if (!$status['running']) {
                    break;
                }
                usleep(20000);
            } while (microtime(true) < $deadline);

            if ($status['running']) {
                proc_terminate($process, 9);
                proc_close($process);
                throw new MagikaException(sprintf('Magika did not answer within %.1f s.', $this->timeout), MagikaException::TIMEOUT);
            }
            proc_close($process);

            $stdout = (string) @file_get_contents($outFile);
            $stderr = trim((string) @file_get_contents($errFile));
        } finally {
            @unlink($outFile);
            @unlink($errFile);
        }

        $exitCode = (int) $status['exitcode'];
        if ($exitCode === 3) {
            throw new MagikaException('Python cannot import magika: ' . self::lastLine($stderr), MagikaException::UNAVAILABLE, $stderr);
        }
        $data = json_decode($stdout, true);
        if ($exitCode !== 0 || !is_array($data) || !isset($data['results']) || !is_array($data['results'])) {
            throw new MagikaException(
                "Magika failed (exit code {$exitCode}): " . self::lastLine($stderr),
                MagikaException::FAILED,
                $stderr,
            );
        }

        return $data;
    }

    /**
     * Environment for the child process. Passing an explicit array to
     * proc_open() replaces the whole environment, so copy the current one.
     *
     * @return array<string, string>
     */
    private static function inheritedEnv(): array
    {
        $env = getenv();

        return is_array($env) ? $env : [];
    }

    private static function lastLine(string $text): string
    {
        $lines = preg_split('/\R/', trim($text)) ?: [];
        $last = trim((string) end($lines));

        return $last !== '' ? $last : 'no error output';
    }
}
