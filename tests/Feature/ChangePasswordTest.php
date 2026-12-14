<?php

namespace Tests\Feature;

use App\Livewire\Admin\Users;
use App\Livewire\Auth\ChangePassword;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class ChangePasswordTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->withoutVite();
    }

    protected function staff(bool $must = true): User
    {
        $u = User::where('email', 'staff.ee@edocs.test')->firstOrFail();
        $u->forceFill(['must_change_password' => $must])->save();

        return $u;
    }

    public function test_flagged_user_is_sent_to_the_change_screen_from_every_page(): void
    {
        $this->actingAs($this->staff());

        foreach (['/', '/mail/inbox', '/letters/new', '/dashboard', '/reports/register'] as $url) {
            $this->get($url)->assertRedirect(route('password.change'));
        }
        $this->get('/password')->assertOk()->assertSee('مبدئية');
        $this->post('/logout')->assertRedirect(route('login'));
    }

    public function test_unflagged_user_is_not_interrupted_and_guest_must_login(): void
    {
        $this->get('/password')->assertRedirect(route('login'));
        $this->actingAs($this->staff(false))->get('/mail/inbox')->assertOk();
        $this->get('/password')->assertOk()->assertDontSee('مبدئية');
    }

    public function test_user_changes_password_and_other_sessions_end(): void
    {
        config(['session.driver' => 'database']);
        $u = $this->staff();
        DB::table('sessions')->insert(['id' => 'other', 'user_id' => $u->id, 'payload' => '', 'last_activity' => time()]);
        $token = $u->remember_token;

        Livewire::actingAs($u)->test(ChangePassword::class)
            ->set('current', 'password')->set('password', 'newpass123')->set('password_confirmation', 'newpass123')
            ->call('save')->assertHasNoErrors()->assertRedirect(route('mail.box', 'inbox'));

        $u->refresh();
        $this->assertTrue(Hash::check('newpass123', $u->password));
        $this->assertFalse($u->must_change_password);
        $this->assertNotSame($token, $u->remember_token);
        $this->assertDatabaseMissing('sessions', ['id' => 'other']);
        $this->actingAs($u)->get('/mail/inbox')->assertOk();
    }

    public function test_rejects_bad_input(): void
    {
        $u = $this->staff();
        $try = fn ($cur, $new, $conf = null) => Livewire::actingAs($u)->test(ChangePassword::class)
            ->set('current', $cur)->set('password', $new)->set('password_confirmation', $conf ?? $new)->call('save');

        $try('wrong', 'newpass123')->assertHasErrors('current');
        $try('password', 'newpass123', 'other')->assertHasErrors('password');
        $try('password', 'password')->assertHasErrors('password');
        $try('password', 'ab1')->assertHasErrors('password');
        $try('password', 'abcdefghij')->assertHasErrors('password');
        $try('password', $u->employee_no.'xyz')->assertHasErrors('password');
        $this->assertTrue($u->fresh()->must_change_password);
    }

    public function test_admin_reset_forces_change_but_not_for_own_account(): void
    {
        $admin = User::where('email', 'admin@edocs.test')->firstOrFail();
        $u = $this->staff(false);
        $c = Livewire::actingAs($admin)->test(Users::class);

        $c->call('select', $u->id)->set('newPassword', 'temp12345')->call('save')->assertHasNoErrors();
        $this->assertTrue($u->fresh()->must_change_password);
        $this->assertTrue(Hash::check('temp12345', $u->fresh()->password));

        $c->call('select', $admin->id)->set('newPassword', 'mine12345')->call('save')->assertHasNoErrors();
        $this->assertFalse($admin->fresh()->must_change_password);
    }
}
