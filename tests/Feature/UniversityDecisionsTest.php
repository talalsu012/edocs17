<?php

namespace Tests\Feature;

use App\Enums\NumberDirection;
use App\Enums\UnitType;
use App\Livewire\Admin\Settings;
use App\Livewire\Admin\Units;
use App\Livewire\Compose;
use App\Models\Letter;
use App\Models\Numbering;
use App\Models\Setting;
use App\Models\Template;
use App\Models\Unit;
use App\Models\User;
use App\Services\BroadcastService;
use App\Services\MangDirectory;
use App\Support\LetterBody;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * قرارات الجامعة: الهيكل من mang، الجهات المخوّلة بالتعميم، صيغة الخطاب الرسمية، الشعار.
 */
class UniversityDecisionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->prepare();
    }

    protected function prepare(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->withoutVite();
        Setting::flush();
    }

    private function user(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }

    private function unit(string $code): Unit
    {
        return Unit::where('code', $code)->firstOrFail();
    }

    /* ---------------- الهيكل من mang ---------------- */

    private function fakeMangStructure(): void
    {
        config(['edocs.mang.enabled' => true, 'database.connections.mang' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']]);
        DB::purge('mang');
        Schema::connection('mang')->create('employee_settings', function (Blueprint $t) {
            $t->id();
            $t->string('code');
            $t->string('group');
            $t->string('parent_code')->nullable();
            $t->string('name_ar');
            $t->string('name_en')->nullable();
            $t->integer('sort_order')->default(0);
            $t->boolean('is_active')->default(true);
            $t->softDeletes();
        });
        DB::connection('mang')->table('employee_settings')->insert([
            ['code' => 'A1', 'group' => 'faculty', 'parent_code' => null, 'name_ar' => 'إدارة الشؤون المالية والإدارية', 'name_en' => 'Finance & Administration', 'is_active' => 1],
            ['code' => 'A2', 'group' => 'faculty', 'parent_code' => null, 'name_ar' => 'كلية التمريض', 'name_en' => 'Faculty of Nursing', 'is_active' => 1],
            ['code' => 'D1', 'group' => 'departments', 'parent_code' => 'A1', 'name_ar' => 'قسم الحسابات', 'name_en' => null, 'is_active' => 1],
        ]);
    }

    public function test_structure_import_guesses_types_and_keeps_manual_moves(): void
    {
        $this->fakeMangStructure();
        app(MangDirectory::class)->importUnits();

        $fin = Unit::forMang('faculty', 'A1');
        $this->assertSame(UnitType::Administration, $fin->type);
        $this->assertSame('Finance & Administration', $fin->name_en);
        $this->assertSame(UnitType::College, Unit::forMang('faculty', 'A2')->type);
        $this->assertSame('رئيس القسم', Unit::forMang('departments', 'D1')->head_title);

        // مدير النظام ينقل الإدارة تحت مكتب الوكيل من شاشة الجهات
        $this->actingAs($this->user('admin@edocs.test'));
        Livewire::test(Units::class)
            ->call('select', $fin->id)
            ->assertSet('name', 'إدارة الشؤون المالية والإدارية')
            ->set('parent_id', $this->unit('و ج')->id)
            ->call('save')->assertHasNoErrors();
        $this->assertTrue($fin->fresh()->parent_locked);

        // الاستيراد التالي لا يعيدها
        app(MangDirectory::class)->importUnits();
        $this->assertSame($this->unit('و ج')->id, $fin->fresh()->parent_id);
        $this->assertStringStartsWith($this->unit('و ج')->path, Unit::forMang('departments', 'D1')->path);
    }

    public function test_units_page_adds_local_level_and_blocks_cycles(): void
    {
        $this->actingAs($this->user('admin@edocs.test'));
        Livewire::test(Units::class)
            ->call('createChild', $this->unit('م ج')->id)
            ->set('name', 'مكتب المسجل')->set('code', 'م س')->set('type', 'office')
            ->call('save')->assertHasNoErrors();
        $this->assertSame($this->unit('م ج')->id, $this->unit('م س')->parent_id);

        // لا يظهر فرع الجهة نفسها في قائمة الآباء
        $c = Livewire::test(Units::class)->call('select', $this->unit('ك ه')->id);
        $this->assertFalse($c->instance()->parentOptions->contains('id', $this->unit('ه ك')->id));

        $this->actingAs($this->user('hr@edocs.test'));
        $this->get(route('admin.units'))->assertForbidden();
    }

    /* ---------------- الجهات المخوّلة بالتعميم ---------------- */

    public function test_default_broadcast_units_and_settings_page_changes_them(): void
    {
        $authorized = Unit::where('can_broadcast_all', true)->pluck('code')->sort()->values()->all();
        $this->assertSame(collect(['م ج', 'و ج', 'م ب ش', 'أ ش ع'])->sort()->values()->all(), $authorized);

        $svc = app(BroadcastService::class);
        $this->assertCount(4, $svc->allowedScopes($this->unit('م ب ش')));

        $this->actingAs($this->user('admin@edocs.test'));
        Livewire::test(Settings::class)
            ->assertSet('broadcastUnits', Unit::where('can_broadcast_all', true)->pluck('id')->all())
            ->set('broadcastUnits', [$this->unit('م ج')->id, $this->unit('ع ش ط')->id])
            ->call('save')->assertHasNoErrors();

        $this->assertFalse($this->unit('م ب ش')->can_broadcast_all);
        $this->assertTrue($this->unit('ع ش ط')->can_broadcast_all);
    }

    /* ---------------- صيغة الخطاب الرسمية ---------------- */

    public function test_month_number_pattern_like_the_attached_sample(): void
    {
        $this->actingAs($this->user('admin@edocs.test'));
        Livewire::test(Settings::class)
            ->call('usePattern', 'month')
            ->assertSet('number_pattern_out', '{unit}/{month}/{year}/{seq}')
            ->call('save')->assertHasNoErrors();

        $no = Numbering::next($this->unit('أ ش ع'), NumberDirection::Outgoing, 2026);
        $this->assertSame('أ ش ع/'.now()->month.'/2026/1', $no['number']);

        Livewire::test(Settings::class)->set('number_pattern_out', '{year}/{month}')->call('save')
            ->assertHasErrors('number_pattern_out'); // بلا تسلسل ولا جهة
    }

    public function test_letter_body_renders_tables_safely(): void
    {
        $html = (string) LetterBody::render("نرجو تعديل الحساب:\n\n| # | الكلية | رقم الحساب |\n| --- | --- | --- |\n| 1 | كلية الطب | 1050120978 |\n\n<script>x</script>");
        $this->assertStringContainsString('<th>الكلية</th>', $html);
        $this->assertStringContainsString('<td>1050120978</td>', $html);
        $this->assertStringNotContainsString('---', $html);
        $this->assertStringNotContainsString('<script>', $html);
    }

    public function test_print_follows_official_letter_format(): void
    {
        $this->unit('ك ه')->update(['name_en' => 'Faculty of Engineering']);
        $this->actingAs($this->user('eng.dean@edocs.test'));
        Livewire::test(Compose::class)
            ->set('subject', 'توزيع توريد الرسوم الدراسية')
            ->set('body', "نرجو تعديل رقم الحساب كما هو موضح أدناه:\n\n| # | الكلية | رقم الحساب |\n| 1 | كلية الهندسة | 1050120978 |")
            ->set('to', [$this->unit('ش م')->id])->set('cc', [$this->unit('و ج')->id])
            ->call('send')->assertHasNoErrors();
        $letter = Letter::where('subject', 'توزيع توريد الرسوم الدراسية')->first();

        $this->get(route('letters.print', $letter))->assertOk()
            ->assertSee('بسم الله الرحمن الرحيم')
            ->assertSee('جمهورية السودان')->assertSee('The Republic of the Sudan')
            ->assertSee('Faculty of Engineering')
            ->assertSee('السيد / مدير الإدارة — إدارة الشؤون المالية')
            ->assertSee('المحترم')
            ->assertSee('السلام عليكم ورحمة الله تعالى وبركاته')
            ->assertSee('الموضوع: توزيع توريد الرسوم الدراسية')
            ->assertSee('<td>1050120978</td>', false)
            ->assertSee('وتقبلوا فائق الشكر والتقدير.')
            ->assertSee('صورة إلى:')
            ->assertSee('images/kassala-logo.png', false);
    }

    public function test_templates_no_longer_repeat_salutation_and_new_official_templates_exist(): void
    {
        $leave = Template::where('code', 'leave_request')->first();
        $this->assertStringNotContainsString('السلام عليكم', $leave->body_with_fields);
        $this->assertStringNotContainsString('الموضوع:', $leave->body_with_fields);
        $this->assertTrue(Template::where('code', 'official_table')->exists());
        $this->assertTrue(Template::where('code', 'reference_letter')->exists());
    }

    public function test_logo_shown_on_login_and_sidebar(): void
    {
        $this->get('/login')->assertOk()->assertSee('images/kassala-logo.png', false);
        $this->actingAs($this->user('hr@edocs.test'));
        $this->get('/mail/inbox')->assertOk()->assertSee('images/kassala-logo.png', false);
    }
}
