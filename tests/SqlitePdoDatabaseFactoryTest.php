<?php

/**
 * TOBENTO
 *
 * @copyright   Tobias Strub, TOBENTO
 * @license     MIT License, see LICENSE file distributed with this source code.
 * @author      Tobias Strub
 * @link        https://www.tobento.ch
 */

declare(strict_types=1);

namespace Tobento\App\Database\Test;

use PDO;
use PHPUnit\Framework\TestCase;
use Tobento\App\Database\SqlitePdoDatabaseFactory;
use Tobento\Service\Database\DatabaseFactoryInterface;
use Tobento\Service\Database\PdoFactoryInterface;
use Tobento\Service\Database\PdoDatabaseInterface;
use Tobento\Service\Database\DatabaseInterface;
use Tobento\Service\Database\DatabaseException;

class SqlitePdoDatabaseFactoryTest extends TestCase
{
    public function testImplementsDatabaseFactoryInterface()
    {
        $this->assertInstanceOf(
            DatabaseFactoryInterface::class,
            new SqlitePdoDatabaseFactory()
        );
    }

    public function testImplementsPdoFactoryInterface()
    {
        $this->assertInstanceOf(
            PdoFactoryInterface::class,
            new SqlitePdoDatabaseFactory()
        );
    }

    public function testCreateDatabaseReturnsPdoDatabase()
    {
        $factory = new SqlitePdoDatabaseFactory();

        $database = $factory->createDatabase(
            name: 'sqlite',
            config: [
                'dsn' => 'sqlite::memory:',
            ],
        );

        $this->assertInstanceOf(DatabaseInterface::class, $database);
        $this->assertInstanceOf(PdoDatabaseInterface::class, $database);
    }

    public function testCreateDatabaseThrowsExceptionOnInvalidDsn()
    {
        $this->expectException(DatabaseException::class);

        (new SqlitePdoDatabaseFactory())->createDatabase(
            name: 'sqlite',
            config: [
                'dsn' => 'sqlite::memory:invalid',
            ],
        );
    }

    public function testCreatePdoReturnsPdoInstance()
    {
        $pdo = (new SqlitePdoDatabaseFactory())->createPdo(
            name: 'sqlite',
            config: [
                'dsn' => 'sqlite::memory:',
            ],
        );

        $this->assertInstanceOf(PDO::class, $pdo);
    }

    public function testCreatePdoThrowsExceptionOnInvalidDsn()
    {
        $this->expectException(DatabaseException::class);

        (new SqlitePdoDatabaseFactory())->createPdo(
            name: 'sqlite',
            config: [
                'dsn' => 'sqlite::memory:invalid',
            ],
        );
    }

    public function testPragmasAreApplied()
    {
        $pdo = (new SqlitePdoDatabaseFactory())->createPdo(
            name: 'sqlite',
            config: [
                'dsn' => 'sqlite::memory:',
                'pragma' => true,
                'pragma_busy_timeout' => 1234,
            ],
        );

        $busyTimeout = (int) $pdo->query('PRAGMA busy_timeout')->fetchColumn();
        $journalMode = $pdo->query('PRAGMA journal_mode')->fetchColumn();
        $synchronous = $pdo->query('PRAGMA synchronous')->fetchColumn();

        $this->assertSame(1234, $busyTimeout);
        $this->assertContains(strtolower($journalMode), ['memory', 'wal']);

        $this->assertSame('1', (string) $synchronous); // NORMAL = 1
    }

    public function testPragmasAreSkippedWhenDisabled()
    {
        $pdo = (new SqlitePdoDatabaseFactory())->createPdo(
            name: 'sqlite',
            config: [
                'dsn' => 'sqlite::memory:',
                'pragma' => false,
            ],
        );

        // Default SQLite values:
        $busyTimeout = (int) $pdo->query('PRAGMA busy_timeout')->fetchColumn();
        $journalMode = strtolower($pdo->query('PRAGMA journal_mode')->fetchColumn());

        $this->assertSame(60000, $busyTimeout);
        $this->assertNotSame('wal', $journalMode);
    }
}