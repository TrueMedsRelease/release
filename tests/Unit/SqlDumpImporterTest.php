<?php

namespace Tests\Unit;

use App\Services\SqlDumpImporter;
use PHPUnit\Framework\TestCase;

class SqlDumpImporterTest extends TestCase
{
    private function withTempSql(string $sql, callable $fn): void
    {
        $path = tempnam(sys_get_temp_dir(), 'sqldump_test_');
        $this->assertNotFalse($path);
        file_put_contents($path, $sql);
        try {
            $fn($path);
        } finally {
            @unlink($path);
        }
    }

    public function test_iterates_statements_with_bom_comments_quotes_and_delimiters(): void
    {
        $sql = "\xEF\xBB\xBF" . <<<'SQL'
-- Leading comment
# Hash comment
/*!40101 SET NAMES utf8mb4 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE; */

CREATE TABLE `weird``;name` (
    id INT PRIMARY KEY, -- inline comment
    note TEXT /* multi
    line 'quote' ; comment */ NOT NULL
);

SELECT 1/*no_space*/FROM dual;
SELECT 2 -- trailing comment
FROM dual;

INSERT INTO items (note) VALUES
('it\'s; still''quoted; value'),
('trailing backslash \\'),
('escaped quote after backslash \\\''),
("multi
line -- not a comment
# not a comment
/* not a comment */
DELIMITER //
; still string"),
("double;\"quoted""val");

DELIMITER ;; -- switch delimiter
CREATE TRIGGER trg_items AFTER INSERT ON items
BEGIN
    INSERT INTO audit (v) VALUES ('a;b');
END;;
DELIMITER ; -- reset delimiter

;;;
SELECT 3
SQL;

        $this->withTempSql($sql, function (string $path): void {
            $stmts = iterator_to_array(SqlDumpImporter::iterateStatements($path), false);

            $this->assertCount(8, $stmts);
            $this->assertSame('/*!40101 SET NAMES utf8mb4 */', $stmts[0]);
            $this->assertSame('/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE; */', $stmts[1]);
            $this->assertStringContainsString('CREATE TABLE `weird``;name`', $stmts[2]);
            $this->assertStringNotContainsString('inline comment', $stmts[2]);
            $this->assertStringNotContainsString("line 'quote'", $stmts[2]);
            $this->assertSame('SELECT 1 FROM dual', $stmts[3]);
            $this->assertSame("SELECT 2 \nFROM dual", $stmts[4]);
            $this->assertStringContainsString("('trailing backslash \\\\')", $stmts[5]);
            $this->assertStringContainsString('DELIMITER //', $stmts[5]);
            $this->assertStringContainsString('CREATE TRIGGER trg_items', $stmts[6]);
            $this->assertStringContainsString("VALUES ('a;b');", $stmts[6]);
            $this->assertSame('SELECT 3', $stmts[7]);
        });
    }

    public function test_handles_crlf_and_empty_or_comment_only_dumps(): void
    {
        $this->withTempSql("-- only comment\r\n# hash\r\n/* block */\r\n;;;\r\n", function (string $path): void {
            $this->assertSame([], iterator_to_array(SqlDumpImporter::iterateStatements($path), false));
        });

        $this->withTempSql("SELECT 1;\r\nSELECT 2;\r\n", function (string $path): void {
            $this->assertSame(['SELECT 1', 'SELECT 2'], iterator_to_array(SqlDumpImporter::iterateStatements($path), false));
        });
    }

    public function test_missing_file_throws_runtime_exception_even_with_warning_handler(): void
    {
        set_error_handler(static function (int $severity, string $message): bool {
            throw new \ErrorException($message, 0, $severity);
        });

        try {
            $this->expectException(\RuntimeException::class);
            iterator_to_array(SqlDumpImporter::iterateStatements('/nonexistent/path/dump.sql'));
        } finally {
            restore_error_handler();
        }
    }

    public function test_imports_via_pdo_against_sqlite_memory(): void
    {
        $sql = <<<'SQL'
CREATE TABLE products (id INTEGER PRIMARY KEY, name TEXT);
INSERT INTO products (id, name) VALUES (1, 'viagra; 100mg'), (2, 'cialis ''soft''');
UPDATE products /* keep space */SET name = 'updated' -- trailing
WHERE id = 1;
SQL;

        $pdo = new \PDO('sqlite::memory:');
        $pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);

        $this->withTempSql($sql, function (string $path) use ($pdo): void {
            SqlDumpImporter::importViaPdo($path, $pdo);
        });

        $rows = $pdo->query('SELECT id, name FROM products ORDER BY id')->fetchAll(\PDO::FETCH_KEY_PAIR);
        $this->assertSame([
            1 => 'updated',
            2 => "cialis 'soft'",
        ], $rows);
    }

