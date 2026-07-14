<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260710183425 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE `facture` (id INT AUTO_INCREMENT NOT NULL, invoice_number VARCHAR(50) NOT NULL, issued_at DATETIME NOT NULL, status VARCHAR(50) DEFAULT \'pending\' NOT NULL, subtotal NUMERIC(10, 2) NOT NULL, tax NUMERIC(10, 2) DEFAULT 0 NOT NULL, shipping_cost NUMERIC(10, 2) DEFAULT 0 NOT NULL, total NUMERIC(10, 2) NOT NULL, created_at DATETIME NOT NULL, order_id INT NOT NULL, UNIQUE INDEX UNIQ_FE8664102DA68207 (invoice_number), UNIQUE INDEX UNIQ_FE8664108D9F6D38 (order_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE `facture` ADD CONSTRAINT FK_FE8664108D9F6D38 FOREIGN KEY (order_id) REFERENCES `order` (id)');
        $this->addSql('ALTER TABLE `order` CHANGE tax tax NUMERIC(10, 2) DEFAULT 0 NOT NULL, CHANGE shipping_cost shipping_cost NUMERIC(10, 2) DEFAULT 0 NOT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE `facture` DROP FOREIGN KEY FK_FE8664108D9F6D38');
        $this->addSql('DROP TABLE `facture`');
        $this->addSql('ALTER TABLE `order` CHANGE tax tax NUMERIC(10, 2) DEFAULT \'0.00\' NOT NULL, CHANGE shipping_cost shipping_cost NUMERIC(10, 2) DEFAULT \'0.00\' NOT NULL');
    }
}
