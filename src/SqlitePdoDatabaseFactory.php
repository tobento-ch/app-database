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

namespace Tobento\App\Database;

use PDO;
use Tobento\Service\Database\PdoDatabaseFactory;

class SqlitePdoDatabaseFactory extends PdoDatabaseFactory
{
    public function createPdo(string $name, array $config = []): PDO
    {
        $pdo = parent::createPdo($name, $config);

        $isSqlite = str_starts_with($config['dsn'] ?? '', 'sqlite:');
        $wantsPragmas = $config['pragma'] ?? true;

        if ($isSqlite && $wantsPragmas) {
            $timeout = $config['pragma_busy_timeout'] ?? 5000;

            $pdo->exec('PRAGMA busy_timeout = '.(int) $timeout.';');
            $pdo->exec('PRAGMA journal_mode = WAL;');
            $pdo->exec('PRAGMA synchronous = NORMAL;');
        }

        return $pdo;
    }
}