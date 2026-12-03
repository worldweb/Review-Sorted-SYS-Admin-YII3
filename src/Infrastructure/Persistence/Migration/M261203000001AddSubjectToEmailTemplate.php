<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Migration;

use Yiisoft\Db\Connection\ConnectionInterface;

/**
 * M261203000001AddSubjectToEmailTemplate.
 *
 * Adds a nullable `subject` column to `email_template` so templates can store
 * a default email subject line for campaign auto-population.
 */
final class M261203000001AddSubjectToEmailTemplate
{
    public function __construct(
        private ConnectionInterface $db,
    ) {
    }

    public function up(): void
    {
        $schema = $this->db->getSchema();
        $table = $schema->getTableSchema('{{%email_template}}');

        if ($table !== null && $table->getColumn('subject') === null) {
            $this->db->createCommand(
                'ALTER TABLE {{%email_template}} ADD COLUMN `subject` VARCHAR(255) NULL DEFAULT NULL AFTER `name`'
            )->execute();
        }
    }

    public function down(): void
    {
        $schema = $this->db->getSchema();
        $table = $schema->getTableSchema('{{%email_template}}');

        if ($table !== null && $table->getColumn('subject') !== null) {
            $this->db->createCommand(
                'ALTER TABLE {{%email_template}} DROP COLUMN `subject`'
            )->execute();
        }
    }
}
