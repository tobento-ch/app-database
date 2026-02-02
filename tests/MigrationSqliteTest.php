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

use PHPUnit\Framework\TestCase;
use Tobento\App\AppFactory;
use Tobento\App\AppInterface;
use Tobento\App\Database\Boot\Database;
use Tobento\App\Database\Test\Migration\DbMigrationSqlite;
use Tobento\Service\Database\DatabasesInterface;
use Tobento\Service\Database\Databases;
use Tobento\Service\Database\PdoDatabase;
use Tobento\Service\Storage\JsonFileStorage;
use Tobento\Service\Storage\PdoMySqlStorage;
use Tobento\Service\Storage\Tables\Tables;
use Tobento\Service\Database\Storage\StorageDatabase;
use Tobento\Service\Filesystem\Dir;
use Tobento\Service\Migration\MigrationInstallException;
use PDO;

class MigrationSqliteTest extends TestCase
{
    protected function createApp(bool $deleteDir = true): AppInterface
    {
        if ($deleteDir) {
            new Dir()->delete(__DIR__.'/../app/');
        }
        
        new Dir()->create(__DIR__.'/../app/');
        new Dir()->create(__DIR__.'/../app/config/');
        
        $app = new AppFactory()->createApp();
        
        $app->dirs()
            ->dir(realpath(__DIR__.'/../app/'), 'app')
            ->dir($app->dir('app').'config', 'config', group: 'config');
        
        return $app;
    }
    
    public static function tearDownAfterClass(): void
    {
        new Dir()->delete(__DIR__.'/../app/');
    }

    public function testMigration()
    {
        $app = $this->createApp();
        $app->boot(Database::class);
        $app->booting();
        
        // Install migration:
        try {
            $app->install(DbMigrationSqlite::class);   
        } catch (MigrationInstallException $e) {
            // ignore for testing;
        }

        // Default pdo:
        $database = $app->get(DatabasesInterface::class)->default('pdo');

        $userNames = $database->execute(
            statement: 'SELECT name FROM users',
        )->fetchAll(PDO::FETCH_COLUMN);
        
        $this->assertSame(['John', 'Mia'], $userNames);
    }
}