<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

/** Consulta los métodos de pago disponibles. */
final class PaymentMethodModel
{
    /** Conserva la conexión PDO usada para consultar métodos de pago. */
    public function __construct(private PDO $pdo)
    {
    }

    /** Devuelve el identificador del método activo que coincide con el nombre. */
    public function idFor(string $name): ?int
    {
        $statement = $this->pdo->prepare(
            'SELECT id FROM payment_methods WHERE name = :name AND is_active = 1'
        );
        $statement->execute(['name' => $name]);
        $id = $statement->fetchColumn();

        return $id === false ? null : (int) $id;
    }
}
