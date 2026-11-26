<?php
require_once __DIR__ . '/../config/database.php';

final class PromoflowAdminAccess
{
    public static function current(): ?array
    {
        if (session_status() !== PHP_SESSION_ACTIVE) session_start();
        if (($_SESSION['is_logged'] ?? false) !== true || !is_string($_SESSION['user_email'] ?? null)) return null;
        $pdo = (new Database())->getConnection();
        if (!$pdo instanceof PDO) throw new RuntimeException('Promoflow is temporarily unavailable.', 503);
        $q = $pdo->prepare('SELECT idUser, email, role FROM Users WHERE LOWER(TRIM(email)) = ? LIMIT 1');
        $q->execute([strtolower(trim($_SESSION['user_email']))]);
        $user = $q->fetch(PDO::FETCH_ASSOC);
        if (!$user || !in_array('admin', array_map('trim', explode(',', strtolower((string)$user['role']))), true)) return null;
        return $user;
    }

    public static function requireAdmin(): array
    {
        $user = self::current();
        if (!$user) throw new RuntimeException('Only a Promoflow administrator can manage supplier promotions and customer access.', empty($_SESSION['is_logged']) ? 401 : 403);
        return $user;
    }

    public static function token(): string
    {
        if (session_status() !== PHP_SESSION_ACTIVE) session_start();
        if (empty($_SESSION['promotion_access_csrf'])) $_SESSION['promotion_access_csrf'] = bin2hex(random_bytes(32));
        return $_SESSION['promotion_access_csrf'];
    }

    public static function csrf(array $data): void
    {
        $token = $data['_csrf'] ?? '';
        if (!is_string($token) || !hash_equals(self::token(), $token)) throw new RuntimeException('Refresh the page and try again.', 419);
    }
}
