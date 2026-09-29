<?php

declare(strict_types=1);

namespace App\Actions\Admin\Users;

use App\Enums\UserStatus;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\UserSafeguards;
use Illuminate\Support\Facades\DB;

class SetUserStatus
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly UserSafeguards $safeguards,
    ) {}

    public function __invoke(User $actor, User $target, UserStatus $status): void
    {
        if ($target->status === $status) {
            return;
        }

        if ($status === UserStatus::Blocked) {
            $this->safeguards->assertNotSelf($actor, $target, 'Bạn không thể khoá chính mình.');
            $this->safeguards->assertNotLastAdmin($target, 'Không thể khoá quản trị viên cuối cùng.');
        }

        DB::transaction(function () use ($target, $status): void {
            $old = $target->status;
            $target->update(['status' => $status]);

            if ($status === UserStatus::Blocked) {
                DB::table('sessions')->where('user_id', $target->getKey())->delete();
            }

            $this->audit->record('status_change', $target, ['status' => $old->value], ['status' => $status->value]);
        });
    }
}
