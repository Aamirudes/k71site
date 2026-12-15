<?php

namespace Tests\Feature;

use App\Http\Controllers\MessageController;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use App\Models\UserSessionLog;
use App\Services\Admin\AdminAutomationService;
use App\Services\Admin\UserSessionLogService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminSessionAndChatAutomationTest extends TestCase
{
    use RefreshDatabase;

    protected function makeAdminAndSafiya(): array
    {
        $adminRole = Role::firstOrCreate(['name' => 'admin'], ['display_name' => 'Admin']);
        $custRole = Role::firstOrCreate(['name' => 'customer'], ['display_name' => 'Customer']);

        $master = User::factory()->create([
            'first_name' => 'Master',
            'last_name' => 'Admin',
            'username' => 'masteradmin',
            'email' => 'crab.hashir@gmail.com',
            'password' => Hash::make('Secret@12345'),
            'last_seen_at' => now(),
        ]);
        $master->roles()->syncWithoutDetaching([$adminRole->id, $custRole->id]);

        $safiya = User::factory()->create([
            'first_name' => 'Safiya',
            'last_name' => 'Khan',
            'username' => 'safiya',
            'email' => 'safiya@k71.test',
            'password' => Hash::make('Secret@12345'),
        ]);
        $safiya->roles()->syncWithoutDetaching([$custRole->id]);

        return [$master, $safiya];
    }

    public function test_hourly_5m_active_and_55m_offline_presence_cycle_and_admin_toggle(): void
    {
        [$master, $safiya] = $this->makeAdminAndSafiya();
        $automation = app(AdminAutomationService::class);

        // Turn ON cycle via Admin endpoint (restarts 5m window at current timestamp)
        $this->actingAs($master)
            ->withSession(['admin_2fa_passed' => true])
            ->post(route('admin.session_activity.toggle_presence'), ['enabled' => '1'])
            ->assertRedirect();

        $anchor = (int) Setting::get(AdminAutomationService::SETTING_PRESENCE_ANCHOR_TS, 0);
        $this->assertGreaterThan(0, $anchor);

        // Minute 2 -> ACTIVE for 5 min
        $min2 = $automation->resolveUserPresence($master, $safiya->id, $anchor + 120);
        $this->assertTrue($min2['is_online']);
        $this->assertEquals('Active now', $min2['status_label']);

        // Minute 6 -> OFFLINE for remaining 55 min
        $min6 = $automation->resolveUserPresence($master, $safiya->id, $anchor + 360);
        $this->assertFalse($min6['is_online']);
        $this->assertEquals('Offline', $min6['status_label']);

        // Minute 59 -> still OFFLINE
        $min59 = $automation->resolveUserPresence($master, $safiya->id, $anchor + 3540);
        $this->assertFalse($min59['is_online']);
        $this->assertEquals('Offline', $min59['status_label']);

        // Next hour Minute 1 (+3660s) -> automatically ACTIVE again
        $nextHourMin1 = $automation->resolveUserPresence($master, $safiya->id, $anchor + 3660);
        $this->assertTrue($nextHourMin1['is_online']);
        $this->assertEquals('Active now', $nextHourMin1['status_label']);

        // Real API endpoint /chat/api/conversations shows Safiya the cycled status during active window
        MessageController::ensureChatSchema();
        $u1 = min($master->id, $safiya->id);
        $u2 = max($master->id, $safiya->id);
        $existingConv = DB::table('chat_conversations')->where('user_one_id', $u1)->where('user_two_id', $u2)->first();
        $convId = $existingConv ? $existingConv->id : DB::table('chat_conversations')->insertGetId([
            'user_one_id' => $u1,
            'user_two_id' => $u2,
            'last_message_at' => now()->toDateTimeString(),
            'status' => 'accepted',
            'requested_by' => $master->id,
        ]);
        DB::table('chat_messages')->insert([
            'conversation_id' => $convId,
            'sender_id' => $master->id,
            'body' => 'Salam',
            'is_read' => 0,
            'created_at' => now()->toDateTimeString(),
        ]);

        // Anchor matches time() right now, so Safiya sees MasterAdmin active
        $convRes = $this->actingAs($safiya)->getJson('/chat/api/conversations');
        $convRes->assertStatus(200);
        $convRes->assertJsonPath('data.0.recipient.is_online', true);
        $convRes->assertJsonPath('data.0.recipient.status_label', 'Active now');

        // Turn OFF cycle via Admin -> standard real last_seen_at restored (no cycled presence)
        $this->actingAs($master)
            ->withSession(['admin_2fa_passed' => true])
            ->post(route('admin.session_activity.toggle_presence'), ['enabled' => '0'])
            ->assertRedirect();

        $this->assertFalse($automation->isPresenceCycleEnabled());
        $normal = $automation->resolveUserPresence($master, $safiya->id, $anchor + 360);
        $this->assertFalse($normal['is_cycled_presence']);
    }

    public function test_daily_8_to_9pm_auto_message_to_safiya_and_admin_toggle(): void
    {
        [$master, $safiya] = $this->makeAdminAndSafiya();
        $automation = app(AdminAutomationService::class);
        $automation->setAutoMessageEnabled(true);

        // 5:30 PM IST -> outside 8-9 PM window
        $afternoon = Carbon::create(2026, 12, 13, 17, 30, 0, 'Asia/Kolkata');
        $outRes = $automation->dispatchDailyAutoMessageIfDue($afternoon);
        $this->assertFalse($outRes['sent']);
        $this->assertEquals('outside_8pm_to_9pm_window', $outRes['reason']);

        // 8:15 PM IST -> sends exact message from masteradmin to safiya
        $evening = Carbon::create(2026, 12, 13, 20, 15, 0, 'Asia/Kolkata');
        $sentRes = $automation->dispatchDailyAutoMessageIfDue($evening);
        $this->assertTrue($sentRes['sent']);
        $this->assertEquals($master->id, $sentRes['sender_id']);
        $this->assertEquals($safiya->id, $sentRes['recipient_id']);

        $this->assertDatabaseHas('chat_messages', [
            'conversation_id' => $sentRes['conversation_id'],
            'sender_id' => $master->id,
            'body' => 'may allah make us very very happy and give us a very beautiful life together🥺.',
        ]);

        // 8:45 PM IST same day -> deduplicated, never sends twice
        $laterEvening = Carbon::create(2026, 12, 13, 20, 45, 0, 'Asia/Kolkata');
        $dupRes = $automation->dispatchDailyAutoMessageIfDue($laterEvening);
        $this->assertFalse($dupRes['sent']);
        $this->assertEquals('already_sent_today', $dupRes['reason']);
        $this->assertEquals(1, DB::table('chat_messages')->where('conversation_id', $sentRes['conversation_id'])->count());

        // Toggle OFF via Admin -> blocked next day at 8:15 PM IST
        $this->actingAs($master)
            ->withSession(['admin_2fa_passed' => true])
            ->post(route('admin.session_activity.toggle_auto_message'), ['enabled' => '0'])
            ->assertRedirect();

        $nextDayEvening = Carbon::create(2026, 12, 14, 20, 15, 0, 'Asia/Kolkata');
        $disabledRes = $automation->dispatchDailyAutoMessageIfDue($nextDayEvening);
        $this->assertFalse($disabledRes['sent']);
        $this->assertEquals('disabled', $disabledRes['reason']);
    }

    public function test_login_logout_session_logs_duration_and_admin_toggle(): void
    {
        [$master, $safiya] = $this->makeAdminAndSafiya();

        // Ensure logging ON
        app(UserSessionLogService::class)->setEnabled(true);

        // User logs in via POST /login
        $this->post(route('login.submit'), [
            'login' => $safiya->email,
            'password' => 'Secret@12345',
            'role' => 'customer',
        ])->assertRedirect();

        $activeLog = UserSessionLog::where('user_id', $safiya->id)->latest('id')->first();
        $this->assertNotNull($activeLog);
        $this->assertTrue($activeLog->is_active);
        $this->assertNotNull($activeLog->login_at);
        $this->assertNull($activeLog->logout_at);

        // User logs out via POST /logout
        $this->actingAs($safiya)->post(route('logout'))->assertRedirect('/');

        $activeLog->refresh();
        $this->assertFalse($activeLog->is_active);
        $this->assertNotNull($activeLog->logout_at);
        $this->assertNotNull($activeLog->duration_seconds);
        $this->assertEquals('manual_logout', $activeLog->logout_reason);

        // Admin views full session log page & filters by Safiya
        $adminPage = $this->actingAs($master)
            ->withSession(['admin_2fa_passed' => true])
            ->get(route('admin.session_activity.index', ['user_id' => $safiya->id]));

        $adminPage->assertStatus(200);
        $adminPage->assertSee('Safiya Khan');
        $adminPage->assertSee('manual logout');
        $adminPage->assertSee('User Login / Logout Session Logger');

        // Toggle session logging OFF via Admin panel
        $this->actingAs($master)
            ->withSession(['admin_2fa_passed' => true])
            ->post(route('admin.session_activity.toggle_logging'), ['enabled' => '0'])
            ->assertRedirect();

        $countBefore = UserSessionLog::where('user_id', $safiya->id)->count();

        $this->post(route('login.submit'), [
            'login' => $safiya->email,
            'password' => 'Secret@12345',
            'role' => 'customer',
        ])->assertRedirect();

        $this->assertEquals($countBefore, UserSessionLog::where('user_id', $safiya->id)->count());

        // Toggle back ON & verify artisan automation tick runs cleanly
        $this->actingAs($master)
            ->withSession(['admin_2fa_passed' => true])
            ->post(route('admin.session_activity.toggle_logging'), ['enabled' => '1'])
            ->assertRedirect();

        $this->artisan('k71:admin-automation-tick')->assertExitCode(0);
    }

    public function test_admin_can_export_full_chat_sorted_old_to_new_in_one_file(): void
    {
        [$master, $safiya] = $this->makeAdminAndSafiya();
        MessageController::ensureChatSchema();

        $u1 = min($master->id, $safiya->id);
        $u2 = max($master->id, $safiya->id);
        $convId = DB::table('chat_conversations')->insertGetId([
            'user_one_id' => $u1,
            'user_two_id' => $u2,
            'last_message_at' => '2026-12-13 20:10:00',
            'status' => 'accepted',
            'requested_by' => $master->id,
        ]);

        // Insert out-of-order timestamps/ids to prove strict chronological OLD -> NEW sorting
        DB::table('chat_messages')->insert([
            'conversation_id' => $convId,
            'sender_id' => $safiya->id,
            'body' => 'SECOND_NEW_MESSAGE',
            'reply_to_sender_name' => 'Master Admin',
            'reply_to_body' => 'FIRST_OLD_MESSAGE',
            'reactions_json' => json_encode([['emoji' => '❤️', 'user_id' => $master->id]]),
            'attachment_url' => '/storage/chat/sample-photo.jpg',
            'attachment_type' => 'image',
            'is_read' => 1,
            'created_at' => '2026-12-13 20:05:00',
        ]);
        DB::table('chat_messages')->insert([
            'conversation_id' => $convId,
            'sender_id' => $master->id,
            'body' => 'FIRST_OLD_MESSAGE',
            'is_read' => 1,
            'created_at' => '2026-12-12 09:00:00',
        ]);
        DB::table('chat_messages')->insert([
            'conversation_id' => $convId,
            'sender_id' => $master->id,
            'body' => 'THIRD_LATEST_MESSAGE',
            'is_read' => 0,
            'created_at' => '2026-12-13 20:10:00',
        ]);

        $res = $this->actingAs($master)
            ->withSession(['admin_2fa_passed' => true])
            ->get(route('admin.session_activity.export_chat'));

        $res->assertStatus(200);
        $res->assertHeader('Content-Type', 'text/html; charset=UTF-8');
        $disposition = (string) $res->headers->get('Content-Disposition');
        $this->assertStringContainsString('.html"', $disposition);

        $content = $res->getContent();
        $this->assertStringContainsString('<!DOCTYPE html>', $content);
        $this->assertStringContainsString('msg-row right', $content);
        $this->assertStringContainsString('msg-row left', $content);
        $this->assertStringContainsString('date-divider', $content);
        $this->assertStringContainsString('sample-photo.jpg', $content);
        $this->assertStringContainsString('reply-box', $content);
        $this->assertStringContainsString('reaction-pill', $content);

        $pos1 = strpos($content, '<div class="msg-body">FIRST_OLD_MESSAGE</div>');
        $pos2 = strpos($content, '<div class="msg-body">SECOND_NEW_MESSAGE</div>');
        $pos3 = strpos($content, '<div class="msg-body">THIRD_LATEST_MESSAGE</div>');
        $this->assertNotFalse($pos1);
        $this->assertNotFalse($pos2);
        $this->assertNotFalse($pos3);
        $this->assertTrue($pos1 < $pos2 && $pos2 < $pos3, 'HTML chat export must be strictly sorted Old to New top-to-bottom.');
    }

    public function test_image_optimizer_resolves_public_storage_and_sets_no_store_on_missing_placeholder(): void
    {
        $testRel = 'products/test_optimizer_' . uniqid() . '.png';
        $pubTarget = public_path('storage/' . $testRel);
        @mkdir(dirname($pubTarget), 0775, true);

        // Create a valid 1x1 PNG file in public/storage ONLY (not in storage/app/public)
        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');
        file_put_contents($pubTarget, $pngBytes);

        try {
            $url = \App\Services\ImageService::url($testRel, 400);
            $this->assertStringContainsString('/img-optimized/400/' . $testRel . '?v=2', $url);

            $okRes = $this->get('/img-optimized/400/' . $testRel . '?v=2');
            $okRes->assertStatus(200);
            $this->assertNotEquals('image/svg+xml', (string) $okRes->headers->get('Content-Type'));
        } finally {
            @unlink($pubTarget);
        }

        // Truly missing image returns placeholder with no-store (never cached 24h)
        $missRes = $this->get('/img-optimized/400/products/definitely_missing_' . uniqid() . '.jpg');
        $missRes->assertStatus(200);
        $missRes->assertHeader('Content-Type', 'image/svg+xml');
        $this->assertStringContainsString('no-store', (string) $missRes->headers->get('Cache-Control'));
    }
}
