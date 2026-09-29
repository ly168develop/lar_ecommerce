<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/**
 * Append-only trail of important actions (see docs/SECURITY.md, audit section).
 */
class AuditLogger
{
    /** Attributes that must never be written to the log. */
    private const REDACTED = ['password', 'remember_token', 'token'];

    public function __construct(private readonly Request $request) {}

    /**
     * @param  array<string, mixed>  $old
     * @param  array<string, mixed>  $new
     */
    public function record(string $action, Model $entity, array $old = [], array $new = []): AuditLog
    {
        return AuditLog::create([
            'user_id' => $this->request->user()?->getKey(),
            'action' => $action,
            'entity_type' => $entity::class,
            'entity_id' => $entity->getKey(),
            'old_values' => $this->clean($old) ?: null,
            'new_values' => $this->clean($new) ?: null,
            'ip_address' => $this->request->ip(),
            'user_agent' => $this->request->userAgent(),
        ]);
    }

    /**
     * Log only the attributes that actually changed between two snapshots.
     *
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     */
    public function recordChanges(string $action, Model $entity, array $before, array $after): ?AuditLog
    {
        $keys = array_keys(array_diff_assoc(
            array_map('json_encode', $after),
            array_map('json_encode', $before),
        ));

        if ($keys === []) {
            return null;
        }

        return $this->record(
            $action,
            $entity,
            array_intersect_key($before, array_flip($keys)),
            array_intersect_key($after, array_flip($keys)),
        );
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private function clean(array $values): array
    {
        return collect($values)
            ->map(fn ($value, $key) => in_array($key, self::REDACTED, true) ? '[hidden]' : $value)
            ->all();
    }
}
