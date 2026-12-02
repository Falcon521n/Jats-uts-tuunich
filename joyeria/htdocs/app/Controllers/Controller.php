<?php

declare(strict_types=1);

namespace App\Controllers;

use PDO;

/** Proporciona dependencias y utilidades comunes a los controladores web. */
abstract class Controller
{
    /** Conserva la conexión PDO compartida por el controlador. */
    public function __construct(protected PDO $pdo)
    {
    }

    /** Carga una vista con los datos proporcionados y la plantilla común. */
    protected function render(string $view, array $data = []): void
    {
        extract($data, EXTR_SKIP);
        $pageTitle = $pageTitle ?? 'Tuunich | Joyería con historia';
        require __DIR__ . '/../Views/layouts/header.php';
        require __DIR__ . '/../Views/' . $view . '.php';
        require __DIR__ . '/../Views/layouts/footer.php';
    }
}
