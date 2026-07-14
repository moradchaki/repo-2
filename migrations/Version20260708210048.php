<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260708210048 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE `order` CHANGE tax tax NUMERIC(10, 2) DEFAULT 0 NOT NULL, CHANGE shipping_cost shipping_cost NUMERIC(10, 2) DEFAULT 0 NOT NULL');
        $this->addSql('ALTER TABLE product CHANGE image_url image_url VARCHAR(1000) DEFAULT NULL');
        $this->addSql('ALTER TABLE product_image CHANGE url url VARCHAR(1000) NOT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE `order` CHANGE tax tax NUMERIC(10, 2) DEFAULT \'0.00\' NOT NULL, CHANGE shipping_cost shipping_cost NUMERIC(10, 2) DEFAULT \'0.00\' NOT NULL');
        $this->addSql('ALTER TABLE product CHANGE image_url image_url VARCHAR(500) DEFAULT NULL');
        $this->addSql('ALTER TABLE product_image CHANGE url url VARCHAR(500) NOT NULL');
    }
}
