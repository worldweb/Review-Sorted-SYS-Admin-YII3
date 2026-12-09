<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Migration;

use Yiisoft\Db\Connection\ConnectionInterface;

/**
 * M261209000001AddSocialPostVerificationColumns.
 *
 * Adds verification_attempts and last_verified_at to social_post_destination
 * to support automatic Google Business Profile publishing status verification
 * independently of publishing retry_count.
 */
final class M261209000001AddSocialPostVerificationColumns
{
    public function __construct(
        private ConnectionInterface $db,
    ) {
    }

    public function up(): void
    {
        $schema = $this->db->getTableSchema('{{%social_post_destination}}', true);
        if ($schema === null) {
            return;
        }

        if ($schema->getColumn('verification_attempts') === null) {
            $this->db->createCommand(
                'ALTER TABLE {{%social_post_destination}} ADD COLUMN `verification_attempts` INT(11) NOT NULL DEFAULT 0 AFTER `retry_count`'
            )->execute();
        }

        if ($schema->getColumn('last_verified_at') === null) {
            $this->db->createCommand(
                'ALTER TABLE {{%social_post_destination}} ADD COLUMN `last_verified_at` DATETIME NULL DEFAULT NULL AFTER `verification_attempts`'
            )->execute();
        }
    }

    public function down(): void
    {
        $schema = $this->db->getTableSchema('{{%social_post_destination}}', true);
        if ($schema === null) {
            return;
        }

        if ($schema->getColumn('last_verified_at') !== null) {
            $this->db->createCommand(
                'ALTER TABLE {{%social_post_destination}} DROP COLUMN `last_verified_at`'
            )->execute();
        }

        if ($schema->getColumn('verification_attempts') !== null) {
            $this->db->createCommand(
                'ALTER TABLE {{%social_post_destination}} DROP COLUMN `verification_attempts`'
            )->execute();
        }
    }
}
