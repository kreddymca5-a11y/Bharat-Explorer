<?php

declare(strict_types=1);

/**
 * Bharat Explorer
 * Database-backed login rate limiting.
 */

const LOGIN_RATE_WINDOW = 900;
const LOGIN_RATE_BLOCK = 900;


/**
 * Retrieve the private HMAC secret.
 */
function getLoginRateSecret(): string
{
    $secret = getenv('LOGIN_RATE_LIMIT_SECRET');

    // Production configuration fallback.
    if ($secret === false) {

        $configPath = __DIR__ . '/login_rate_limit.private.php';

        if (is_file($configPath) && is_readable($configPath)) {

            $config = require $configPath;

            if (is_array($config)) {
                $secret = $config['LOGIN_RATE_LIMIT_SECRET'] ?? null;
            }
        }
    }

    if (
        !is_string($secret) ||
        preg_match('/\A[a-f0-9]{64}\z/', $secret) !== 1
    ) {
        throw new RuntimeException(
            'Login rate limiting configuration is unavailable.'
        );
    }

    return hex2bin($secret);
}


/**
 * Obtain the client IP address.
 *
 * Do not trust client-supplied forwarding headers.
 */
function getLoginClientIp(): string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';

    if (
        !is_string($ip) ||
        filter_var($ip, FILTER_VALIDATE_IP) === false
    ) {
        throw new RuntimeException(
            'Unable to determine client IP address.'
        );
    }

    return inet_ntop(inet_pton($ip));
}


/**
 * Generate protected account and IP identifiers.
 */
function getLoginRateScopes(
    string $loginType,
    string $email,
    string $ip
): array {

    if (!in_array($loginType, ['user', 'admin'], true)) {
        throw new InvalidArgumentException(
            'Invalid login type.'
        );
    }

    $secret = getLoginRateSecret();

    $email = strtolower(trim($email));

    $ipLimit = $loginType === 'admin' ? 20 : 30;

    return [

        'ip' => [
            'hash' => hash_hmac(
                'sha256',
                $loginType . '|ip|' . $ip,
                $secret
            ),
            'limit' => $ipLimit
        ],

        'account' => [
            'hash' => hash_hmac(
                'sha256',
                $loginType . '|account|' . $email,
                $secret
            ),
            'limit' => 10
        ],

        'account_ip' => [
            'hash' => hash_hmac(
                'sha256',
                $loginType . '|account_ip|' .
                $email . '|' . $ip,
                $secret
            ),
            'limit' => 5
        ]
    ];
}


/**
 * Atomically reserve a login attempt.
 *
 * Returns:
 * allowed: whether authentication may proceed.
 * retry_after: remaining restriction in seconds.
 */
function reserveLoginAttempt(
    PDO $conn,
    string $loginType,
    string $email,
    string $ip
): array {

    $scopes = getLoginRateScopes(
        $loginType,
        $email,
        $ip
    );

    if ($conn->inTransaction()) {
        throw new RuntimeException(
            'Unexpected active database transaction.'
        );
    }

    try {

        $conn->beginTransaction();

        $insert = $conn->prepare(
            "INSERT INTO login_attempts (
                login_type,
                scope,
                identifier_hash,
                attempt_count,
                window_started_at,
                blocked_until,
                updated_at
            ) VALUES (
                :login_type,
                :scope,
                :identifier_hash,
                0,
                UTC_TIMESTAMP(),
                NULL,
                UTC_TIMESTAMP()
            )
            ON DUPLICATE KEY UPDATE id = id"
        );

        $select = $conn->prepare(
            "SELECT
                id,
                attempt_count,
                UNIX_TIMESTAMP(window_started_at)
                    AS window_epoch,
                UNIX_TIMESTAMP(blocked_until)
                    AS blocked_epoch
             FROM login_attempts
             WHERE login_type = :login_type
               AND scope = :scope
               AND identifier_hash = :identifier_hash
             FOR UPDATE"
        );

        // Keep timestamp conversions consistent with UTC.
        $conn->exec("SET time_zone = '+00:00'");

        $rows = [];

        $retryAfter = 0;

        // Always acquire locks in the same scope order.
        foreach ($scopes as $scope => $data) {

            $parameters = [
                ':login_type' => $loginType,
                ':scope' => $scope,
                ':identifier_hash' => $data['hash']
            ];

            $insert->execute($parameters);

            $select->execute($parameters);

            $row = $select->fetch(PDO::FETCH_ASSOC);

            $select->closeCursor();

            if (!$row) {
                throw new RuntimeException(
                    'Unable to load login attempt record.'
                );
            }

            $rows[$scope] = $row;
        }

        $now = (int) $conn->query(
            "SELECT UNIX_TIMESTAMP()"
        )->fetchColumn();

        // Check existing restrictions.
        foreach ($rows as $row) {

            $blockedUntil = (int) (
                $row['blocked_epoch'] ?? 0
            );

            if ($blockedUntil > $now) {

                $retryAfter = max(
                    $retryAfter,
                    $blockedUntil - $now
                );
            }
        }

        if ($retryAfter > 0) {

            $conn->rollBack();

            return [
                'allowed' => false,
                'retry_after' => $retryAfter
            ];
        }

        $update = $conn->prepare(
            "UPDATE login_attempts
             SET attempt_count = :attempt_count,
                 window_started_at = :window_started_at,
                 blocked_until = :blocked_until,
                 updated_at = UTC_TIMESTAMP()
             WHERE id = :id"
        );

        $reservation = [];

        foreach ($rows as $scope => $row) {

            $count = (int) $row['attempt_count'];

            $windowStart = (int) $row['window_epoch'];

            $previousBlock = (int) (
                $row['blocked_epoch'] ?? 0
            );

            // Reset expired windows and restrictions.
            if (
                ($now - $windowStart) >= LOGIN_RATE_WINDOW ||
                $previousBlock > 0
            ) {
                $count = 0;
                $windowStart = $now;
            }

            $count++;

            $blockedUntil = null;

            // Allow the final permitted attempt,
            // but restrict subsequent requests.
            if ($count >= $scopes[$scope]['limit']) {

                $blockedUntil = gmdate(
                    'Y-m-d H:i:s',
                    $now + LOGIN_RATE_BLOCK
                );
            }

            $update->execute([
                ':attempt_count' => $count,

                ':window_started_at' => gmdate(
                    'Y-m-d H:i:s',
                    $windowStart
                ),

                ':blocked_until' => $blockedUntil,

                ':id' => (int) $row['id']
            ]);

            if ($scope !== 'ip') {

                $reservation[$scope] = [
                    'id' => (string) $row['id'],
                    'hash' => $scopes[$scope]['hash'],
                    'attempt_count' => $count,
                    'window_started_at' => gmdate(
                        'Y-m-d H:i:s',
                        $windowStart
                    ),
                    'blocked_until' => $blockedUntil
                ];
            }
        }

        $conn->commit();

        return [
            'allowed' => true,
            'retry_after' => 0,
            'reservation' => $reservation
        ];

    } catch (Throwable $e) {

        if ($conn->inTransaction()) {
            $conn->rollBack();
        }

        throw $e;
    }
}


