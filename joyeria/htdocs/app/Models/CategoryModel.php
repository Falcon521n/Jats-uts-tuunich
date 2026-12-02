<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

/** Consulta las categorías disponibles para el catálogo y administración. */
final class CategoryModel
{
    /** Conserva la conexión PDO para consultar las categorías. */
    public function __construct(private PDO $pdo)
    {
    }

    /** Devuelve todas las categorías ordenadas por nombre. */
    public function all(): array
    {
        return $this->pdo->query('SELECT id, name, description FROM categories ORDER BY name')->fetchAll();
    }

    /** Busca el identificador de una categoría a partir de su nombre. */
    public function findIdByName(string $name): ?int
    {
        $statement = $this->pdo->prepare('SELECT id FROM categories WHERE name = :name');
        $statement->execute(['name' => $name]);
        $id = $statement->fetchColumn();

        return $id === false ? null : (int) $id;
    }
}
