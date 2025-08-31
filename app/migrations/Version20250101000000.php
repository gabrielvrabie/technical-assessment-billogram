<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20250101000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create FinanceTransaction table for data processing microservice';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE finance_transaction (
            uuid BINARY(16) NOT NULL COMMENT \'(DC2Type:uuid)\',
            record_id VARCHAR(255) NOT NULL,
            time DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\',
            source_id VARCHAR(255) NOT NULL,
            destination_id VARCHAR(255) NOT NULL,
            type VARCHAR(20) NOT NULL,
            value DECIMAL(20,8) NOT NULL,
            unit VARCHAR(50) NOT NULL,
            reference VARCHAR(255) NOT NULL,
            PRIMARY KEY(uuid)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        // Add unique constraint on compound key for idempotency
        $this->addSql('CREATE UNIQUE INDEX uniq_record_source_compound ON finance_transaction (record_id, source_id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX uniq_record_source_compound ON finance_transaction');
        $this->addSql('DROP TABLE finance_transaction');
    }
}