/**
 * Clear account-specific restrictions after
 * successful authentication.
 *
 * Preserve the broader IP counter.
 */
function clearSuccessfulLoginAttempts(
    PDO $conn,
    string $loginType,
    string $email,
    string $ip,
    array $reservation
): void {

    $scopes = getLoginRateScopes(
        $loginType,
        $email,
        $ip
    );

    if ($conn->inTransaction()) {
        throw new RuntimeException(
            'Unexpected active database transaction.'
        );
    }

    foreach (['account', 'account_ip'] as $scope) {

        $snapshot = $reservation[$scope] ?? null;

        if (
            !is_array($snapshot) ||
            !isset(
                $snapshot['id'],
                $snapshot['hash'],
                $snapshot['attempt_count'],
                $snapshot['window_started_at']
            ) ||
            !array_key_exists('blocked_until', $snapshot) ||
            !is_string($snapshot['hash']) ||
            !hash_equals(
                $scopes[$scope]['hash'],
                $snapshot['hash']
            )
        ) {
            throw new InvalidArgumentException(
                'Invalid login attempt reservation.'
            );
        }
    }

    try {

        $conn->beginTransaction();

        $stmt = $conn->prepare(
            "DELETE FROM login_attempts
             WHERE id = :id
               AND login_type = :login_type
               AND scope = :scope
               AND identifier_hash = :identifier_hash
               AND attempt_count = :attempt_count
               AND window_started_at = :window_started_at
               AND blocked_until <=> :blocked_until"
        );

        foreach (['account', 'account_ip'] as $scope) {

            $snapshot = $reservation[$scope];

            $stmt->execute([
                ':id' => $snapshot['id'],
                ':login_type' => $loginType,
                ':scope' => $scope,
                ':identifier_hash' => $snapshot['hash'],
                ':attempt_count' => $snapshot['attempt_count'],
                ':window_started_at' =>
                    $snapshot['window_started_at'],
                ':blocked_until' =>
                    $snapshot['blocked_until']
            ]);
        }

        $conn->commit();

    } catch (Throwable $e) {

        if ($conn->inTransaction()) {
            $conn->rollBack();
        }

        throw $e;
    }
}


/**
 * Remove expired tracking records.
 *
 * Run periodically to limit database growth.
 */
function cleanupLoginAttempts(PDO $conn): int
{
    // Keep cleanup timestamps consistent with rate limiting.
    $conn->exec("SET time_zone = '+00:00'");

    $stmt = $conn->prepare(
        "DELETE FROM login_attempts
         WHERE updated_at <
             DATE_SUB(UTC_TIMESTAMP(), INTERVAL 1 DAY)
           AND (
               blocked_until IS NULL
               OR blocked_until <= UTC_TIMESTAMP()
           )
         ORDER BY updated_at
         LIMIT 1000"
    );

    $stmt->execute();

    return $stmt->rowCount();
}


/**
 * Occasionally remove expired login tracking records.
 *
 * Cleanup failures must not disable authentication
 * or bypass rate limiting.
 */
function maybeCleanupLoginAttempts(PDO $conn): void
{
    try {

        // Approximately one cleanup per 100 requests.
        if (random_int(1, 100) !== 1) {
            return;
        }

        if ($conn->inTransaction()) {
            return;
        }

        cleanupLoginAttempts($conn);

    } catch (Throwable $e) {

        error_log(
            "Bharat Explorer login tracking cleanup failed."
        );
    }
}
