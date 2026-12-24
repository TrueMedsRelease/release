<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class SqlDumpImporter
{
    public static function isExecAvailable(): bool
    {
        if (!function_exists('exec')) {
            return false;
        }
        $disabled = array_map(
            static fn (string $fn): string => strtolower(trim($fn)),
            explode(',', (string) ini_get('disable_functions'))
        );

        return !in_array('exec', $disabled, true);
    }

    /**
     * Imports a SQL dump using the native `mysql` CLI when available, falling back
     * to pure-PHP PDO streaming when `exec()` is disabled, the connection is not MySQL,
     * or the `mysql` CLI cannot be launched (missing binary / non-executable / tempnam failure).
     *
     * Always returns `[bool $ok, array<int, string> $output, int $exitCode]`.
     *
     * @return array{0: bool, 1: array<int, string>, 2: int}
     */
    public static function import(string $sqlPath): array
    {
        $conn     = DB::connection();
        $connName = $conn->getName();
        $cfg      = (array) $conn->getConfig();
        $driver   = strtolower((string) ($cfg['driver'] ?? 'mysql'));

        if ($driver === 'mysql' && self::isExecAvailable()) {
            [$status, $output, $exitCode] = self::importViaCli($sqlPath, $cfg, storage_path('app'));
            if ($status === 'ok') {
                return [true, $output, 0];
            }
            if ($status === 'failed') {
                return [false, $output, $exitCode];
            }
            // $status === 'unavailable': fall through to pure-PHP PDO importer
        }

        try {
            self::importViaPdo($sqlPath, $conn->getPdo());

            return [true, [], 0];
        } catch (\Throwable $e) {
            return [false, [$e->getMessage()], 1];
        } finally {
            // Reset the shared Laravel connection so session-level dump settings
            // (SQL_MODE, time_zone, FOREIGN_KEY_CHECKS, LOCK TABLES) never leak
            // into subsequent queries or terminate() middleware.
            DB::purge($connName);
        }
    }

    /**
     * Builds the `[client]` section for `mysql --defaults-extra-file`.
     * Strips CR/LF/NUL to prevent INI directive injection and handles array read/write hosts.
     */
    public static function buildDefaultsFileContent(array $cfg): string
    {
        $rawHost = $cfg['host'] ?? env('DB_HOST', '127.0.0.1');
        if (is_array($rawHost)) {
            $rawHost = reset($rawHost) ?: '127.0.0.1';
        }

        $host     = (string) $rawHost;
        $port     = (string) ($cfg['port'] ?? env('DB_PORT', '3306'));
        $socket   = (string) ($cfg['unix_socket'] ?? env('DB_SOCKET', ''));
        $user     = (string) ($cfg['username'] ?? env('DB_USERNAME', ''));
        $password = (string) ($cfg['password'] ?? env('DB_PASSWORD', ''));
        $charset  = (string) ($cfg['charset'] ?? '');
        $options  = is_array($cfg['options'] ?? null) ? $cfg['options'] : [];
        $sslCa    = (defined('PDO::MYSQL_ATTR_SSL_CA') && isset($options[\PDO::MYSQL_ATTR_SSL_CA]))
            ? (string) $options[\PDO::MYSQL_ATTR_SSL_CA]
            : '';

        $escape = static function (string $v): string {
            $clean = str_replace(["\r", "\n", "\0"], '', $v);

            return str_replace(['\\', '"'], ['\\\\', '\\"'], $clean);
        };

        $lines = [
            '[client]',
            'user="' . $escape($user) . '"',
            'password="' . $escape($password) . '"',
        ];

        if ($socket !== '') {
            $lines[] = 'protocol=SOCKET';
            $lines[] = 'socket="' . $escape($socket) . '"';
        } else {
            if ($host !== '') {
                $lines[] = 'host="' . $escape($host) . '"';
            }
            if ($port !== '' && (int) $port > 0) {
                $lines[] = 'port=' . (int) $port;
            }
        }

        if ($charset !== '') {
            $lines[] = 'default-character-set="' . $escape($charset) . '"';
        }
        if ($sslCa !== '') {
            $lines[] = 'ssl-ca="' . $escape($sslCa) . '"';
        }

        return implode("\n", $lines) . "\n";
    }

    /**
     * Returns `['ok'|'unavailable'|'failed', array<int, string> $output, int $exitCode]`.
     *
     * @return array{0: string, 1: array<int, string>, 2: int}
     */
    public static function importViaCli(string $sqlPath, array $cfg, string $tmpDir): array
    {
        $database = trim((string) ($cfg['database'] ?? env('DB_DATABASE', '')));
        if ($database === '' || $database[0] === '-') {
            return ['failed', ['Invalid or empty database name for mysql CLI import'], 1];
        }

        if (!is_dir($tmpDir)) {
            @mkdir($tmpDir, 0770, true);
        }

        $cnfPath = @tempnam($tmpDir, 'mycnf_');
        if ($cnfPath === false) {
            return ['unavailable', ["Failed to create temporary MySQL defaults file in {$tmpDir}"], 1];
        }

        try {
            @chmod($cnfPath, 0600);
            if (@file_put_contents($cnfPath, self::buildDefaultsFileContent($cfg)) === false) {
                return ['unavailable', ['Failed to write temporary MySQL defaults file'], 1];
            }

            $command = sprintf(
                'mysql --defaults-extra-file=%s %s < %s 2>&1',
                escapeshellarg($cnfPath),
                escapeshellarg($database),
                escapeshellarg($sqlPath)
            );

            $output   = [];
            $exitCode = 0;
            exec($command, $output, $exitCode);

            if ($exitCode === 0) {
                return ['ok', $output, 0];
            }
            if ($exitCode === 126 || $exitCode === 127) {
                return ['unavailable', $output, $exitCode];
            }

            return ['failed', $output, $exitCode];
        } finally {
            @unlink($cnfPath);
        }
    }

    /**
     * Pure-PHP streaming SQL dump importer using a PDO connection.
     * Handles both ERRMODE_EXCEPTION and ERRMODE_SILENT/ERRMODE_WARNING PDOs,
     * and cleans up transactions/locks on failure.
     */
    public static function importViaPdo(string $sqlPath, \PDO $pdo): void
    {
        $index  = 0;
        $driver = '';
        try {
            $driver = strtolower((string) $pdo->getAttribute(\PDO::ATTR_DRIVER_NAME));
        } catch (\Throwable $e) {
            // ignore attribute query failure
        }

        try {
            foreach (self::iterateStatements($sqlPath) as $statement) {
                $index++;
                $res = $pdo->exec($statement);
                if ($res === false) {
                    $info = $pdo->errorInfo();
                    $msg  = $info[2] ?? 'Unknown PDO error';
                    throw new \RuntimeException("PDO SQL error at statement #{$index}: {$msg}");
                }
            }
        } catch (\Throwable $e) {
            try {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
            } catch (\Throwable $ignore) {
            }
            if ($driver === 'mysql') {
                try {
                    $pdo->exec('UNLOCK TABLES');
                } catch (\Throwable $ignore) {
                }
            }

            if ($e instanceof \RuntimeException && strpos($e->getMessage(), 'PDO SQL error at statement #') === 0) {
                throw $e;
            }

            throw new \RuntimeException(
                "SQL import failed at statement #{$index}: " . $e->getMessage(),
                (int) $e->getCode(),
                $e
            );
        }
    }

    /**
     * Streams individual SQL statements from a dump file without loading the entire file into RAM.
     * Uses `strcspn()` chunk scanning for high throughput on multi-megabyte dumps.
     * Strips UTF-8 BOM, preserves MySQL conditional comments (/*!...*\/), and supports DELIMITER.
     *
     * @return \Generator<int, string>
     */
    public static function iterateStatements(string $sqlPath): \Generator
    {
        if (!is_file($sqlPath) || !is_readable($sqlPath)) {
            throw new \RuntimeException("Unable to open SQL dump file: {$sqlPath}");
        }

        $fp = @fopen($sqlPath, 'rb');
        if ($fp === false) {
            throw new \RuntimeException("Unable to open SQL dump file: {$sqlPath}");
        }

        $delimiter            = ';';
        $delimFirst           = ';';
        $delimLen             = 1;
        $normalStopChars      = "'\"`#/-;";
        $buffer               = '';
        $inSingle             = false;
        $inDouble             = false;
        $inBacktick           = false;
        $inBlockComment       = false;
        $inConditionalComment = false;
        $firstLine            = true;

        try {
            while (($line = fgets($fp)) !== false) {
                if ($firstLine) {
                    $firstLine = false;
                    if (strncmp($line, "\xEF\xBB\xBF", 3) === 0) {
                        $line = substr($line, 3);
                    }
                }

                if (!$inSingle && !$inDouble && !$inBacktick && !$inBlockComment && !$inConditionalComment) {
                    $trimmed = ltrim($line);
                    if (
                        $trimmed === ''
                        || strpos($trimmed, '-- ') === 0
                        || strpos($trimmed, "--\t") === 0
                        || $trimmed === "--\n"
                        || $trimmed === "--\r\n"
                        || $trimmed === "--\r"
                        || $trimmed[0] === '#'
                    ) {
                        continue;
                    }
                    if (trim($buffer) === '' && preg_match('/^DELIMITER\s+(\S+)(?:\s+(?:--.*|#.*))?\s*$/i', trim($trimmed), $m)) {
                        $delimiter       = $m[1];
                        $delimFirst      = $delimiter[0];
                        $delimLen        = strlen($delimiter);
                        $normalStopChars = "'\"`#/-*" . $delimFirst;
                        $buffer          = '';
                        continue;
                    }
                }

                $len = strlen($line);
                $i   = 0;

                while ($i < $len) {
                    if ($inBlockComment) {
                        $endPos = strpos($line, '*/', $i);
                        if ($endPos === false) {
                            break;
                        }
                        $inBlockComment = false;
                        $buffer .= ' ';
                        $i = $endPos + 2;
                        continue;
                    }

                    if ($inSingle) {
                        $span = strcspn($line, "'\\", $i);
                        if ($span > 0) {
                            $buffer .= substr($line, $i, $span);
                            $i += $span;
                            if ($i >= $len) {
                                break;
                            }
                        }
                        $ch   = $line[$i];
                        $next = ($i + 1 < $len) ? $line[$i + 1] : '';
                        $buffer .= $ch;
                        if ($ch === '\\' && $next !== '') {
                            $buffer .= $next;
                            $i += 2;
                            continue;
                        }
                        if ($ch === "'") {
                            if ($next === "'") {
                                $buffer .= $next;
                                $i += 2;
                                continue;
                            }
                            $inSingle = false;
                        }
                        $i++;
                        continue;
                    }

                    if ($inDouble) {
                        $span = strcspn($line, '"\\', $i);
                        if ($span > 0) {
                            $buffer .= substr($line, $i, $span);
                            $i += $span;
                            if ($i >= $len) {
                                break;
                            }
                        }
                        $ch   = $line[$i];
                        $next = ($i + 1 < $len) ? $line[$i + 1] : '';
                        $buffer .= $ch;
                        if ($ch === '\\' && $next !== '') {
                            $buffer .= $next;
                            $i += 2;
                            continue;
                        }
                        if ($ch === '"') {
                            if ($next === '"') {
                                $buffer .= $next;
                                $i += 2;
                                continue;
                            }
                            $inDouble = false;
                        }
                        $i++;
                        continue;
                    }

                    if ($inBacktick) {
                        $span = strcspn($line, '`', $i);
                        if ($span > 0) {
                            $buffer .= substr($line, $i, $span);
                            $i += $span;
                            if ($i >= $len) {
                                break;
                            }
                        }
                        $next = ($i + 1 < $len) ? $line[$i + 1] : '';
                        $buffer .= '`';
                        if ($next === '`') {
                            $buffer .= '`';
                            $i += 2;
                            continue;
                        }
                        $inBacktick = false;
                        $i++;
                        continue;
                    }

                    // Fast-skip ordinary SQL characters
                    $stopMask = $inConditionalComment ? ($normalStopChars . '*') : $normalStopChars;
                    $span     = strcspn($line, $stopMask, $i);
                    if ($span > 0) {
                        $buffer .= substr($line, $i, $span);
                        $i += $span;
                        if ($i >= $len) {
                            break;
                        }
                    }

                    $ch   = $line[$i];
                    $next = ($i + 1 < $len) ? $line[$i + 1] : '';

                    if ($inConditionalComment && $ch === '*' && $next === '/') {
                        $inConditionalComment = false;
                        $beforeClose          = rtrim($buffer);
                        $buffer              .= '*/';
                        $i                   += 2;
                        if (
                            $delimLen > 0
                            && strlen($beforeClose) >= $delimLen
                            && substr($beforeClose, -$delimLen) === $delimiter
                        ) {
                            $stmt = trim($buffer);
                            if ($stmt !== '') {
                                yield $stmt;
                            }
                            $buffer = '';
                        }
                        continue;
                    }

                    if ($ch === '/' && $next === '*') {
                        $third = ($i + 2 < $len) ? $line[$i + 2] : '';
                        if ($third === '!') {
                            $inConditionalComment = true;
                            $buffer .= '/*!';
                            $i += 3;
                        } else {
                            $inBlockComment = true;
                            $i += 2;
                        }
                        continue;
                    }

                    if (
                        !$inConditionalComment
                        && (
                            $ch === '#'
                            || (
                                $ch === '-'
                                && $next === '-'
                                && (($i + 2 >= $len) || $line[$i + 2] === ' ' || $line[$i + 2] === "\t" || $line[$i + 2] === "\r" || $line[$i + 2] === "\n")
                            )
                        )
                    ) {
                        $buffer .= "\n";
                        break;
                    }

                    if ($ch === "'") {
                        $inSingle = true;
                        $buffer .= $ch;
                        $i++;
                        continue;
                    }
                    if ($ch === '"') {
                        $inDouble = true;
                        $buffer .= $ch;
                        $i++;
                        continue;
                    }
                    if ($ch === '`') {
                        $inBacktick = true;
                        $buffer .= $ch;
                        $i++;
                        continue;
                    }

                    if (
                        !$inConditionalComment
                        && $ch === $delimFirst
                        && ($delimLen === 1 || substr($line, $i, $delimLen) === $delimiter)
                    ) {
                        $stmt = trim($buffer);
                        if ($stmt !== '') {
                            yield $stmt;
                        }
                        $buffer = '';
                        $i += $delimLen;
                        continue;
                    }

                    $buffer .= $ch;
                    $i++;
                }
            }

            $tail = trim($buffer);
            if ($tail !== '') {
                yield $tail;
            }
        } finally {
            fclose($fp);
        }
    }
}
