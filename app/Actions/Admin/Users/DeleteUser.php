<?php

declare(strict_types=1);

namespace App\Actions\Admin\Users;

use App\Models\User;
use App\Services\AuditLogger;
use App\Services\UserSafeguards;
use Illuminate\Support\Facades\DB;

class DeleteUser
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly UserSafeguards $safeguards,
    ) {}

    public function __invoke(User $actor, User $target): void
    {
        $this->safeguards->assertNotSelf($actor, $target, 'Bạn không thể xoá chính mình.');
        $this->safeguards->assertNotLastAdmin($target, 'Không thể xoá quản trị viên cuối cùng.');

        DB::transaction(function () use ($target): void {
            DB::table('sessions')->where('user_id', $target->getKey())->delete();
            $this->audit->record('delete', $target, ['email' => $target->email, 'name' => $target->name]);
            $target->delete();
        });
    }
}
