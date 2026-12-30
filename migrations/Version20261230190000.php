<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Restore Latvian diacritics in published terms headings.
 * Does not publish EN/LT/ET translations.
 */
final class Version20261230190000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Fix VISPĀRĪGIE and SVARĪGS PAZIŅOJUMS spelling in published terms HTML.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("UPDATE terms_of_use_revision SET body_html = REPLACE(REPLACE(body_html, 'VISPARIGIE', 'VISPĀRĪGIE'), 'SVARIGS PAZINOJUMS', 'SVARĪGS PAZIŅOJUMS') WHERE body_html LIKE '%VISPARIGIE%' OR body_html LIKE '%SVARIGS PAZINOJUMS%'");
    }

    public function down(Schema $schema): void
    {
        $this->addSql("UPDATE terms_of_use_revision SET body_html = REPLACE(REPLACE(body_html, 'VISPĀRĪGIE', 'VISPARIGIE'), 'SVARĪGS PAZIŅOJUMS', 'SVARIGS PAZINOJUMS') WHERE body_html LIKE '%VISPĀRĪGIE%' OR body_html LIKE '%SVARĪGS PAZIŅOJUMS%'");
    }
}
