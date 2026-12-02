<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

/** Consulta y actualiza las cuentas de usuario y sus estados. */
final class UserModel
{
    /** Conserva la conexión PDO usada por las consultas de usuarios. */
    public function __construct(private PDO $pdo)
    {
    }

    /** Busca una cuenta activa por correo o nombre de usuario para iniciar sesión. */
    public function findActiveByLogin(string $identifier): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT id, name, email, username, password_hash, `role`
             FROM users
             WHERE (email = :email OR username = :username) AND is_active = 1'
        );
        $statement->execute(['email' => $identifier, 'username' => $identifier]);

        return $statement->fetch() ?: null;
    }

    /** Devuelve el estado y rol de una cuenta por su identificador. */
    public function findStatus(int $id): ?array
    {
        $statement = $this->pdo->prepare('SELECT name, `role`, is_active FROM users WHERE id = :id');
        $statement->execute(['id' => $id]);

        return $statement->fetch() ?: null;
    }

    /** Actualiza el hash de contraseña de la cuenta indicada. */
    public function updatePasswordHash(int $id, string $hash): void
    {
        $statement = $this->pdo->prepare('UPDATE users SET password_hash = :hash WHERE id = :id');
        $statement->execute(['hash' => $hash, 'id' => $id]);
    }

    /** Crea una cuenta con los datos validados por la capa de servicio. */
    public function create(array $user): int
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO users (name, last_name, email, password_hash, `role`, is_active)
             VALUES (:name, :last_name, :email, :password_hash, :role, :is_active)'
        );
        $statement->execute([
            'name' => $user['name'],
            'last_name' => $user['last_name'],
            'email' => $user['email'],
            'password_hash' => $user['password_hash'],
            'role' => $user['role'],
            'is_active' => $user['is_active'] ?? 1,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    /** Actualiza los datos administrativos de una cuenta existente. */
    public function update(int $id, array $user): void
    {
        $sql = 'UPDATE users SET name = :name, last_name = :last_name, email = :email,
                `role` = :role, is_active = :is_active';
        $parameters = [
            'name' => $user['name'],
            'last_name' => $user['last_name'],
            'email' => $user['email'],
            'role' => $user['role'],
            'is_active' => $user['is_active'],
            'id' => $id,
        ];
        if (array_key_exists('password_hash', $user)) {
            $sql .= ', password_hash = :password_hash';
            $parameters['password_hash'] = $user['password_hash'];
        }
        $sql .= ' WHERE id = :id';
        $this->pdo->prepare($sql)->execute($parameters);
    }

    /** Busca los datos de una cuenta para mostrarla en el formulario de administración. */
    public function findForAdministration(int $id): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT u.id, u.name, u.last_name, u.email, u.`role` AS `role`, u.is_active,
                    u.created_at, c.phone, c.address
             FROM users u
             LEFT JOIN customers c ON c.user_id = u.id
             WHERE u.id = :id AND u.`role` = \'customer\''
        );
        $statement->execute(['id' => $id]);

        return $statement->fetch() ?: null;
    }

    /** Devuelve el listado administrativo de cuentas con un límite de resultados. */
    public function listForAdministration(int $limit = 300): array
    {
        $statement = $this->pdo->query(
            'SELECT u.id, u.name, u.last_name, u.email, u.`role` AS `role`, u.is_active,
                    u.created_at, c.phone
             FROM users u
             LEFT JOIN customers c ON c.user_id = u.id
             WHERE u.`role` = \'customer\'
             ORDER BY u.created_at DESC LIMIT ' . max(1, min($limit, 1000))
        );

        return $statement->fetchAll();
    }

    /** Busca el rol del usuario y su saldo de crédito asociado. */
    public function findCustomerRoleAndBalance(int $id): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT u.`role` AS `role`, COALESCE(cc.balance, 0) AS balance
             FROM users u
             LEFT JOIN customers c ON c.user_id = u.id
             LEFT JOIN customer_credit cc ON cc.customer_id = c.id
             WHERE u.id = :id'
        );
        $statement->execute(['id' => $id]);

        return $statement->fetch() ?: null;
    }
}
