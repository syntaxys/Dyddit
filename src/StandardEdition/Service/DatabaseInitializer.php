<?php

namespace Syntaxys\Dyddit\StandardEdition\Service;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;

class DatabaseInitializer
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    public function ensureSchemaExists(): void
    {
        $connection = $this->entityManager->getConnection();
        $connection->executeStatement('PRAGMA journal_mode = WAL');
        $connection->executeStatement('PRAGMA synchronous = NORMAL');
        $connection->executeStatement('PRAGMA busy_timeout = 5000');
        $connection->executeStatement('PRAGMA foreign_keys = ON');
        $schemaManager = $connection->createSchemaManager();

        if (!$schemaManager->tablesExist(['dyddit_user'])) {
            $metadata = $this->entityManager->getMetadataFactory()->getAllMetadata();
            if (empty($metadata)) {
                return;
            }

            $schemaTool = new SchemaTool($this->entityManager);
            $schemaTool->updateSchema($metadata, true);

            return;
        }

        if ($schemaManager->tablesExist(['dyddit_webauthn_credential'])) {
            $columns = $schemaManager->listTableColumns('dyddit_webauthn_credential');

            if (!isset($columns['label'])) {
                $connection->executeStatement(
                    'ALTER TABLE dyddit_webauthn_credential ADD COLUMN label VARCHAR(100) DEFAULT NULL'
                );
            }

            if (!isset($columns['created_at'])) {
                $connection->executeStatement(
                    'ALTER TABLE dyddit_webauthn_credential ADD COLUMN created_at DATETIME DEFAULT NULL'
                );
                $connection->executeStatement(
                    'UPDATE dyddit_webauthn_credential SET created_at = :now WHERE created_at IS NULL',
                    ['now' => (new \DateTimeImmutable())->format('Y-m-d H:i:s')]
                );
            }
            if (!isset($columns['last_used_at'])) {
                $connection->executeStatement(
                    'ALTER TABLE dyddit_webauthn_credential ADD COLUMN last_used_at DATETIME DEFAULT NULL'
                );
            }
		}

        if ($schemaManager->tablesExist(['dyddit_user'])) {
            $userColumns = $schemaManager->listTableColumns('dyddit_user');

            if (!isset($userColumns['role_id'])) {
                $connection->executeStatement(
                    'ALTER TABLE dyddit_user ADD COLUMN role_id SMALLINT NOT NULL DEFAULT 2'
                );
                $connection->executeStatement(
                    "UPDATE dyddit_user SET role_id = 0 WHERE roles LIKE '%ROLE_SUPER_ADMIN%'"
                );
                $connection->executeStatement(
                    "UPDATE dyddit_user SET role_id = 1 WHERE role_id != 0 AND roles LIKE '%ROLE_ADMIN%'"
                );
            }

            if (!isset($userColumns['is_active'])) {
                $connection->executeStatement(
                    'ALTER TABLE dyddit_user ADD COLUMN is_active BOOLEAN NOT NULL DEFAULT 1'
                );
            }

            if (!isset($userColumns['invitation_token'])) {
                $connection->executeStatement(
                    'ALTER TABLE dyddit_user ADD COLUMN invitation_token VARCHAR(64) DEFAULT NULL'
                );
                $connection->executeStatement(
                    'CREATE UNIQUE INDEX IF NOT EXISTS UNIQ_SHIFTLOG_USER_INVITATION_TOKEN ON dyddit_user (invitation_token)'
                );
            }

            if (!isset($userColumns['invitation_expires_at'])) {
                $connection->executeStatement(
                    'ALTER TABLE dyddit_user ADD COLUMN invitation_expires_at DATETIME DEFAULT NULL'
                );
            }
        }

        $missingTables = [];
        foreach (['dyddit_customer', 'dyddit_customer_share', 'dyddit_project', 'dyddit_task', 'dyddit_task_assignment', 'dyddit_time_entry', 'dyddit_activity_log'] as $tableName) {
            if (!$schemaManager->tablesExist([$tableName])) {
                $missingTables[] = $tableName;
            }
        }

        if (!empty($missingTables)) {
            $metadata = $this->entityManager->getMetadataFactory()->getAllMetadata();
            if (!empty($metadata)) {
                $schemaTool = new SchemaTool($this->entityManager);
                $schemaTool->updateSchema($metadata, true);
            }
        }

        if ($schemaManager->tablesExist(array('dyddit_time_entry'))) {
            $entryColumns = $schemaManager->listTableColumns('dyddit_time_entry');
            if (!isset($entryColumns['start_time'])) {
                $connection->executeStatement('ALTER TABLE dyddit_time_entry ADD COLUMN start_time VARCHAR(5) DEFAULT NULL');
            }
        }
    }
}
