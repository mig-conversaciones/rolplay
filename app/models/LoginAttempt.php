<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/** Intentos fallidos de inicio de sesión de los últimos minutos. */
final class LoginAttempt extends Model
{
    public const int WINDOW_MINUTES = 15;
    /** La misma cuenta desde la misma red. */
    private const int MAX_ACCOUNT_IP = 5;
    /** La misma cuenta desde cualquier red. */
    private const int MAX_ACCOUNT = 20;
    /** Holgado: un salón de clase completo comparte una sola IP. */
    private const int MAX_IP = 60;

    public function isBlocked(string $email, string $ip): bool
    {
        $row = $this->fetchOne(
            'SELECT COALESCE(SUM(account_key = :account1 AND ip = :ip1), 0) AS account_ip,
                    COALESCE(SUM(account_key = :account2), 0) AS account,
                    COALESCE(SUM(ip = :ip2), 0) AS ip_total
             FROM login_attempts
             WHERE attempted_at > NOW() - INTERVAL ' . self::WINDOW_MINUTES . ' MINUTE
               AND (account_key = :account3 OR ip = :ip3)',
            [
                'account1' => self::key($email), 'account2' => self::key($email), 'account3' => self::key($email),
                'ip1' => $ip, 'ip2' => $ip, 'ip3' => $ip,
            ],
        ) ?? [];

        return (int) $row['account_ip'] >= self::MAX_ACCOUNT_IP
            || (int) $row['account'] >= self::MAX_ACCOUNT
            || (int) $row['ip_total'] >= self::MAX_IP;
    }

    public function record(string $email, string $ip): void
    {
        $this->query('INSERT INTO login_attempts (account_key, ip) VALUES (:account, :ip)', ['account' => self::key($email), 'ip' => $ip]);
        if (random_int(1, 50) === 1) {
            $this->query('DELETE FROM login_attempts WHERE attempted_at < NOW() - INTERVAL 1 DAY');
        }
    }

    public function clear(string $email, string $ip): void
    {
        $this->query('DELETE FROM login_attempts WHERE account_key = :account AND ip = :ip', ['account' => self::key($email), 'ip' => $ip]);
    }

    private static function key(string $email): string
    {
        return hash('sha256', mb_strtolower(trim($email)));
    }
}
