<?php

namespace App\Console\Commands;

use App\Services\Admin\AdminAutomationService;
use App\Services\Admin\UserSessionLogService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class RunAdminAutomationTick extends Command
{
    protected $signature = 'k71:admin-automation-tick';

    protected $description = 'Run 24/7 hourly MasterAdmin active/offline cycle sync, 8-9 PM IST daily Safiya message dispatch, and stale session log closure.';

    public function handle(AdminAutomationService $automation, UserSessionLogService $sessionLogs): int
    {
        $automation->syncPresenceCycleHeartbeat();
        $msgResult = $automation->dispatchDailyAutoMessageIfDue(Carbon::now('Asia/Kolkata'));
        $closedSessions = $sessionLogs->closeExpiredSessions();

        $this->info(sprintf(
            'Automation tick done | auto_msg=%s | expired_sessions_closed=%d',
            ($msgResult['sent'] ?? false) ? 'sent' : ($msgResult['reason'] ?? 'skipped'),
            $closedSessions
        ));

        return self::SUCCESS;
    }
}
