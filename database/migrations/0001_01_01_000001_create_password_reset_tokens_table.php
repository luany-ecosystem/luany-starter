<?php

use Luany\Database\Migration\Migration;
use Luany\Framework\Auth\DatabaseTokenRepository;

/** Password reset tokens. Only the SHA-256 of each one is stored. */
return new class extends Migration
{
    public function up(\PDO $pdo): void
    {
        $pdo->exec(DatabaseTokenRepository::createTableSql());
    }

    public function down(\PDO $pdo): void
    {
        $this->schema($pdo)->dropIfExists('password_reset_tokens');
    }
};
