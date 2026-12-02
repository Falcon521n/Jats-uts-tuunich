<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

/** Ejecuta las consultas de persistencia del carrito y sus productos. */
final class CartModel
{
    /** Conserva la conexión PDO usada por las operaciones del carrito. */
    public function __construct(private PDO $pdo)
    {
    }

    /** Busca un carrito activo del cliente o crea uno cuando no existe. */
    public function findOrCreateActive(int $customerId): int
    {
        $ownsTransaction = !$this->pdo->inTransaction();
        if ($ownsTransaction) {
            $this->pdo->beginTransaction();
        }
        try {
            $customerLock = $this->pdo->prepare('SELECT id FROM customers WHERE id = :id FOR UPDATE');
            $customerLock->execute(['id' => $customerId]);
            if (!$customerLock->fetch()) {
                throw new \DomainException('No se encontró la cuenta de cliente.');
            }
            $statement = $this->pdo->prepare(
                'SELECT id FROM carts WHERE customer_id = :customer_id AND state = \'active\'
                 ORDER BY id DESC LIMIT 1'
            );
            $statement->execute(['customer_id' => $customerId]);
            $cartId = $statement->fetchColumn();
            if ($cartId === false) {
                $this->pdo->prepare('INSERT INTO carts (customer_id) VALUES (:customer_id)')
                    ->execute(['customer_id' => $customerId]);
                $cartId = $this->pdo->lastInsertId();
            }
            if ($ownsTransaction) {
                $this->pdo->commit();
            }

            return (int) $cartId;
        } catch (\Throwable $exception) {
            if ($ownsTransaction && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    /** Comprueba que el carrito pertenezca al cliente indicado. */
    public function isOwnedByCustomer(int $cartId, int $customerId): bool
    {
        $statement = $this->pdo->prepare(
            'SELECT id FROM carts WHERE id = :id AND customer_id = :customer_id AND state = \'active\''
        );
        $statement->execute(['id' => $cartId, 'customer_id' => $customerId]);

        return $statement->fetchColumn() !== false;
    }

    /** Bloquea el carrito activo del cliente durante una transacción. */
    public function lockOwnedActive(int $cartId, int $customerId): bool
    {
        $statement = $this->pdo->prepare(
            'SELECT id FROM carts
             WHERE id = :id AND customer_id = :customer_id AND state = \'active\' FOR UPDATE'
        );
        $statement->execute(['id' => $cartId, 'customer_id' => $customerId]);

        return $statement->fetchColumn() !== false;
    }

    /** Devuelve las cantidades agrupadas por identificador de producto. */
    public function items(int $cartId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT ci.product_id, ci.quantity FROM cart_items ci WHERE ci.cart_id = :cart_id'
        );
        $statement->execute(['cart_id' => $cartId]);

        return $statement->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    /** Inserta un producto en el carrito o incrementa su cantidad existente. */
    public function add(int $cartId, int $productId, int $quantity): void
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO cart_items (cart_id, product_id, quantity) VALUES (:cart_id, :product_id, :quantity)
             ON DUPLICATE KEY UPDATE quantity = quantity + VALUES(quantity)'
        );
        $statement->execute(['cart_id' => $cartId, 'product_id' => $productId, 'quantity' => $quantity]);
    }

    /** Establece la cantidad de un producto que ya pertenece al carrito. */
    public function updateQuantity(int $cartId, int $productId, int $quantity): void
    {
        $statement = $this->pdo->prepare(
            'UPDATE cart_items SET quantity = :quantity WHERE cart_id = :cart_id AND product_id = :product_id'
        );
        $statement->execute(['quantity' => $quantity, 'cart_id' => $cartId, 'product_id' => $productId]);
    }

    /** Elimina del carrito la línea correspondiente al producto. */
    public function remove(int $cartId, int $productId): void
    {
        $statement = $this->pdo->prepare(
            'DELETE FROM cart_items WHERE cart_id = :cart_id AND product_id = :product_id'
        );
        $statement->execute(['cart_id' => $cartId, 'product_id' => $productId]);
    }

    /** Marca el carrito como finalizado después de confirmar una compra. */
    public function finalize(int $cartId): void
    {
        $statement = $this->pdo->prepare('UPDATE carts SET state = \'finalized\' WHERE id = :id');
        $statement->execute(['id' => $cartId]);
    }

    /** Elimina todas las líneas de producto del carrito indicado. */
    public function clear(int $cartId): void
    {
        $statement = $this->pdo->prepare('DELETE FROM cart_items WHERE cart_id = :cart_id');
        $statement->execute(['cart_id' => $cartId]);
    }
}
