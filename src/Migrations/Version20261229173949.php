<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261229173949 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE users ADD is_birthday_public BOOLEAN DEFAULT false NOT NULL');
        $this->addSql('ALTER TABLE users ADD own_occasions_preference VARCHAR(20) DEFAULT \'all\' NOT NULL');
        $this->addSql('ALTER TABLE users ADD locale VARCHAR(2) DEFAULT NULL');
        $this->addSql('ALTER TABLE users ADD theme VARCHAR(10) DEFAULT \'system\' NOT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE users DROP is_birthday_public');
        $this->addSql('ALTER TABLE users DROP own_occasions_preference');
        $this->addSql('ALTER TABLE users DROP locale');
        $this->addSql('ALTER TABLE users DROP theme');
    }
}
