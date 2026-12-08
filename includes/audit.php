<?php
declare(strict_types=1);

/**
 * Write one line to the audit log: who, which tenant, what, from where, when.
 * User and tenant come from the session (the Platform Administrator has no tenant).
 * Pass them explicitly only when there is no session yet, e.g. a failed login.
 */
function audit(string $action, string $detail = '', ?int $userId = null, ?int $tenantId = null): void
{
    query(
        'INSERT INTO audit_log (tenant_id, user_id, action, detail, ip_address) VALUES (?, ?, ?, ?, ?)',
        [
            $tenantId ?? $_SESSION['tenant_id'] ?? null,
            $userId ?? $_SESSION['user_id'] ?? null,
            $action,
            mb_substr($detail, 0, 255),
            // REMOTE_ADDR only. X-Forwarded-For is sent by the client and can be faked.
            $_SERVER['REMOTE_ADDR'] ?? null,
        ]
    );
}
