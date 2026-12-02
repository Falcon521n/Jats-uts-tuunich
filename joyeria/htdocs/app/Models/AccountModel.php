<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

/** Persiste las operaciones de creación y consulta de cuentas de usuario. */
final class AccountModel
{
    /** Conserva la conexión PDO usada por las consultas de cuenta. */
    public function __construct(private PDO $pdo)
    {
    }

    /** Inserta una cuenta con rol de cliente y devuelve su identificador. */
    public function createCustomerUser(array $user): int
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO users (name, last_name, email, password_hash, `role`)
             VALUES (:name, :last_name, :email, :password_hash, \'customer\')'
        );
        $statement->execute([
            'name' => $user['name'],
            'last_name' => $user['last_name'],
            'email' => $user['email'],
            'password_hash' => $user['password_hash'],
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    /** Indica si ya existe al menos una cuenta administrativa. */
    public function adminExists(): bool
    {
        return (bool) $this->pdo->query(
            'SELECT 1 FROM users WHERE username = \'admin\' OR email = \'admin@local.test\' LIMIT 1'
        )->fetchColumn();
    }

    /** Inserta la cuenta administrativa inicial y devuelve su identificador. */
    public function createAdminUser(string $username, string $name, string $email, string $passwordHash): int
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO users (username, name, email, password_hash, `role`, is_active)
             VALUES (:username, :name, :email, :password_hash, \'admin\', 1)'
        );
        $statement->execute([
            'username' => $username,
            'name' => $name,
            'email' => $email,
            'password_hash' => $passwordHash,
        ]);

        return (int) $this->pdo->lastInsertId();
    }
}
