<?php

namespace App\Console\Commands;

use App\Models\Mang\ReadOnlyMangModel;
use App\Models\User;
use App\Services\MangDirectory;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('mang:sync-users {employee_no? : الرقم الوظيفي لموظف واحد؛ بدونه تُحدَّث كل الحسابات}')]
#[Description('تحديث بيانات الحسابات القائمة (الاسم، البريد، المسمى، الجهة) من mang دون إنشاء حسابات')]
class MangSyncUsers extends Command
{
    public function handle(MangDirectory $mang): int
    {
        if (! ReadOnlyMangModel::available()) {
            $this->error('تعذّر الاتصال بقاعدة mang. راجع إعدادات MANG_DB_* في ملف .env');

            return self::FAILURE;
        }

        $no = $this->argument('employee_no');
        $synced = $emails = $missing = 0;

        User::whereNotNull('employee_no')->when($no, fn ($q) => $q->where('employee_no', $no))
            ->chunkById(200, function ($users) use ($mang, $no, &$synced, &$emails, &$missing) {
                foreach ($users as $user) {
                    $old = $user->email;
                    if (! $mang->syncUser($user)) {
                        $missing++;

                        continue;
                    }
                    $synced++;
                    $emails += (int) ($user->email !== $old);
                    if ($no) {
                        $this->line("{$user->name}: {$old} ← {$user->email}");
                    }
                }
            });

        $this->info("حُدّثت: {$synced} — تغيّر بريدها: {$emails} — غير موجودة في mang: {$missing}");

        return $no && ! $synced ? self::FAILURE : self::SUCCESS;
    }
}
