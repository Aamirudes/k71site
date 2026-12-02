<?php

namespace App\Services\Food;

use App\Models\AuditLog;
use App\Models\Order;
use App\Models\RestaurantTable;
use App\Models\ServiceRequest;
use App\Models\TableSession;
use App\Models\TableStatusLog;
use App\Models\Vendor;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FoodTableSessionService
{
    public const VALID_TRANSITIONS = [
        'available' => ['occupied', 'reserved', 'disabled', 'cleaning'],
        'reserved' => ['occupied', 'available', 'disabled'],
        'occupied' => ['order_placed', 'awaiting_bill', 'cleaning', 'available', 'disabled'],
        'order_placed' => ['preparing', 'ready_to_serve', 'awaiting_bill', 'occupied'],
        'preparing' => ['ready_to_serve', 'awaiting_bill', 'order_placed'],
        'ready_to_serve' => ['occupied', 'awaiting_bill', 'preparing', 'payment_pending'],
        'awaiting_bill' => ['payment_pending', 'cleaning', 'available', 'occupied'],
        'payment_pending' => ['cleaning', 'available', 'awaiting_bill'],
        'cleaning' => ['available', 'disabled'],
        'disabled' => ['available', 'cleaning'],
    ];

    public function getOrOpenSession(RestaurantTable $table, int $guestCount = 1, ?string $hostGuestName = null, ?int $actorUserId = null): TableSession
    {
        return DB::transaction(function () use ($table, $guestCount, $hostGuestName, $actorUserId) {
            $lockedTable = RestaurantTable::whereKey($table->id)->lockForUpdate()->firstOrFail();

            if (!$lockedTable->is_active || $lockedTable->status === 'disabled') {
                throw ValidationException::withMessages([
                    'table' => ['This table is currently disabled or unavailable. Please ask restaurant staff for assistance.'],
                ]);
            }

            $existing = TableSession::where('table_id', $lockedTable->id)
                ->whereIn('status', ['open', 'awaiting_bill'])
                ->latest('id')
                ->first();

            if ($existing) {
                if ($guestCount > $existing->guest_count) {
                    $existing->update(['guest_count' => $guestCount]);
                }
                if (!empty($hostGuestName) && empty($existing->host_guest_name)) {
                    $existing->update(['host_guest_name' => $hostGuestName]);
                }
                return $existing->fresh();
            }

            $session = TableSession::create([
                'vendor_id' => $lockedTable->vendor_id,
                'table_id' => $lockedTable->id,
                'status' => 'open',
                'guest_count' => max(1, $guestCount),
                'host_guest_name' => $hostGuestName,
                'opened_by_user_id' => $actorUserId,
                'opened_at' => now(),
            ]);

            $this->transitionTableStatus($lockedTable, 'occupied', $session->id, $actorUserId, 'Dining session started');

            return $session;
        });
    }

    public function transitionTableStatus(
        RestaurantTable $table,
        string $newStatus,
        ?int $sessionId = null,
        ?int $actorUserId = null,
        ?string $note = null,
        bool $force = false
    ): RestaurantTable {
        if (!in_array($newStatus, RestaurantTable::STATUSES, true)) {
            throw ValidationException::withMessages(['status' => ['Invalid table status.']]);
        }

        $oldStatus = (string) $table->status;
        if ($oldStatus === $newStatus) {
            return $table;
        }

        if ($newStatus === 'available') {
            $openSession = TableSession::where('table_id', $table->id)
                ->whereIn('status', ['open', 'awaiting_bill'])
                ->with('activeBill')
                ->first();
            if ($openSession) {
                $msg = ($openSession->activeBill && $openSession->activeBill->remaining_paise > 0)
                    ? 'Cannot mark table available while an outstanding bill balance exists.'
                    : 'Cannot mark table available while a dining session is still open. Close the session first.';
                throw ValidationException::withMessages(['status' => [$msg]]);
            }
        }

        if (!$force && isset(self::VALID_TRANSITIONS[$oldStatus]) && !in_array($newStatus, self::VALID_TRANSITIONS[$oldStatus], true)) {
            // Allow cleaning/disabled safety from operational states when authorized
            if (!in_array($newStatus, ['cleaning', 'disabled'], true)) {
                throw ValidationException::withMessages([
                    'status' => ["Cannot transition table from '{$oldStatus}' to '{$newStatus}'."],
                ]);
            }
        }

        $table->update(['status' => $newStatus]);

        TableStatusLog::create([
            'vendor_id' => $table->vendor_id,
            'table_id' => $table->id,
            'table_session_id' => $sessionId,
            'from_status' => $oldStatus,
            'to_status' => $newStatus,
            'actor_user_id' => $actorUserId,
            'note' => $note,
        ]);

        return $table->fresh();
    }

    public function closeSession(TableSession $session, ?int $actorUserId = null, bool $markCleaning = true, bool $forceOverride = false): TableSession
    {
        return DB::transaction(function () use ($session, $actorUserId, $markCleaning, $forceOverride) {
            $lockedSession = TableSession::whereKey($session->id)->lockForUpdate()->with(['table', 'activeBill'])->firstOrFail();

            if ($lockedSession->status === 'closed') {
                return $lockedSession;
            }

            $bill = $lockedSession->activeBill;
            if (!$forceOverride && $bill && $bill->remaining_paise > 0) {
                throw ValidationException::withMessages([
                    'session' => ['Cannot close dining session while an unpaid balance remains on the bill.'],
                ]);
            }

            $lockedSession->update([
                'status' => 'closed',
                'closed_by_user_id' => $actorUserId,
                'closed_at' => now(),
            ]);

            if ($lockedSession->table) {
                $targetStatus = $markCleaning ? 'cleaning' : 'available';
                $this->transitionTableStatus($lockedSession->table, $targetStatus, $lockedSession->id, $actorUserId, $forceOverride ? 'Session force-closed by staff' : 'Dining session settled & closed', true);
            }

            if ($forceOverride && $actorUserId) {
                AuditLog::create([
                    'user_id' => $actorUserId,
                    'vendor_id' => $lockedSession->vendor_id,
                    'sector_key' => 'food',
                    'auditable_type' => TableSession::class,
                    'auditable_id' => $lockedSession->id,
                    'action' => 'table_session_force_closed',
                    'reason' => 'Staff override closed active dining session',
                ]);
            }

            return $lockedSession->fresh();
        });
    }

    public function reassignTable(TableSession $session, RestaurantTable $targetTable, int $actorUserId, ?string $reason = null): TableSession
    {
        return DB::transaction(function () use ($session, $targetTable, $actorUserId, $reason) {
            $lockedSession = TableSession::whereKey($session->id)->lockForUpdate()->with('table')->firstOrFail();
            $lockedTarget = RestaurantTable::whereKey($targetTable->id)->lockForUpdate()->firstOrFail();

            if ((int) $lockedSession->vendor_id !== (int) $lockedTarget->vendor_id) {
                abort(403, 'Cannot move session to a table in another restaurant.');
            }

            if (!$lockedSession->isOpen()) {
                throw ValidationException::withMessages(['session' => ['Only active dining sessions can be reassigned.']]);
            }

            if (!$lockedTarget->is_active || !in_array($lockedTarget->status, ['available', 'reserved'], true)) {
                throw ValidationException::withMessages(['target_table_id' => ["Target table {$lockedTarget->label} is not available."]]);
            }

            $oldTable = $lockedSession->table;
            $lockedSession->update(['table_id' => $lockedTarget->id]);

            Order::where('table_session_id', $lockedSession->id)->update(['table_id' => $lockedTarget->id]);
            ServiceRequest::where('table_session_id', $lockedSession->id)->update(['table_id' => $lockedTarget->id]);

            if ($oldTable) {
                $this->transitionTableStatus($oldTable, 'cleaning', $lockedSession->id, $actorUserId, $reason ?: "Transferred guests to {$lockedTarget->label}", true);
                $this->transitionTableStatus($lockedTarget, $oldTable->status === 'available' ? 'occupied' : $oldTable->status, $lockedSession->id, $actorUserId, "Guests transferred from {$oldTable->label}", true);
            } else {
                $this->transitionTableStatus($lockedTarget, 'occupied', $lockedSession->id, $actorUserId, 'Session assigned to table', true);
            }

            AuditLog::create([
                'user_id' => $actorUserId,
                'vendor_id' => $lockedSession->vendor_id,
                'sector_key' => 'food',
                'auditable_type' => TableSession::class,
                'auditable_id' => $lockedSession->id,
                'action' => 'table_reassigned',
                'reason' => $reason ?: 'Authorized table reassignment',
                'old_values' => ['table_id' => $oldTable?->id, 'label' => $oldTable?->label],
                'new_values' => ['table_id' => $lockedTarget->id, 'label' => $lockedTarget->label],
            ]);

            return $lockedSession->fresh(['table']);
        });
    }

    public function regenerateQrToken(RestaurantTable $table, int $actorUserId): RestaurantTable
    {
        $oldVersion = $table->qr_token_version;
        $table->update([
            'qr_token' => RestaurantTable::generateUniqueToken(),
            'qr_token_version' => $oldVersion + 1,
            'qr_revoked_at' => now(),
        ]);

        TableStatusLog::create([
            'vendor_id' => $table->vendor_id,
            'table_id' => $table->id,
            'from_status' => $table->status,
            'to_status' => $table->status,
            'actor_user_id' => $actorUserId,
            'note' => "QR credential regenerated (v{$oldVersion} -> v" . ($oldVersion + 1) . ')',
        ]);

        return $table->fresh();
    }
}
