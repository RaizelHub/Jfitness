<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class AdminAudit
{
    /** @param array<string, mixed> $details */
    public static function record(User $admin, Model $subject, string $action, array $details = []): void
    {
        DB::table('admin_audit_events')->insert([
            'admin_id' => $admin->id,
            'subject_type' => $subject->getTable(),
            'subject_id' => $subject->getKey(),
            'action' => $action,
            'details' => $details === [] ? null : json_encode($details, JSON_THROW_ON_ERROR),
            'created_at' => now(),
        ]);
    }
}
