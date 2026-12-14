<?php

namespace Database\Seeders;

use App\Models\Mang\ReadOnlyMangModel;
use App\Models\Unit;
use App\Models\User;
use App\Services\MangDirectory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * بيانات التشغيل الفعلي: الهيكل من mang، الأدوار، النماذج، وحساب مدير النظام فقط.
 * لا يُنشئ أي حسابات تجريبية. يعمل مرة واحدة على قاعدة فارغة:
 * php artisan db:seed --class=ProductionSeeder --force
 */
class ProductionSeeder extends Seeder
{
    public function run(): void
    {
        if (Unit::exists() || User::exists()) {
            throw new RuntimeException('القاعدة ليست فارغة؛ هذا الملف للتهيئة الأولى فقط.');
        }
        if (! ReadOnlyMangModel::available()) {
            throw new RuntimeException('تعذّر الاتصال بقاعدة mang. راجع إعدادات MANG_DB_* في ملف .env');
        }

        $units = new UnitSeeder;
        $units->rootOnly = true;
        $units->setContainer($this->container)->setCommand($this->command)->__invoke();

        $stats = app(MangDirectory::class)->importUnits();
        $this->command?->info("الهيكل الرسمي من mang: {$stats['created']} جهة");

        $this->call([RoleSeeder::class, TemplateSeeder::class]);

        $password = Str::password(16, symbols: false);
        User::create([
            'name' => 'مدير النظام',
            'employee_no' => 'IT-001',
            'email' => 'admin@edocs.local',
            'password' => $password,
            'must_change_password' => true,
            'home_unit_id' => Unit::roots()->orderBy('id')->value('id'),
            'job_title' => 'مدير النظام',
            'is_admin' => true,
        ]);
        $this->command?->warn("حساب مدير النظام: admin@edocs.local — كلمة المرور: {$password}");
    }
}
