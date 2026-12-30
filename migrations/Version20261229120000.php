<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Lowercase account emails. Aborts when two rows differ only by case,
 * so login cannot start matching the wrong account. Original values are
 * kept in email_case_lowercase_backup so down() can restore them.
 */
final class Version20261229120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Lowercase user, carrier and manager emails, aborting if case-only duplicates remain.';
    }

    public function up(Schema $schema): void
    {
        $duplicates = [];
        foreach (['user', 'carrier', 'manager'] as $table) {
            $rows = $this->connection->fetchAllAssociative(
                sprintf(
                    'SELECT LOWER(email) AS email_key, STRING_AGG(email, \', \' ORDER BY email) AS variants
                     FROM "%s"
                     GROUP BY LOWER(email)
                     HAVING COUNT(*) > 1
                     ORDER BY email_key',
                    $table,
                ),
            );
            foreach ($rows as $row) {
                $duplicates[] = sprintf('%s %s (%s)', $table, $row['email_key'], $row['variants']);
            }
        }

        $this->abortIf(
            $duplicates !== [],
            'Cannot lowercase account emails while case-only duplicates remain: '
            . implode('; ', $duplicates)
            . '. No emails were changed. Resolve the duplicates, then run the migration again.',
        );

        $this->addSql(
            'CREATE TABLE email_case_lowercase_backup (
                table_name VARCHAR(32) NOT NULL,
                account_id UUID NOT NULL,
                email VARCHAR(255) NOT NULL,
                PRIMARY KEY (table_name, account_id)
            )',
        );

        foreach (['user', 'carrier', 'manager'] as $table) {
            $quoted = '"' . $table . '"';
            $this->addSql(sprintf(
                'INSERT INTO email_case_lowercase_backup (table_name, account_id, email)
                 SELECT \'%s\', id, email FROM %s WHERE email <> LOWER(email)',
                $table,
                $quoted,
            ));
            $this->addSql(sprintf(
                'UPDATE %s SET email = LOWER(email) WHERE email <> LOWER(email)',
                $quoted,
            ));
        }
    }

    public function down(Schema $schema): void
    {
        foreach (['user', 'carrier', 'manager'] as $table) {
            $quoted = '"' . $table . '"';
            $this->addSql(sprintf(
                'UPDATE %s AS target
                 SET email = backup.email
                 FROM email_case_lowercase_backup AS backup
                 WHERE backup.table_name = \'%s\'
                   AND backup.account_id = target.id',
                $quoted,
                $table,
            ));
        }

        $this->addSql('DROP TABLE email_case_lowercase_backup');
    }
}