    public function test_import_via_pdo_throws_on_error_under_both_exception_and_silent_modes(): void
    {
        foreach ([\PDO::ERRMODE_EXCEPTION, \PDO::ERRMODE_SILENT] as $mode) {
            $pdo = new \PDO('sqlite::memory:');
            $pdo->setAttribute(\PDO::ATTR_ERRMODE, $mode);

            $caught = null;
            $this->withTempSql("CREATE TABLE ok_t (id INT);\nINVALID SQL SYNTAX HERE;", function (string $path) use ($pdo, &$caught): void {
                try {
                    SqlDumpImporter::importViaPdo($path, $pdo);
                } catch (\RuntimeException $e) {
                    $caught = $e;
                }
            });

            $this->assertNotNull($caught, "Expected RuntimeException for PDO mode {$mode}");
            $this->assertStringContainsString('statement #2', $caught->getMessage());
        }
    }

    public function test_builds_defaults_file_for_tcp_socket_ssl_charset_and_sanitizes_newlines(): void
    {
        $options = defined('PDO::MYSQL_ATTR_SSL_CA') ? [\PDO::MYSQL_ATTR_SSL_CA => '/etc/ssl/ca.pem'] : [];
        $tcp     = SqlDumpImporter::buildDefaultsFileContent([
            'host'     => ['127.0.0.1', '10.0.0.2'],
            'port'     => '3307',
            'username' => 'shop_u',
            'password' => "p\"w\\d# \$'\n[evil]",
            'charset'  => 'utf8mb4',
            'options'  => $options,
        ]);

        $this->assertStringContainsString('host="127.0.0.1"', $tcp);
        $this->assertStringContainsString('port=3307', $tcp);
        $this->assertStringContainsString('default-character-set="utf8mb4"', $tcp);
        $this->assertStringContainsString('password="p\\"w\\\\d# $\'[evil]"', $tcp);
        $this->assertStringNotContainsString("\n[evil]", $tcp);
        if (defined('PDO::MYSQL_ATTR_SSL_CA')) {
            $this->assertStringContainsString('ssl-ca="/etc/ssl/ca.pem"', $tcp);
        }

        $sock = SqlDumpImporter::buildDefaultsFileContent([
            'host'        => '127.0.0.1',
            'port'        => '3306',
            'unix_socket' => '/run/mysqld/mysqld.sock',
            'username'    => 'shop_u',
            'password'    => '',
        ]);

        $this->assertStringContainsString('protocol=SOCKET', $sock);
        $this->assertStringContainsString('socket="/run/mysqld/mysqld.sock"', $sock);
        $this->assertStringContainsString('password=""', $sock);
        $this->assertStringNotContainsString('host=', $sock);
        $this->assertStringNotContainsString('port=', $sock);
    }

    public function test_import_via_cli_rejects_invalid_database_name(): void
    {
        $this->withTempSql('SELECT 1;', function (string $path): void {
            [$status, $out, $code] = SqlDumpImporter::importViaCli($path, ['database' => '--all-databases'], sys_get_temp_dir());
            $this->assertSame('failed', $status);
            $this->assertNotSame(0, $code);
            $this->assertNotEmpty($out);
        });
    }
}
