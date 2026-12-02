<?php

declare(strict_types=1);

/** Funciones reutilizables para seguridad, sesiones, validación y formato. */

/** Escapa un valor para insertarlo de forma segura en contenido HTML. */
function e(mixed $value): string
{
    return htmlspecialchars(is_scalar($value) ? (string) $value : '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Redirige al usuario a la ruta indicada y termina la solicitud actual. */
function redirect(string $path): void
{
    header('Location: ' . $path);
    exit;
}

/** Obtiene la ruta física del directorio público de la aplicación. */
function public_directory(): string
{
    $documentRoot = $_SERVER['DOCUMENT_ROOT'] ?? '';
    if (is_string($documentRoot) && $documentRoot !== '') {
        return rtrim($documentRoot, DIRECTORY_SEPARATOR) ?: DIRECTORY_SEPARATOR;
    }

    return dirname(__DIR__, 2);
}

/** Devuelve los datos del usuario autenticado almacenados en la sesión. */
function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

/** Exige una sesión activa y uno de los roles permitidos; devuelve el usuario autorizado. */
function require_role(PDO $pdo, string ...$roles): array
{
    $user = current_user();
    if ($user === null) {
        flash('error', 'Inicia sesión para continuar.');
        redirect('acceso');
    }

    $account = (new App\Models\UserModel($pdo))->findStatus((int) $user['id']);
    if (!$account || !$account['is_active']) {
        $_SESSION = [];
        session_regenerate_id(true);
        flash('error', 'Tu sesión terminó. Inicia sesión de nuevo.');
        redirect('acceso');
    }

    if ($account['role'] !== $user['role']) {
        session_regenerate_id(true);
        $_SESSION['user']['role'] = $account['role'];
        $_SESSION['user']['name'] = $account['name'];
        $user = $_SESSION['user'];
    }

    if (!in_array($user['role'], $roles, true)) {
        http_response_code(403);
        exit('No tienes permiso para acceder a esta página.');
    }

    return $user;
}

/** Obtiene o genera un token CSRF aleatorio para la sesión actual. */
function csrf_token(): string
{
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

/** Genera el campo oculto HTML que transporta el token CSRF. */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/** Verifica el token CSRF de la solicitud y rechaza formularios no válidos. */
function verify_csrf(): void
{
    $submitted = $_POST['csrf_token'] ?? '';
    if (!is_string($submitted) || !hash_equals(csrf_token(), $submitted)) {
        http_response_code(419);
        exit('El formulario expiró. Recarga la página e inténtalo de nuevo.');
    }
}

/** Guarda un mensaje temporal para mostrarlo después de una redirección. */
function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

/** Devuelve y elimina el mensaje temporal de la sesión. */
function consume_flash(): ?array
{
    $message = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);

    return $message;
}

/** Obtiene una cadena del formulario y limita su longitud. */
function post_string(string $key, int $maxLength = 500): string
{
    $value = $_POST[$key] ?? '';
    if (!is_string($value)) {
        return '';
    }

    return trim(substr($value, 0, $maxLength));
}

/** Valida que el valor sea un entero positivo dentro del máximo permitido. */
function positive_int(mixed $value, int $maximum = 100000): ?int
{
    $validated = filter_var($value, FILTER_VALIDATE_INT);
    if ($validated === false || $validated < 1 || $validated > $maximum) {
        return null;
    }

    return $validated;
}

/** Valida y normaliza una cantidad monetaria con hasta dos decimales. */
function valid_money(string $value): ?string
{
    if (!preg_match('/^\d{1,8}(?:\.\d{1,2})?$/', $value)) {
        return null;
    }

    return number_format((float) $value, 2, '.', '');
}

/** Convierte una cantidad monetaria decimal a centavos enteros. */
function money_to_cents(string $value): int
{
    $parts = explode('.', $value, 2);

    return ((int) $parts[0] * 100) + (int) str_pad($parts[1] ?? '', 2, '0');
}

/** Valida la ruta de una imagen de producto y devuelve su URL pública segura. */
function product_image_url(?string $value): ?string
{
    if ($value === null || !preg_match('~^(?:uploads|cargas)/([a-f0-9]{32}\.(?:jpg|png|webp))$~D', $value, $matches)) {
        return null;
    }

    return 'uploads/' . $matches[1];
}

/** Devuelve la etiqueta en español correspondiente al método de pago. */
function payment_label(string $method): string
{
    return [
        'debit' => 'Tarjeta',
        'credit' => 'Crédito',
        'deposit' => 'Depósito',
    ][$method] ?? $method;
}
