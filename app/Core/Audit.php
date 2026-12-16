<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Append-only audit trail (financial and security events). Old/new values are
 * stored as JSON so changes to financial records can be reconstructed.
 */
final class Audit
{
    public static function log(string $action, ?string $entityType = null, ?int $entityId = null,
        ?array $old = null, ?array $new = null, ?int $companyId = null): void
    {
        try {
            Database::insert('audit_logs', [
                'company_id' => $companyId ?? Auth::companyId(),
                'user_id' => Auth::id(),
                'action' => substr($action, 0, 100),
                'entity_type' => $entityType,
                'entity_id' => $entityId,
                'old_values' => $old !== null ? json_encode(self::scrub($old), JSON_UNESCAPED_UNICODE) : null,
                'new_values' => $new !== null ? json_encode(self::scrub($new), JSON_UNESCAPED_UNICODE) : null,
                'ip_address' => substr((string) ($_SERVER['REMOTE_ADDR'] ?? 'cli'), 0, 45),
                'user_agent' => substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
            ]);
        } catch (\Throwable $e) {
            // Audit failure must not break the request, but it must be visible.
            Logger::error('Audit log write failed: ' . $e->getMessage(), ['action' => $action]);
        }
    }

    private static function scrub(array $data): array
    {
        foreach ($data as $k => $v) {
            if (is_string($k) && preg_match('/pass|secret|token|totp/i', $k)) {
                $data[$k] = '***';
            } elseif (is_array($v)) {
                $data[$k] = self::scrub($v);
            }
        }
        return $data;
    }
}
