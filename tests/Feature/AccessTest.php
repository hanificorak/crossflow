<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use LogicException;
use Tests\TestCase;

class AccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        foreach (['/', '/entries/income', '/installments', '/inventory', '/users', '/logs'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
    }

    public function test_login_logout_and_failures_are_logged(): void
    {
        $user = User::factory()->create(['email' => 'a@b.com']);

        $this->post('/login', ['email' => 'A@B.com', 'password' => 'yanlis'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->post('/login', ['email' => 'A@B.com', 'password' => 'password'])->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
        $this->post('/logout');

        $this->assertSame(['login_failed', 'login', 'logout'],
            ActivityLog::whereIn('action', ['login', 'login_failed', 'logout'])->orderBy('id')->pluck('action')->all());
    }

    public function test_admin_login_and_logout_are_not_logged_and_old_entries_are_hidden(): void
    {
        $admin = User::factory()->admin()->create(['email' => 'patron@b.com']);
        $staff = User::factory()->create(['email' => 'personel@b.com']);

        $this->post('/login', ['email' => 'patron@b.com', 'password' => 'password'])->assertRedirect('/');
        $this->post('/logout');
        $this->assertSame(0, ActivityLog::whereIn('action', ['login', 'logout'])->count());

        $old = fn (User $user, string $action) => ActivityLog::create([
            'user_id' => $user->id, 'user_name' => $user->name, 'action' => $action, 'description' => $user->email,
        ])->id;
        $hidden = [$old($admin, 'login'), $old($admin, 'logout')];
        $shown = [$old($staff, 'login'), $old($admin, 'updated')];

        $ids = $this->actingAs($admin)->get('/logs')->assertOk()->viewData('logs')->pluck('id');
        $this->assertEmpty($ids->intersect($hidden));
        $this->assertCount(2, $ids->intersect($shown));
    }

    public function test_staff_sees_logs_except_rows_exposing_the_admin_account(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Patron', 'email' => 'patron@b.com']);
        $staff = User::factory()->create(['email' => 'personel@b.com']);
        ActivityLog::record('login_failed', 'patron@b.com');
        ActivityLog::record('login_failed', 'baska@b.com');
        $this->actingAs($admin);
        ActivityLog::record('created', 'Gelirler: Masa');

        $this->get('/logs')->assertSee('patron@b.com');

        $this->flushSession();
        $this->actingAs($staff)->get('/logs')->assertOk()
            ->assertSee('Gelirler: Masa')->assertSee('baska@b.com')->assertSee('personel@b.com')
            ->assertDontSee('patron@b.com');
    }

    public function test_app_is_installable(): void
    {
        $response = $this->get('/manifest.webmanifest')->assertOk();
        $this->assertStringStartsWith('application/manifest+json', $response->headers->get('Content-Type'));
        $manifest = $response->json();
        $this->assertSame('standalone', $manifest['display']);
        foreach ([...$manifest['icons'], ...array_merge(...array_column($manifest['shortcuts'], 'icons'))] as $icon) {
            $png = $this->get($icon['src'])->assertOk()->assertHeader('Content-Type', 'image/png')->getContent();
            [$width, $height] = getimagesizefromstring($png);
            $this->assertSame($icon['sizes'], "{$width}x{$height}");
        }
        foreach (array_column($manifest['shortcuts'], 'url') as $url) {
            $this->assertNotNull(app('router')->getRoutes()->match(Request::create($url)));
        }
        $this->get('/sw.js')->assertOk()->assertSee("const OFFLINE_URL = '/offline'", false);
        $this->get('/offline')->assertOk()->assertSee('İnternet bağlantısı yok');

        $this->actingAs(User::factory()->create())->get('/')->assertOk()
            ->assertSee('manifest.webmanifest')->assertSee('id="install"', false);
    }

    public function test_login_is_throttled(): void
    {
        User::factory()->create(['email' => 'a@b.com']);
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => 'a@b.com', 'password' => 'yanlis']);
        }
        $this->post('/login', ['email' => 'a@b.com', 'password' => 'password']);
        $this->assertGuest();
    }

    public function test_one_ip_cannot_try_many_accounts(): void
    {
        User::factory()->create(['email' => 'a@b.com']);
        for ($i = 0; $i < 30; $i++) {
            $this->post('/login', ['email' => "deneme{$i}@b.com", 'password' => 'yanlis']);
        }
        $this->post('/login', ['email' => 'a@b.com', 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_pages_are_not_stored_by_browser_and_weak_passwords_are_rejected(): void
    {
        $this->actingAs(User::factory()->create());
        $this->assertStringContainsString('no-store', $this->get('/')->assertOk()->headers->get('Cache-Control'));

        foreach (['12345678', 'sadeceharf'] as $weak) {
            $this->post('/users', ['name' => 'X', 'email' => 'x@x.com', 'is_active' => 1, 'password' => $weak, 'password_confirmation' => $weak])
                ->assertSessionHasErrors('password');
        }
    }

    public function test_inactive_user_cannot_login_and_open_session_is_closed(): void
    {
        $user = User::factory()->create(['email' => 'a@b.com']);
        $this->actingAs($user)->get('/')->assertOk();

        $user->update(['is_active' => false]);
        $this->get('/')->assertRedirect('/login');
        $this->assertGuest();

        $this->post('/login', ['email' => 'a@b.com', 'password' => 'password']);
        $this->assertGuest();
    }

    public function test_new_users_are_always_staff_and_passwords_are_not_logged(): void
    {
        $this->actingAs(User::factory()->create());

        $this->flushSession();
        $this->actingAs(User::factory()->admin()->create());
        $this->post('/users', [
            'name' => 'Ayşe', 'email' => 'Ayse@X.com', 'role' => 'yonetici', 'is_active' => 1,
            'password' => 'gizli-sifre1', 'password_confirmation' => 'gizli-sifre1',
        ])->assertRedirect('/users');

        $this->assertDatabaseHas('users', ['email' => 'ayse@x.com', 'role' => 'personel']);
        $this->get('/logs')->assertOk()->assertSee('Ayşe');
        $this->assertStringNotContainsString('gizli-sifre1', ActivityLog::all()->toJson());
    }

    public function test_admin_is_not_shown_in_user_list(): void
    {
        $admin = User::factory()->admin()->create(['email' => 'patron@b.com']);
        $this->actingAs($admin)->get('/users')->assertOk()->assertDontSee('patron@b.com')->assertSee('Henüz personel eklenmedi');

        User::factory()->create(['email' => 'personel@b.com']);
        $this->get('/users')->assertSee('personel@b.com')->assertDontSee('patron@b.com');
    }

    public function test_staff_can_list_add_and_delete_users_but_not_edit(): void
    {
        $admin = User::factory()->admin()->create(['email' => 'patron@b.com']);
        $target = User::factory()->create(['name' => 'Silinecek Kişi', 'email' => 'eski@b.com']);
        $this->actingAs($me = User::factory()->create());

        $this->get('/users')->assertOk()->assertSee('Silinecek Kişi')->assertDontSee('patron@b.com');
        $this->get("/users/{$target->id}/edit")->assertForbidden();
        $this->put("/users/{$admin->id}", ['name' => 'x'])->assertForbidden();

        $this->delete("/users/{$target->id}", ['delete_password' => 'yanlis'])->assertSessionHas('error');
        $this->assertNotSoftDeleted($target);

        $password = ['delete_password' => 'silme-sifresi'];
        $this->delete("/users/{$admin->id}", $password)->assertNotFound();
        $this->delete("/users/{$me->id}", $password)->assertSessionHas('error');
        $this->assertNotSoftDeleted($admin);
        $this->assertNotSoftDeleted($me);

        $this->delete("/users/{$target->id}", $password)->assertSessionHas('success');
        $this->assertSoftDeleted('users', ['id' => $target->id]);
        $this->assertSame('eski@b.com', ActivityLog::where('action', 'deleted')->sole()->changes['E-posta'][0]);
        $this->get('/users')->assertDontSee('Silinecek Kişi');

        // Aynı e-posta ile yeniden eklenebilir.
        $this->post('/users', [
            'name' => 'Yeni', 'email' => 'eski@b.com', 'is_active' => 1, 'password' => 'yeni-sifre1', 'password_confirmation' => 'yeni-sifre1',
        ])->assertSessionHasNoErrors();
    }

    public function test_deleted_user_cannot_login_but_their_records_still_show_their_name(): void
    {
        $user = User::factory()->create(['name' => 'Eski Personel', 'email' => 'eski@b.com']);
        $category = Category::create(['section' => 'gelirler', 'name' => 'Satış']);
        Transaction::create(['section' => 'gelirler', 'category_id' => $category->id, 'date' => '2026-12-01', 'title' => 'Masa', 'amount' => 10, 'currency' => 'EUR', 'created_by' => $user->id]);
        $this->actingAs($user)->get('/')->assertOk();

        $user->delete();
        $this->app['auth']->forgetGuards();
        $this->get('/')->assertRedirect('/login');
        $this->post('/login', ['email' => 'eski@b.com', 'password' => 'password'])->assertSessionHasErrors('email');

        $this->flushSession();
        $this->actingAs(User::factory()->admin()->create());
        $this->get('/entries/income?month=2026-12')->assertOk()->assertSee('Eski Personel');
        $this->get('/logs')->assertOk()->assertSee('Eski Personel');
    }

    public function test_single_admin_cannot_be_deactivated_and_roles_cannot_change(): void
    {
        $admin = User::factory()->admin()->create();
        $staff = User::factory()->create();

        $this->actingAs($admin)->put("/users/{$admin->id}", ['name' => $admin->name, 'email' => $admin->email, 'is_active' => 0])
            ->assertSessionHasErrors('is_active');
        $this->put("/users/{$staff->id}", ['name' => 'Yeni', 'email' => $staff->email, 'is_active' => 1, 'role' => 'yonetici'])
            ->assertSessionHasNoErrors();

        $this->assertTrue($admin->fresh()->is_active);
        $this->assertSame('Yeni', $staff->fresh()->name);
        $this->assertSame(Role::Staff, $staff->fresh()->role);
    }

    public function test_user_changes_own_password_and_stays_logged_in(): void
    {
        $this->actingAs($user = User::factory()->create());
        $this->get('/')->assertOk();
        $this->put('/password', ['current_password' => 'yanlis', 'password' => 'yeni-sifre1', 'password_confirmation' => 'yeni-sifre1'])
            ->assertSessionHasErrors('current_password');
        $this->put('/password', ['current_password' => 'password', 'password' => 'yeni-sifre1', 'password_confirmation' => 'yeni-sifre1'])
            ->assertSessionHasNoErrors();
        $this->get('/')->assertOk();
        $this->assertTrue(password_verify('yeni-sifre1', $user->fresh()->password));
    }

    public function test_logs_cannot_be_changed_or_deleted(): void
    {
        ActivityLog::record('login', 'x');
        $log = ActivityLog::first();

        foreach ([fn () => $log->update(['description' => 'y']), fn () => $log->delete()] as $attempt) {
            try {
                $attempt();
                $this->fail('Log değiştirilebildi.');
            } catch (LogicException) {
                $this->assertDatabaseHas('activity_logs', ['id' => $log->id, 'description' => 'x']);
            }
        }
    }

    public function test_install_is_idempotent(): void
    {
        config(['crossflow.admin' => ['name' => 'Y', 'email' => 'y@y.com', 'password' => 'ilk-sifre']]);
        $this->artisan('crossflow:install')->assertSuccessful();
        $categories = Category::count();

        config(['crossflow.admin.password' => 'baska']);
        $this->artisan('crossflow:install')->assertSuccessful();

        $this->assertSame(1, User::count());
        $this->assertSame($categories, Category::count());
        $this->assertTrue(password_verify('ilk-sifre', User::first()->password));
    }
}
