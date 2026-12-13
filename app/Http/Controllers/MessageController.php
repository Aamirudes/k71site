<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\Product;
use App\Models\Vendor;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;

class MessageController extends Controller
{
    /**
     * Customer messages inbox.
     */
    public function index(Request $request): View|RedirectResponse
    {
        if (!auth()->check()) {
            return redirect()->guest(route('login'))->with('error', 'Please log in to access your direct messages.');
        }

        $user = auth()->user();
        if ($user) {
            self::ensureChatSchema();
            self::syncLegacyChats($user->id);
        }

        $targetUserId = null;
        if ($request->filled('user')) {
            $targetUserId = (int)$request->input('user');
        } elseif ($request->filled('chat_with')) {
            $targetUserId = (int)$request->input('chat_with');
        } elseif ($request->filled('vendor')) {
            $vendor = \App\Models\Vendor::find($request->input('vendor'));
            if ($vendor && $vendor->user_id) {
                $targetUserId = (int)$vendor->user_id;
            }
        }

        return view('messages.index', compact('user', 'targetUserId'));
    }

    /**
     * Customer view conversation thread.
     */
    public function show(Conversation $conversation): View
    {
        if ($conversation->user_id !== auth()->id()) {
            abort(403, 'Unauthorized access to this conversation.');
        }

        // Mark vendor messages as read
        $conversation->messages()
            ->where('sender_type', 'vendor')
            ->where('is_read', false)
            ->update([
                'is_read' => true,
                'read_at' => now(),
            ]);

        $conversation->load(['vendor.user', 'product', 'messages']);

        $vendorPresence = ['is_online' => true, 'status_label' => 'Active now'];
        if ($conversation->vendor?->user) {
            $vendorPresence = app(\App\Services\Admin\AdminAutomationService::class)
                ->resolveUserPresence($conversation->vendor->user, auth()->id());
        }

        return view('messages.show', compact('conversation', 'vendorPresence'));
    }

    /**
     * Customer initiate a new conversation or send initial message.
     */
    public function store(Request $request): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        $validated = $request->validate([
            'vendor_id' => 'required|exists:vendors,id',
            'product_id' => 'nullable|exists:products,id',
            'subject' => 'nullable|string|max:200',
            'body' => 'required|string|max:2000',
        ]);

        $user = auth()->user();
        $vendor = Vendor::with('user')->findOrFail($validated['vendor_id']);

        if ((int) $vendor->user_id === (int) $user->id) {
            $msg = 'You cannot start a customer inquiry chat with your own store.';
            if ($request->expectsJson() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return back()->withInput()->with('error', $msg);
        }

        if ($vendor->user?->is_blocked || in_array($vendor->status, ['suspended', 'rejected', 'banned'], true)) {
            $msg = 'This vendor store is currently unavailable for direct messaging.';
            if ($request->expectsJson() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 403);
            }
            return back()->withInput()->with('error', $msg);
        }

        $product = null;
        if (!empty($validated['product_id'])) {
            $product = Product::find($validated['product_id']);
            if ($product && (int) $product->vendor_id !== (int) $vendor->id) {
                $msg = 'Selected product does not belong to this vendor store.';
                if ($request->expectsJson() || $request->wantsJson()) {
                    return response()->json(['success' => false, 'message' => $msg], 422);
                }
                return back()->withInput()->with('error', $msg);
            }
        }

        // Check if conversation already exists for user and vendor (and optionally product)
        $conversationQuery = Conversation::where('user_id', $user->id)
            ->where('vendor_id', $validated['vendor_id']);

        if (!empty($validated['product_id'])) {
            $conversationQuery->where('product_id', $validated['product_id']);
        }

        $conversation = $conversationQuery->first();

        if (!$conversation) {
            $subject = $validated['subject'] ?? null;
            if (!$subject && $product) {
                $subject = 'Inquiry about: ' . $product->title;
            }

            $conversation = Conversation::create([
                'vendor_id' => $validated['vendor_id'],
                'user_id' => $user->id,
                'product_id' => $validated['product_id'] ?? null,
                'subject' => $subject ?: 'Direct Inquiry',
                'last_message_at' => now(),
            ]);
        }

        Message::create([
            'conversation_id' => $conversation->id,
            'sender_type' => 'user',
            'sender_id' => $user->id,
            'body' => $validated['body'],
            'is_read' => false,
        ]);

        $conversation->update(['last_message_at' => now()]);

        if ($vendor->user_id) {
            app(\App\Services\NotificationCenterService::class)->notifyUser(
                (int) $vendor->user_id,
                '💬',
                'New Buyer Message',
                "{$user->name}: " . Str::limit($validated['body'], 90),
                route('vendor.messages.show', $conversation->id),
                'messages'
            );
        }

        // Seamless Mirror to Instagram Direct DM Chat Engine
        try {
            if ($vendor->user_id) {
                self::ensureChatSchema();
                $u1 = min($user->id, (int)$vendor->user_id);
                $u2 = max($user->id, (int)$vendor->user_id);
                $nowStr = now()->toDateTimeString();

                $chatConv = DB::table('chat_conversations')
                    ->where('user_one_id', $u1)
                    ->where('user_two_id', $u2)
                    ->first();

                if (!$chatConv) {
                    $chatConvId = DB::table('chat_conversations')->insertGetId([
                        'user_one_id' => $u1,
                        'user_two_id' => $u2,
                        'last_message_at' => $nowStr,
                        'status' => 'accepted',
                        'requested_by' => $user->id,
                    ]);
                } else {
                    $chatConvId = $chatConv->id;
                    $convUpdate = ['last_message_at' => $nowStr];
                    if (Schema::hasColumn('chat_conversations', 'user_one_hidden_at')) {
                        $convUpdate['user_one_hidden_at'] = null;
                        $convUpdate['user_two_hidden_at'] = null;
                    }
                    DB::table('chat_conversations')->where('id', $chatConvId)->update($convUpdate);
                }

                DB::table('chat_messages')->insert([
                    'conversation_id' => $chatConvId,
                    'sender_id' => $user->id,
                    'body' => $validated['body'],
                    'is_read' => 0,
                    'created_at' => $nowStr,
                ]);

                Cache::forget('synced_legacy_chats_v2_' . $user->id);
                Cache::forget('synced_legacy_chats_v2_' . (int) $vendor->user_id);
                Cache::forget('synced_legacy_chats_v2_all');

                if ($request->expectsJson() || $request->wantsJson()) {
                    return response()->json([
                        'success' => true,
                        'conversation_id' => $conversation->id,
                        'redirect' => route('messages.index', ['chat_with' => $vendor->user_id]),
                    ]);
                }

                return redirect()->route('messages.index', ['chat_with' => $vendor->user_id])
                    ->with('success', 'Message sent successfully.');
            }
        } catch (\Throwable $e) {}

        if ($request->expectsJson() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'conversation_id' => $conversation->id,
                'redirect' => route('messages.show', $conversation->id),
            ]);
        }

        return redirect()->route('messages.show', $conversation->id)
            ->with('success', 'Message sent successfully.');
    }

    /**
     * Customer reply to conversation.
     */
    public function reply(Request $request, Conversation $conversation): RedirectResponse
    {
        if ($conversation->user_id !== auth()->id()) {
            abort(403, 'Unauthorized access to this conversation.');
        }

        $validated = $request->validate([
            'body' => 'required|string|max:2000',
        ]);

        Message::create([
            'conversation_id' => $conversation->id,
            'sender_type' => 'user',
            'sender_id' => auth()->id(),
            'body' => $validated['body'],
            'is_read' => false,
        ]);

        $conversation->update(['last_message_at' => now()]);

        // Mirror reply to chat_messages
        try {
            $vendor = $conversation->vendor;
            if ($vendor && $vendor->user_id) {
                self::ensureChatSchema();
                $u1 = min(auth()->id(), (int)$vendor->user_id);
                $u2 = max(auth()->id(), (int)$vendor->user_id);
                $nowStr = now()->toDateTimeString();

                $chatConv = DB::table('chat_conversations')
                    ->where('user_one_id', $u1)
                    ->where('user_two_id', $u2)
                    ->first();

                if (!$chatConv) {
                    $chatConvId = DB::table('chat_conversations')->insertGetId([
                        'user_one_id' => $u1,
                        'user_two_id' => $u2,
                        'last_message_at' => $nowStr,
                        'status' => 'accepted',
                        'requested_by' => auth()->id(),
                    ]);
                } else {
                    $chatConvId = $chatConv->id;
                    $convUpdate = ['last_message_at' => $nowStr];
                    if (Schema::hasColumn('chat_conversations', 'user_one_hidden_at')) {
                        $convUpdate['user_one_hidden_at'] = null;
                        $convUpdate['user_two_hidden_at'] = null;
                    }
                    DB::table('chat_conversations')->where('id', $chatConvId)->update($convUpdate);
                }

                DB::table('chat_messages')->insert([
                    'conversation_id' => $chatConvId,
                    'sender_id' => auth()->id(),
                    'body' => $validated['body'],
                    'is_read' => 0,
                    'created_at' => $nowStr,
                ]);

                Cache::forget('synced_legacy_chats_v2_' . auth()->id());
                Cache::forget('synced_legacy_chats_v2_' . (int) $vendor->user_id);
                Cache::forget('synced_legacy_chats_v2_all');
            }
        } catch (\Throwable $e) {}

        return back()->with('success', 'Reply sent successfully.');
    }

    /**
     * Vendor inbox.
     */
    public function vendorIndex(Request $request): View
    {
        $vendor = $request->attributes->get('current_vendor') ?? auth()->user()?->vendor;
        if (!$vendor) {
            abort(403, 'Vendor account required.');
        }

        $conversations = $vendor->conversations()
            ->with(['user', 'latestMessage', 'product'])
            ->orderByDesc('last_message_at')
            ->paginate(15);

        return view('vendor.messages.index', compact('conversations', 'vendor'));
    }

    /**
     * Vendor view conversation thread.
     */
    public function vendorShow(Request $request, Conversation $conversation): View
    {
        $vendor = $request->attributes->get('current_vendor') ?? auth()->user()?->vendor;
        if (!$vendor || $conversation->vendor_id !== $vendor->id) {
            abort(403, 'Unauthorized access to this conversation.');
        }

        // Mark user messages as read
        $conversation->messages()
            ->where('sender_type', 'user')
            ->where('is_read', false)
            ->update([
                'is_read' => true,
                'read_at' => now(),
            ]);

        $conversation->load(['user', 'product', 'messages']);

        return view('vendor.messages.show', compact('conversation', 'vendor'));
    }

    /**
     * Vendor reply to conversation.
     */
    public function vendorReply(Request $request, Conversation $conversation): RedirectResponse
    {
        $vendor = $request->attributes->get('current_vendor') ?? auth()->user()?->vendor;
        if (!$vendor || $conversation->vendor_id !== $vendor->id) {
            abort(403, 'Unauthorized access to this conversation.');
        }

        $validated = $request->validate([
            'body' => 'required|string|max:2000',
        ]);

        Message::create([
            'conversation_id' => $conversation->id,
            'sender_type' => 'vendor',
            'sender_id' => $vendor->id,
            'body' => $validated['body'],
            'is_read' => false,
        ]);

        $conversation->update(['last_message_at' => now()]);

        // Mirror vendor reply to chat_messages
        try {
            if ($vendor->user_id && $conversation->user_id) {
                self::ensureChatSchema();
                $u1 = min((int)$conversation->user_id, (int)$vendor->user_id);
                $u2 = max((int)$conversation->user_id, (int)$vendor->user_id);
                $nowStr = now()->toDateTimeString();

                $chatConv = DB::table('chat_conversations')
                    ->where('user_one_id', $u1)
                    ->where('user_two_id', $u2)
                    ->first();

                if (!$chatConv) {
                    $chatConvId = DB::table('chat_conversations')->insertGetId([
                        'user_one_id' => $u1,
                        'user_two_id' => $u2,
                        'last_message_at' => $nowStr,
                        'status' => 'accepted',
                        'requested_by' => (int) $conversation->user_id,
                    ]);
                } else {
                    $chatConvId = $chatConv->id;
                    $convUpdate = ['last_message_at' => $nowStr];
                    if (Schema::hasColumn('chat_conversations', 'user_one_hidden_at')) {
                        $convUpdate['user_one_hidden_at'] = null;
                        $convUpdate['user_two_hidden_at'] = null;
                    }
                    DB::table('chat_conversations')->where('id', $chatConvId)->update($convUpdate);
                }

                DB::table('chat_messages')->insert([
                    'conversation_id' => $chatConvId,
                    'sender_id' => (int) $vendor->user_id,
                    'body' => $validated['body'],
                    'is_read' => 0,
                    'created_at' => $nowStr,
                ]);

                Cache::forget('synced_legacy_chats_v2_' . (int) $conversation->user_id);
                Cache::forget('synced_legacy_chats_v2_' . (int) $vendor->user_id);
                Cache::forget('synced_legacy_chats_v2_all');
            }
        } catch (\Throwable $e) {}

        return back()->with('success', 'Reply sent successfully.');
    }

    /* -------------------------------------------------------------------------
     * INSTAGRAM DIRECT REAL-TIME CHAT API (NATIVE LARAVEL ROUTES)
     * ------------------------------------------------------------------------- */

    /**
     * Resolve the active user ID from Auth session, PHP session, or secure cookie.
     */
    private function resolveChatUserId(): ?int
    {
        $uid = null;
        try {
            if (auth()->check()) {
                $uid = (int) auth()->id();
            }
        } catch (\Throwable $e) {
            $uid = null;
        }

        if ($uid > 0) {
            $automation = app(\App\Services\Admin\AdminAutomationService::class);
            $automation->tickIfNeeded();
            $masterUser = $automation->isPresenceCycleEnabled() ? $automation->resolveMasterAdminUser() : null;

            if ($masterUser && (int) $masterUser->id === (int) $uid) {
                $automation->syncPresenceCycleHeartbeat();
            } else {
                // Heartbeat online activity (cached for 5 min, throttled DB write)
                \Illuminate\Support\Facades\Cache::put("user_last_seen_{$uid}", time(), 300);
                $cacheDbKey = "user_db_seen_{$uid}";
                if (!\Illuminate\Support\Facades\Cache::has($cacheDbKey)) {
                    try {
                        \Illuminate\Support\Facades\DB::table('users')
                            ->where('id', $uid)
                            ->update(['last_seen_at' => now()]);
                        \Illuminate\Support\Facades\Cache::put($cacheDbKey, 1, 60);
                    } catch (\Throwable $e) {}
                }
            }
        }

        return $uid;
    }

    private function formatChatAvatar(?string $avatar, string $name): string
    {
        if (!empty($avatar)) {
            if (str_starts_with($avatar, 'http://') || str_starts_with($avatar, 'https://') || str_starts_with($avatar, '/')) {
                return $avatar;
            }
            return '/storage/' . ltrim($avatar, '/');
        }
        return 'https://ui-avatars.com/api/?name=' . urlencode($name) . '&background=1A1018&color=ECD2F3&size=200&bold=true&format=svg';
    }

    private function formatChatTimeAgo(?string $datetime): string
    {
        if (!$datetime) return 'now';
        $time = strtotime($datetime);
        if (!$time) return 'now';
        $diff = time() - $time;
        if ($diff < 60) return 'now';
        if ($diff < 3600) return floor($diff / 60) . 'm';
        if ($diff < 86400) return floor($diff / 3600) . 'h';
        if ($diff < 604800) return floor($diff / 86400) . 'd';
        return floor($diff / 604800) . 'w';
    }

    private function getChatUserInfo(int $userId): ?array
    {
        $u = \App\Models\User::with(['vendor', 'roles'])->find($userId);
        if (!$u) return null;

        $personName = trim(($u->first_name ?? '') . ' ' . ($u->last_name ?? ''));
        if ($personName === '') {
            $personName = $u->username ?? ('User #' . $u->id);
        }

        $vendor = $u->vendor;
        $displayName = $personName;
        if ($vendor && !empty($vendor->shop_name)) {
            $displayName = $vendor->shop_name . ' (' . $personName . ')';
        }

        $viewerId = auth()->check() ? (int) auth()->id() : null;
        $presence = app(\App\Services\Admin\AdminAutomationService::class)->resolveUserPresence($u, $viewerId);
        $isOnline = $presence['is_online'];
        $statusLabel = $presence['status_label'];
        $effectiveLastSeen = $presence['last_seen_at'];

        $isVendor = ($vendor && in_array($vendor->status, ['approved', 'active']));
        $storeUrl = $isVendor ? $vendor->storefront_url : null;
        $subdomain = $isVendor ? "{$vendor->slug}." . config('marketplace.domain') : null;

        $logoUrl = null;
        if ($vendor?->logo) {
            $logoUrl = str_starts_with($vendor->logo, 'http') ? $vendor->logo : \Illuminate\Support\Facades\Storage::url($vendor->logo);
        }
        $bannerUrl = null;
        if ($vendor?->banner) {
            $bannerUrl = str_starts_with($vendor->banner, 'http') ? $vendor->banner : \Illuminate\Support\Facades\Storage::url($vendor->banner);
        }

        return [
            'id' => (int) $u->id,
            'username' => $u->username ?? ('user_' . $u->id),
            'name' => $displayName,
            'raw_name' => $personName,
            'shop_name' => $vendor?->shop_name,
            'profile_pic' => $this->formatChatAvatar($u->avatar, $displayName),
            'is_online' => $isOnline,
            'last_seen_at' => $effectiveLastSeen,
            'status_label' => $statusLabel,
            'is_vendor' => $isVendor,
            'vendor_slug' => $vendor?->slug,
            'vendor_city' => $vendor?->city ?? 'India',
            'vendor_state' => $vendor?->state,
            'vendor_rating' => $vendor?->rating ?? 4.9,
            'store_url' => $storeUrl,
            'store_domain' => $subdomain,
            'banner_url' => $bannerUrl,
            'logo_url' => $logoUrl,
            'bio' => $vendor?->description ?? 'Member of K71 Direct Commerce community.',
            'member_since' => $u->created_at ? $u->created_at->format('M Y') : '2026',
            'role_label' => $isVendor ? 'Verified Merchant' : ($u->roles && $u->roles->contains('slug', 'admin') ? 'Staff Admin' : 'K71 Member'),
        ];
    }

    /**
     * Self-healing table check: guarantees all tables & columns exist across SQLite & MySQL.
     */
    public static function ensureChatSchema(): void
    {
        try {
            if (!Schema::hasTable('chat_conversations')) {
                Schema::create('chat_conversations', function (\Illuminate\Database\Schema\Blueprint $table) {
                    $table->id();
                    $table->unsignedBigInteger('user_one_id');
                    $table->unsignedBigInteger('user_two_id');
                    $table->timestamp('last_message_at')->useCurrent();
                    $table->string('status', 20)->default('accepted');
                    $table->unsignedBigInteger('requested_by')->nullable();
                    $table->unique(['user_one_id', 'user_two_id'], 'idx_conversation_pair');
                    $table->index('user_one_id');
                    $table->index('user_two_id');
                    $table->index('last_message_at');
                });
            } else {
                Schema::table('chat_conversations', function (\Illuminate\Database\Schema\Blueprint $table) {
                    if (!Schema::hasColumn('chat_conversations', 'status')) {
                        $table->string('status', 20)->default('accepted');
                    }
                    if (!Schema::hasColumn('chat_conversations', 'requested_by')) {
                        $table->unsignedBigInteger('requested_by')->nullable();
                    }
                    if (!Schema::hasColumn('chat_conversations', 'user_one_hidden_at')) {
                        $table->timestamp('user_one_hidden_at')->nullable();
                    }
                    if (!Schema::hasColumn('chat_conversations', 'user_two_hidden_at')) {
                        $table->timestamp('user_two_hidden_at')->nullable();
                    }
                    if (!Schema::hasColumn('chat_conversations', 'typing_user_id')) {
                        $table->unsignedBigInteger('typing_user_id')->nullable();
                    }
                    if (!Schema::hasColumn('chat_conversations', 'typing_at')) {
                        $table->timestamp('typing_at')->nullable();
                    }
                });
            }

            if (!Schema::hasTable('chat_messages')) {
                Schema::create('chat_messages', function (\Illuminate\Database\Schema\Blueprint $table) {
                    $table->id();
                    $table->unsignedBigInteger('conversation_id');
                    $table->unsignedBigInteger('sender_id');
                    $table->text('body');
                    $table->string('attachment_url', 500)->nullable();
                    $table->string('attachment_type', 30)->nullable();
                    $table->unsignedBigInteger('reply_to_id')->nullable();
                    $table->text('reply_to_body')->nullable();
                    $table->string('reply_to_sender_name', 100)->nullable();
                    $table->boolean('is_read')->default(false);
                    $table->boolean('is_edited')->default(false);
                    $table->timestamp('edited_at')->nullable();
                    $table->text('reactions_json')->nullable();
                    $table->timestamp('created_at')->useCurrent();
                    $table->index('conversation_id');
                    $table->index('sender_id');
                    $table->index('created_at');
                });
            } else {
                Schema::table('chat_messages', function (\Illuminate\Database\Schema\Blueprint $table) {
                    if (!Schema::hasColumn('chat_messages', 'attachment_url')) {
                        $table->string('attachment_url', 500)->nullable();
                    }
                    if (!Schema::hasColumn('chat_messages', 'attachment_type')) {
                        $table->string('attachment_type', 30)->nullable();
                    }
                    if (!Schema::hasColumn('chat_messages', 'reply_to_id')) {
                        $table->unsignedBigInteger('reply_to_id')->nullable();
                    }
                    if (!Schema::hasColumn('chat_messages', 'reply_to_body')) {
                        $table->text('reply_to_body')->nullable();
                    }
                    if (!Schema::hasColumn('chat_messages', 'reply_to_sender_name')) {
                        $table->string('reply_to_sender_name', 100)->nullable();
                    }
                    if (!Schema::hasColumn('chat_messages', 'is_edited')) {
                        $table->boolean('is_edited')->default(false);
                    }
                    if (!Schema::hasColumn('chat_messages', 'edited_at')) {
                        $table->timestamp('edited_at')->nullable();
                    }
                    if (!Schema::hasColumn('chat_messages', 'reactions_json')) {
                        $table->text('reactions_json')->nullable();
                    }
                });
            }
        } catch (\Throwable $e) {}
    }

    /**
     * Seamless legacy chat synchronization.
     * Brings all chats from 'conversations', 'messages', 'used_threads', and 'used_thread_messages' into 'chat_conversations' & 'chat_messages'.
     */
    public static function syncLegacyChats(?int $forUserId = null): void
    {
        try {
            if (!Schema::hasTable('chat_conversations') || !Schema::hasTable('chat_messages')) {
                return;
            }

            $cacheKey = 'synced_legacy_chats_v3_' . ($forUserId ?: 'all');
            if (Cache::has($cacheKey)) {
                return;
            }
            Cache::put($cacheKey, 1, 90);

            // 1. Sync legacy customer-vendor conversations & messages
            if (Schema::hasTable('conversations') && Schema::hasTable('messages')) {
                $query = DB::table('conversations as c')
                    ->leftJoin('vendors as v', 'v.id', '=', 'c.vendor_id')
                    ->select(
                        'c.id as legacy_conv_id',
                        'c.user_id as customer_id',
                        'c.vendor_id as raw_vendor_id',
                        'v.user_id as vendor_user_id',
                        'c.last_message_at'
                    );

                if ($forUserId) {
                    $query->where(function($q) use ($forUserId) {
                        $q->where('c.user_id', $forUserId)
                          ->orWhere('v.user_id', $forUserId)
                          ->orWhere('c.vendor_id', $forUserId);
                    });
                }

                $legacyConvs = $query->get();
                foreach ($legacyConvs as $lc) {
                    $cId = (int)$lc->customer_id;
                    $vId = (int)($lc->vendor_user_id ?: $lc->raw_vendor_id);
                    if (!$cId || !$vId || $cId === $vId) continue;

                    $userOne = min($cId, $vId);
                    $userTwo = max($cId, $vId);
                    $lastAt = $lc->last_message_at ?: now()->toDateTimeString();

                    $chatConv = DB::table('chat_conversations')
                        ->where('user_one_id', $userOne)
                        ->where('user_two_id', $userTwo)
                        ->first();

                    if (!$chatConv) {
                        $chatConvId = DB::table('chat_conversations')->insertGetId([
                            'user_one_id' => $userOne,
                            'user_two_id' => $userTwo,
                            'last_message_at' => $lastAt,
                            'status' => 'accepted',
                            'requested_by' => $cId
                        ]);
                    } else {
                        $chatConvId = $chatConv->id;
                        $updateData = ['status' => 'accepted'];
                        if (empty($chatConv->last_message_at) || strtotime($lastAt) > strtotime($chatConv->last_message_at)) {
                            $updateData['last_message_at'] = $lastAt;
                        }
                        if (Schema::hasColumn('chat_conversations', 'user_one_hidden_at')) {
                            $updateData['user_one_hidden_at'] = null;
                            $updateData['user_two_hidden_at'] = null;
                        }
                        DB::table('chat_conversations')->where('id', $chatConvId)->update($updateData);
                    }

                    $legacyMessages = DB::table('messages')
                        ->where('conversation_id', $lc->legacy_conv_id)
                        ->orderBy('id', 'asc')
                        ->get();

                    foreach ($legacyMessages as $lm) {
                        $senderId = ($lm->sender_type === 'vendor') ? $vId : $cId;
                        $createdAt = $lm->created_at ?: now()->toDateTimeString();

                        $alreadyInChat = DB::table('chat_messages')
                            ->where('conversation_id', $chatConvId)
                            ->where('sender_id', $senderId)
                            ->where('created_at', $createdAt)
                            ->where('body', $lm->body)
                            ->exists();

                        if (!$alreadyInChat) {
                            DB::table('chat_messages')->insert([
                                'conversation_id' => $chatConvId,
                                'sender_id' => $senderId,
                                'body' => $lm->body,
                                'is_read' => $lm->is_read ? 1 : 0,
                                'created_at' => $createdAt
                            ]);
                        }
                    }
                }
            }

            // 2. Sync Used Marketplace listing enquiry threads & messages
            if (Schema::hasTable('used_threads') && Schema::hasTable('used_thread_messages')) {
                $usedQuery = DB::table('used_threads');
                if ($forUserId) {
                    $usedQuery->where(function($q) use ($forUserId) {
                        $q->where('buyer_id', $forUserId)->orWhere('seller_id', $forUserId);
                    });
                }
                $usedThreads = $usedQuery->get();
                foreach ($usedThreads as $ut) {
                    $bId = (int)$ut->buyer_id;
                    $sId = (int)$ut->seller_id;
                    if (!$bId || !$sId || $bId === $sId) continue;

                    $userOne = min($bId, $sId);
                    $userTwo = max($bId, $sId);
                    $lastAt = $ut->last_message_at ?: $ut->created_at ?: now()->toDateTimeString();

                    $chatConv = DB::table('chat_conversations')
                        ->where('user_one_id', $userOne)
                        ->where('user_two_id', $userTwo)
                        ->first();

                    if (!$chatConv) {
                        $chatConvId = DB::table('chat_conversations')->insertGetId([
                            'user_one_id' => $userOne,
                            'user_two_id' => $userTwo,
                            'last_message_at' => $lastAt,
                            'status' => 'accepted',
                            'requested_by' => $bId,
                        ]);
                    } else {
                        $chatConvId = $chatConv->id;
                        $updateData = ['status' => 'accepted'];
                        if (empty($chatConv->last_message_at) || strtotime($lastAt) > strtotime($chatConv->last_message_at)) {
                            $updateData['last_message_at'] = $lastAt;
                        }
                        if (Schema::hasColumn('chat_conversations', 'user_one_hidden_at')) {
                            $updateData['user_one_hidden_at'] = null;
                            $updateData['user_two_hidden_at'] = null;
                        }
                        DB::table('chat_conversations')->where('id', $chatConvId)->update($updateData);
                    }

                    if (empty($ut->chat_conversation_id)) {
                        DB::table('used_threads')->where('id', $ut->id)->update(['chat_conversation_id' => $chatConvId]);
                    }

                    $usedMsgs = DB::table('used_thread_messages')
                        ->where('used_thread_id', $ut->id)
                        ->orderBy('id', 'asc')
                        ->get();

                    foreach ($usedMsgs as $um) {
                        $senderId = (int)$um->sender_id;
                        $createdAt = $um->created_at ?: now()->toDateTimeString();
                        $alreadyInChat = DB::table('chat_messages')
                            ->where('conversation_id', $chatConvId)
                            ->where('sender_id', $senderId)
                            ->where('body', $um->body)
                            ->exists();

                        if (!$alreadyInChat) {
                            DB::table('chat_messages')->insert([
                                'conversation_id' => $chatConvId,
                                'sender_id' => $senderId,
                                'body' => $um->body,
                                'is_read' => $um->is_read ? 1 : 0,
                                'created_at' => $createdAt,
                            ]);
                        }
                    }
                }
            }
        } catch (\Throwable $e) {
            Log::warning('syncLegacyChats warning: ' . $e->getMessage());
        }
    }

    /**
     * API: Get all active conversations for current user with high-performance batching.
     */
    public function apiGetConversations(Request $request)
    {
        $userId = $this->resolveChatUserId();
        if (!$userId) {
            return response()->json(['success' => false, 'error' => 'Unauthorized. Please log in to access messages.'], 401);
        }

        self::ensureChatSchema();
        self::syncLegacyChats($userId);

        try {
            $hasHideCols = Schema::hasColumn('chat_conversations', 'user_one_hidden_at');
            $query = \Illuminate\Support\Facades\DB::table('chat_conversations');

            if ($hasHideCols) {
                $query->where(function($q) use ($userId) {
                    $q->where(function($sub) use ($userId) {
                        $sub->where('user_one_id', $userId)
                            ->where(function($h) {
                                $h->whereNull('user_one_hidden_at')
                                  ->orWhereRaw('last_message_at > user_one_hidden_at');
                            });
                    })->orWhere(function($sub) use ($userId) {
                        $sub->where('user_two_id', $userId)
                            ->where(function($h) {
                                $h->whereNull('user_two_hidden_at')
                                  ->orWhereRaw('last_message_at > user_two_hidden_at');
                            });
                    });
                });
            } else {
                $query->where(function($q) use ($userId) {
                    $q->where('user_one_id', $userId)->orWhere('user_two_id', $userId);
                });
            }

            $rawConversations = $query->orderByDesc('last_message_at')
                ->limit(100)
                ->get();

            if ($rawConversations->isEmpty()) {
                return response()->json(['success' => true, 'data' => [], 'requests_count' => 0]);
            }

            $convIds = $rawConversations->pluck('id')->toArray();
            $recipientIds = $rawConversations->map(function($c) use ($userId) {
                return ($c->user_one_id == $userId) ? (int)$c->user_two_id : (int)$c->user_one_id;
            })->unique()->filter()->values()->toArray();

            // 1. Batch fetch all recipients with Eloquent to load vendor details
            $usersMap = [];
            if (!empty($recipientIds)) {
                $users = \App\Models\User::withTrashed()
                    ->with(['vendor' => fn($q) => $q->withoutGlobalScopes(), 'roles'])
                    ->whereIn('id', $recipientIds)
                    ->get();

                foreach ($users as $u) {
                    $personName = trim(($u->first_name ?? '') . ' ' . ($u->last_name ?? ''));
                    if ($personName === '') $personName = $u->username ?? ('User #' . $u->id);
                    $vendor = $u->vendor;
                    $displayName = ($vendor && !empty($vendor->shop_name)) ? ($vendor->shop_name . ' (' . $personName . ')') : $personName;

                    $presence = app(\App\Services\Admin\AdminAutomationService::class)->resolveUserPresence($u, $userId);
                    $isOnline = $presence['is_online'];
                    $statusLabel = $presence['status_label'];
                    $effectiveLastSeen = $presence['last_seen_at'];
                    $isVendor = ($vendor && in_array($vendor->status, ['approved', 'active']));

                    $logoUrl = null;
                    if ($vendor?->logo) {
                        $logoUrl = str_starts_with($vendor->logo, 'http') ? $vendor->logo : \Illuminate\Support\Facades\Storage::url($vendor->logo);
                    }
                    $bannerUrl = null;
                    if ($vendor?->banner) {
                        $bannerUrl = str_starts_with($vendor->banner, 'http') ? $vendor->banner : \Illuminate\Support\Facades\Storage::url($vendor->banner);
                    }

                    $usersMap[$u->id] = [
                        'id' => (int) $u->id,
                        'username' => $u->username ?? ('user_' . $u->id),
                        'name' => $displayName,
                        'raw_name' => $personName,
                        'shop_name' => $vendor?->shop_name,
                        'profile_pic' => $this->formatChatAvatar($u->avatar, $displayName),
                        'is_online' => $isOnline,
                        'last_seen_at' => $effectiveLastSeen,
                        'status_label' => $statusLabel,
                        'is_vendor' => $isVendor,
                        'vendor_slug' => $vendor?->slug,
                        'vendor_city' => $vendor?->city ?? 'India',
                        'vendor_state' => $vendor?->state,
                        'vendor_rating' => $vendor?->rating ?? 4.9,
                        'store_url' => $isVendor ? $vendor->storefront_url : null,
                        'store_domain' => $isVendor ? "{$vendor->slug}." . config('marketplace.domain') : null,
                        'banner_url' => $bannerUrl,
                        'logo_url' => $logoUrl,
                        'bio' => $vendor?->description ?? 'Member of K71 Direct Commerce community.',
                        'member_since' => $u->created_at ? $u->created_at->format('M Y') : '2026',
                        'role_label' => $isVendor ? 'Verified Merchant' : ($u->roles && $u->roles->contains('slug', 'admin') ? 'Staff Admin' : 'K71 Member'),
                    ];
                }
            }

            // 2. Batch fetch unread counts in ONE query
            $unreadCounts = \Illuminate\Support\Facades\DB::table('chat_messages')
                ->select('conversation_id', \Illuminate\Support\Facades\DB::raw('count(*) as aggregate'))
                ->whereIn('conversation_id', $convIds)
                ->where('sender_id', '!=', $userId)
                ->where('is_read', 0)
                ->groupBy('conversation_id')
                ->pluck('aggregate', 'conversation_id')
                ->toArray();

            // 3. Batch fetch latest messages using max id
            $maxMsgIds = \Illuminate\Support\Facades\DB::table('chat_messages')
                ->select(\Illuminate\Support\Facades\DB::raw('MAX(id) as max_id'))
                ->whereIn('conversation_id', $convIds)
                ->groupBy('conversation_id')
                ->pluck('max_id')
                ->filter()
                ->toArray();

            $latestMessages = [];
            if (!empty($maxMsgIds)) {
                $latestMsgs = \Illuminate\Support\Facades\DB::table('chat_messages')
                    ->whereIn('id', $maxMsgIds)
                    ->get();
                foreach ($latestMsgs as $lm) {
                    $latestMessages[$lm->conversation_id] = $lm;
                }
            }

            $tab = strtolower(trim((string) $request->input('tab', '')));
            $lockedMap = app(\App\Services\ChatLockService::class)->getLockedMapForUser($userId, $convIds);
            $requestsCount = 0;
            $conversations = [];
            foreach ($rawConversations as $conv) {
                $recipientId = ($conv->user_one_id == $userId) ? (int)$conv->user_two_id : (int)$conv->user_one_id;
                $recipientInfo = $usersMap[$recipientId] ?? null;
                if (!$recipientInfo) {
                    $recipientInfo = [
                        'id' => $recipientId,
                        'username' => 'user_' . $recipientId,
                        'name' => 'Member #' . $recipientId,
                        'raw_name' => 'Member #' . $recipientId,
                        'shop_name' => null,
                        'profile_pic' => $this->formatChatAvatar(null, 'Member #' . $recipientId),
                        'is_online' => false,
                        'last_seen_at' => null,
                        'status_label' => 'Offline',
                        'is_vendor' => false,
                        'vendor_slug' => null,
                        'vendor_city' => 'India',
                        'vendor_state' => null,
                        'vendor_rating' => 4.9,
                        'store_url' => null,
                        'store_domain' => null,
                        'banner_url' => null,
                        'logo_url' => null,
                        'bio' => 'Member of K71 Direct Commerce community.',
                        'member_since' => '2026',
                        'role_label' => 'K71 Member',
                    ];
                }

                $latestMsg = $latestMessages[$conv->id] ?? null;
                $unreadCount = $unreadCounts[$conv->id] ?? 0;

                $userHasSent = \Illuminate\Support\Facades\DB::table('chat_messages')
                    ->where('conversation_id', $conv->id)
                    ->where('sender_id', $userId)
                    ->exists();

                $convStatus = $conv->status ?? 'accepted';
                if ($userHasSent && $convStatus !== 'accepted') {
                    $convStatus = 'accepted';
                    \Illuminate\Support\Facades\DB::table('chat_conversations')
                        ->where('id', $conv->id)
                        ->update(['status' => 'accepted']);
                }

                $isIncomingRequest = ($convStatus === 'pending' && (int)($conv->requested_by ?? 0) !== $userId && !$userHasSent);
                if ($isIncomingRequest) {
                    $requestsCount++;
                }

                if ($tab === 'requests' && !$isIncomingRequest) {
                    continue;
                }
                if ($tab === 'primary' && $isIncomingRequest) {
                    continue;
                }

                $isLocked = (bool) ($lockedMap[(int) $conv->id] ?? false);
                $isConvTyping = $isLocked ? false : (bool) \Illuminate\Support\Facades\Cache::has("chat_typing_{$conv->id}_{$recipientId}");

                $conversations[] = [
                    'id' => (int) $conv->id,
                    'status' => $convStatus,
                    'requested_by' => $conv->requested_by ? (int)$conv->requested_by : null,
                    'is_locked' => $isLocked,
                    'recipient' => $recipientInfo,
                    'is_typing' => $isConvTyping,
                    'last_message' => $isLocked
                        ? [
                            'body' => 'Locked conversation',
                            'is_sent_by_me' => false,
                            'created_at' => $latestMsg?->created_at,
                            'time_formatted' => $latestMsg ? $this->formatChatTimeAgo($latestMsg->created_at) : '',
                        ]
                        : ($latestMsg ? [
                            'body' => $latestMsg->body,
                            'is_sent_by_me' => ((int)$latestMsg->sender_id === $userId),
                            'created_at' => $latestMsg->created_at,
                            'time_formatted' => $this->formatChatTimeAgo($latestMsg->created_at)
                        ] : null),
                    'unread_count' => (int) $unreadCount,
                    'last_message_at' => $conv->last_message_at
                ];
            }

            return response()->json([
                'success' => true,
                'data' => $conversations,
                'requests_count' => $requestsCount
            ])->header('Cache-Control', 'private, no-store');
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('apiGetConversations error: ' . $e->getMessage());
            return response()->json(['success' => true, 'data' => [], 'requests_count' => 0]);
        }
    }

    /**
     * API: Get messages for a specific conversation (Ultra-fast & indexed).
     */
    public function apiGetMessages(Request $request)
    {
        $userId = $this->resolveChatUserId();
        if (!$userId) {
            return response()->json(['success' => false, 'error' => 'Unauthorized. Please log in to access messages.'], 401);
        }

        $conversationId = (int) $request->input('conversation_id', 0);
        if ($conversationId <= 0) {
            return response()->json(['success' => false, 'error' => 'Valid conversation_id is required.'], 400);
        }

        self::ensureChatSchema();

        try {
            $conv = \Illuminate\Support\Facades\DB::table('chat_conversations')
                ->where('id', $conversationId)
                ->where(function($q) use ($userId) {
                    $q->where('user_one_id', $userId)->orWhere('user_two_id', $userId);
                })
                ->first();

            if (!$conv) {
                return response()->json(['success' => false, 'error' => 'Conversation not found or access denied.'], 404);
            }

            if ($lockResponse = $this->guardLockedConversation($request, $userId, $conversationId)) {
                return $lockResponse;
            }

            $recipientId = ($conv->user_one_id == $userId) ? (int)$conv->user_two_id : (int)$conv->user_one_id;

            // Automatically unhide conversation if this user opens it
            if (Schema::hasColumn('chat_conversations', 'user_one_hidden_at')) {
                if ((int)$conv->user_one_id === (int)$userId && !empty($conv->user_one_hidden_at)) {
                    \Illuminate\Support\Facades\DB::table('chat_conversations')->where('id', $conversationId)->update(['user_one_hidden_at' => null]);
                } elseif ((int)$conv->user_two_id === (int)$userId && !empty($conv->user_two_hidden_at)) {
                    \Illuminate\Support\Facades\DB::table('chat_conversations')->where('id', $conversationId)->update(['user_two_hidden_at' => null]);
                }
            }

            // Mark incoming messages as read only if unread exist
            \Illuminate\Support\Facades\DB::table('chat_messages')
                ->where('conversation_id', $conversationId)
                ->where('sender_id', '!=', $userId)
                ->where('is_read', 0)
                ->update(['is_read' => 1]);

            // Chunked pagination without deleting any older messages
            $beforeId = (int) $request->input('before_id', 0);
            $limit = min(60, max(15, (int) $request->input('limit', 40)));

            $msgQuery = \Illuminate\Support\Facades\DB::table('chat_messages')
                ->where('conversation_id', $conversationId);

            if ($beforeId > 0) {
                $msgQuery->where('id', '<', $beforeId);
            }

            if ($request->filled('search')) {
                $searchKey = trim((string) $request->input('search'));
                if ($searchKey !== '') {
                    $msgQuery->where('body', 'like', '%' . addcslashes($searchKey, '%_') . '%');
                }
            }

            $rawMessages = $msgQuery->orderBy('id', 'desc')
                ->limit($limit)
                ->get()
                ->reverse()
                ->values();

            $earliestId = $rawMessages->first() ? $rawMessages->first()->id : 0;
            $hasMore = $earliestId > 0 ? \Illuminate\Support\Facades\DB::table('chat_messages')
                ->where('conversation_id', $conversationId)
                ->where('id', '<', $earliestId)
                ->exists() : false;

            $formatted = [];
            foreach ($rawMessages as $m) {
                $senderId = (int) $m->sender_id;
                $carbonDate = \Carbon\Carbon::parse($m->created_at)->timezone('Asia/Kolkata');
                $formatted[] = [
                    'id' => (int) $m->id,
                    'body' => $m->body,
                    'attachment_url' => $m->attachment_url ?? null,
                    'attachment_type' => $m->attachment_type ?? null,
                    'reply_to_id' => !empty($m->reply_to_id) ? (int)$m->reply_to_id : null,
                    'reply_to_body' => $m->reply_to_body ?? null,
                    'reply_to_sender_name' => $m->reply_to_sender_name ?? null,
                    'sender_id' => $senderId,
                    'is_mine' => ($senderId === $userId),
                    'is_read' => (bool) $m->is_read,
                    'is_edited' => !empty($m->is_edited),
                    'edited_at' => $m->edited_at ?? null,
                    'reactions' => !empty($m->reactions_json) ? (json_decode($m->reactions_json, true) ?: []) : [],
                    'created_at' => $carbonDate->toIso8601String(),
                    'time_formatted' => $carbonDate->format('g:i A'),
                    'date_header' => $carbonDate->format('M j, Y'),
                ];
            }

            $recipientInfo = $this->getChatUserInfo($recipientId);
            $isTyping = (bool) \Illuminate\Support\Facades\Cache::has("chat_typing_{$conversationId}_{$recipientId}");
            if (!$isTyping) {
                $typingFile = sys_get_temp_dir() . "/k71_typing_{$conversationId}_{$recipientId}";
                if (file_exists($typingFile) && (time() - (int)@file_get_contents($typingFile)) < 6) {
                    $isTyping = true;
                }
            }

            $convData = [
                'id' => $conversationId,
                'status' => $conv->status ?? 'accepted',
                'requested_by' => $conv->requested_by ? (int)$conv->requested_by : null,
                'last_message_at' => $conv->last_message_at,
                'is_incoming_request' => (($conv->status ?? 'accepted') === 'pending' && (int)($conv->requested_by ?? 0) !== $userId),
            ];

            return response()->json([
                'success' => true,
                'has_more' => $hasMore,
                'conversation' => $convData,
                'recipient' => $recipientInfo,
                'is_typing' => $isTyping,
                'messages' => $formatted,
                'data' => [
                    'has_more' => $hasMore,
                    'conversation' => $convData,
                    'recipient' => $recipientInfo,
                    'is_typing' => $isTyping,
                    'messages' => $formatted
                ]
            ])->header('Cache-Control', 'private, no-store');
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('apiGetMessages error: ' . $e->getMessage());
            return response()->json([
                'success' => true,
                'has_more' => false,
                'conversation' => ['id' => $conversationId],
                'recipient' => null,
                'is_typing' => false,
                'messages' => [],
                'data' => [
                    'has_more' => false,
                    'conversation' => ['id' => $conversationId],
                    'recipient' => null,
                    'is_typing' => false,
                    'messages' => []
                ]
            ]);
        }
    }

    /**
     * API: Send a message in a conversation.
     */
    public function apiSendMessage(Request $request)
    {
        $userId = $this->resolveChatUserId();
        if (!$userId) {
            return response()->json(['success' => false, 'error' => 'Unauthorized. Please log in to access messages.'], 401);
        }

        $conversationId = (int) ($request->input('conversation_id') ?: $request->json('conversation_id', 0));
        $recipientId = (int) ($request->input('recipient_id') ?: $request->json('recipient_id', 0));
        $rawBody = $request->input('message') ?: ($request->input('body') ?: ($request->json('message') ?: $request->json('body', '')));
        $cleanBody = htmlspecialchars(trim((string)$rawBody), ENT_QUOTES, 'UTF-8');

        if ($conversationId <= 0 && $recipientId > 0 && $recipientId !== $userId && $cleanBody !== '') {
            self::ensureChatSchema();
            $u1 = min($userId, $recipientId);
            $u2 = max($userId, $recipientId);
            $existingConv = \Illuminate\Support\Facades\DB::table('chat_conversations')
                ->where('user_one_id', $u1)
                ->where('user_two_id', $u2)
                ->first();
            if ($existingConv) {
                $conversationId = (int) $existingConv->id;
            } else {
                $recipientValid = \App\Models\User::query()
                    ->where('id', $recipientId)
                    ->whereNull('deleted_at')
                    ->where(function ($q) {
                        $q->where('is_blocked', false)->orWhereNull('is_blocked');
                    })
                    ->exists();
                if ($recipientValid) {
                    $conversationId = (int) \Illuminate\Support\Facades\DB::table('chat_conversations')->insertGetId([
                        'user_one_id' => $u1,
                        'user_two_id' => $u2,
                        'status' => 'accepted',
                        'requested_by' => $userId,
                        'last_message_at' => now()->toDateTimeString(),
                    ]);
                }
            }
        }

        if ($conversationId <= 0 || $cleanBody === '') {
            return response()->json(['success' => false, 'error' => 'Invalid conversation or message body.'], 400);
        }

        self::ensureChatSchema();

        try {
            $conv = \Illuminate\Support\Facades\DB::table('chat_conversations')
                ->where('id', $conversationId)
                ->where(function($q) use ($userId) {
                    $q->where('user_one_id', $userId)->orWhere('user_two_id', $userId);
                })
                ->first();

            if (!$conv) {
                return response()->json(['success' => false, 'error' => 'Conversation not found or access denied.'], 404);
            }

            if ($lockResponse = $this->guardLockedConversation($request, $userId, $conversationId)) {
                return $lockResponse;
            }

            if (($conv->status ?? 'accepted') === 'declined') {
                return response()->json(['success' => false, 'error' => 'This message request was declined.'], 403);
            }

            $rawReplyToId = (int) ($request->input('reply_to_id') ?: $request->json('reply_to_id', 0));
            $replyToId = null;
            $replyToBody = null;
            $replyToSender = null;
            if ($rawReplyToId > 0) {
                $targetReply = \Illuminate\Support\Facades\DB::table('chat_messages')
                    ->where('id', $rawReplyToId)
                    ->where('conversation_id', $conversationId)
                    ->first();
                if ($targetReply) {
                    $replyToId = (int) $targetReply->id;
                    $replyToBody = $targetReply->body;
                    $replyUser = $this->getChatUserInfo((int) $targetReply->sender_id);
                    $replyToSender = $replyUser['raw_name'] ?? 'Member';
                }
            }

            $now = now()->toDateTimeString();
            $carbonNow = \Carbon\Carbon::now('Asia/Kolkata');

            $insertData = [
                'conversation_id' => $conversationId,
                'sender_id' => $userId,
                'body' => $cleanBody,
                'is_read' => 0,
                'created_at' => $now,
            ];

            if ($replyToId) {
                $insertData['reply_to_id'] = (int) $replyToId;
                $insertData['reply_to_body'] = Str::limit((string) $replyToBody, 200);
                $insertData['reply_to_sender_name'] = $replyToSender;
            }

            try {
                $messageId = \Illuminate\Support\Facades\DB::table('chat_messages')->insertGetId($insertData);
            } catch (\Throwable $colErr) {
                $baseInsert = [
                    'conversation_id' => $conversationId,
                    'sender_id' => $userId,
                    'body' => $cleanBody,
                    'is_read' => 0,
                    'created_at' => $now,
                ];
                $messageId = \Illuminate\Support\Facades\DB::table('chat_messages')->insertGetId($baseInsert);
            }

            // Preserve 'pending' if original requester sends another message; auto-accept only if recipient replies
            $newConvStatus = ($conv->status ?? 'accepted');
            if ($newConvStatus === 'pending' && (int) ($conv->requested_by ?? 0) !== $userId) {
                $newConvStatus = 'accepted';
            }

            $convUpdate = ['last_message_at' => $now, 'status' => $newConvStatus];
            if (Schema::hasColumn('chat_conversations', 'user_one_hidden_at')) {
                $convUpdate['user_one_hidden_at'] = null;
                $convUpdate['user_two_hidden_at'] = null;
            }
            \Illuminate\Support\Facades\DB::table('chat_conversations')
                ->where('id', $conversationId)
                ->update($convUpdate);

            $msgPayload = [
                'id' => (int) $messageId,
                'conversation_id' => $conversationId,
                'body' => $cleanBody,
                'reply_to_id' => $replyToId ? (int)$replyToId : null,
                'reply_to_body' => $replyToBody,
                'reply_to_sender_name' => $replyToSender,
                'sender_id' => $userId,
                'is_mine' => true,
                'is_read' => false,
                'created_at' => $carbonNow->toIso8601String(),
                'time_formatted' => $carbonNow->format('g:i A')
            ];

            return response()->json([
                'success' => true,
                'data' => $msgPayload,
                'message' => $msgPayload,
                'conversation_status' => $newConvStatus
            ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('apiSendMessage error: ' . $e->getMessage());
            return response()->json(['success' => false, 'error' => 'Could not send message. Please try again.'], 500);
        }
    }

    /**
     * API: Search users or start conversation (POST action=start_or_find).
     */
    public function apiSearchUsers(Request $request)
    {
        $userId = $this->resolveChatUserId();
        if (!$userId) {
            return response()->json(['success' => false, 'error' => 'Unauthorized. Please log in to access messages.'], 401);
        }

        $this->ensureChatSchema();

        // 1. Handle POST start_or_find
        if ($request->isMethod('post')) {
            $targetUserId = (int) ($request->input('target_user_id') ?: $request->json('target_user_id', 0));
            if ($targetUserId <= 0 || $targetUserId === $userId) {
                return response()->json(['success' => false, 'error' => 'Invalid target user ID.'], 400);
            }

            $targetUser = \App\Models\User::query()
                ->where('id', $targetUserId)
                ->whereNull('deleted_at')
                ->where(function ($q) {
                    $q->where('is_blocked', false)->orWhereNull('is_blocked');
                })
                ->first(['id']);
            if (!$targetUser) {
                return response()->json(['success' => false, 'error' => 'Target user account is unavailable.'], 404);
            }

            try {
                $existing = \Illuminate\Support\Facades\DB::table('chat_conversations')
                    ->where(function($q) use ($userId, $targetUserId) {
                        $q->where('user_one_id', $userId)->where('user_two_id', $targetUserId);
                    })
                    ->orWhere(function($q) use ($userId, $targetUserId) {
                        $q->where('user_one_id', $targetUserId)->where('user_two_id', $userId);
                    })
                    ->first();

                if ($existing) {
                    if (Schema::hasColumn('chat_conversations', 'user_one_hidden_at')) {
                        if ((int)$existing->user_one_id === (int)$userId && !empty($existing->user_one_hidden_at)) {
                            \Illuminate\Support\Facades\DB::table('chat_conversations')->where('id', $existing->id)->update(['user_one_hidden_at' => null]);
                        } elseif ((int)$existing->user_two_id === (int)$userId && !empty($existing->user_two_hidden_at)) {
                            \Illuminate\Support\Facades\DB::table('chat_conversations')->where('id', $existing->id)->update(['user_two_hidden_at' => null]);
                        }
                    }

                    return response()->json([
                        'success' => true,
                        'conversation_id' => (int) $existing->id,
                        'status' => $existing->status ?? 'accepted',
                        'is_new' => false
                    ]);
                }

                $userOne = min($userId, $targetUserId);
                $userTwo = max($userId, $targetUserId);
                $now = now()->toDateTimeString();

                try {
                    $newId = \Illuminate\Support\Facades\DB::table('chat_conversations')->insertGetId([
                        'user_one_id' => $userOne,
                        'user_two_id' => $userTwo,
                        'status' => 'accepted',
                        'requested_by' => $userId,
                        'last_message_at' => $now,
                    ]);
                } catch (\Throwable $dupErr) {
                    $existing = \Illuminate\Support\Facades\DB::table('chat_conversations')
                        ->where('user_one_id', $userOne)
                        ->where('user_two_id', $userTwo)
                        ->first();
                    if ($existing) {
                        return response()->json([
                            'success' => true,
                            'conversation_id' => (int) $existing->id,
                            'status' => $existing->status ?? 'accepted',
                            'is_new' => false
                        ]);
                    }
                    throw $dupErr;
                }

                return response()->json([
                    'success' => true,
                    'conversation_id' => (int) $newId,
                    'status' => 'accepted',
                    'requested_by' => $userId,
                    'is_new' => true
                ]);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::error('apiSearchUsers start error: ' . $e->getMessage());
                return response()->json(['success' => false, 'error' => 'Could not initiate chat. Please try again.'], 500);
            }
        }

        // 2. Handle GET user search
        $rawQuery = trim((string) $request->input('q', ''));
        $query = ltrim($rawQuery, '@');
        if (mb_strlen($query) < 1) {
            return response()->json(['success' => true, 'data' => []]);
        }

        try {
            $tokens = array_values(array_filter(preg_split('/\s+/', $query) ?: []));
            $matchedQuery = DB::table('users')
                ->leftJoin('vendors', 'vendors.user_id', '=', 'users.id')
                ->where('users.id', '!=', $userId)
                ->whereNull('users.deleted_at')
                ->where(function ($q) {
                    $q->where('users.is_blocked', false)->orWhereNull('users.is_blocked');
                });

            if (filter_var($query, FILTER_VALIDATE_EMAIL)) {
                $matchedQuery->where('users.email', $query);
            } else {
                foreach ($tokens as $tok) {
                    $like = '%' . $tok . '%';
                    $matchedQuery->where(function ($q) use ($like) {
                        $q->where('users.username', 'like', $like)
                          ->orWhere('users.first_name', 'like', $like)
                          ->orWhere('users.last_name', 'like', $like)
                          ->orWhere('users.email', 'like', $like)
                          ->orWhere('users.phone', 'like', $like)
                          ->orWhere('vendors.shop_name', 'like', $like)
                          ->orWhere('vendors.slug', 'like', $like)
                          ->orWhere('vendors.contact_person', 'like', $like);
                    });
                }
            }

            $matched = $matchedQuery
                ->limit(30)
                ->get([
                    'users.id',
                    'users.username',
                    'users.first_name',
                    'users.last_name',
                    'users.avatar',
                    'vendors.shop_name'
                ]);

            $results = [];
            $seenUserIds = [];
            foreach ($matched as $u) {
                $targetId = (int) $u->id;
                if (isset($seenUserIds[$targetId])) {
                    continue;
                }
                $seenUserIds[$targetId] = true;

                $personName = trim(($u->first_name ?? '') . ' ' . ($u->last_name ?? ''));
                if ($personName === '') $personName = $u->username ?? ('User #' . $targetId);
                $displayName = $personName;
                if (!empty($u->shop_name)) {
                    $displayName = $u->shop_name . ' (' . $personName . ')';
                }

                $existingConv = DB::table('chat_conversations')
                    ->where(function($q) use ($userId, $targetId) {
                        $q->where('user_one_id', $userId)->where('user_two_id', $targetId);
                    })
                    ->orWhere(function($q) use ($userId, $targetId) {
                        $q->where('user_one_id', $targetId)->where('user_two_id', $userId);
                    })
                    ->first(['id']);

                $results[] = [
                    'id' => $targetId,
                    'username' => $u->username ?? ('user_' . $targetId),
                    'name' => $displayName,
                    'shop_name' => $u->shop_name ?? null,
                    'profile_pic' => $this->formatChatAvatar($u->avatar, $displayName),
                    'conversation_id' => $existingConv ? (int)$existingConv->id : null,
                    'follow_status' => 'accepted'
                ];
            }

            return response()->json(['success' => true, 'data' => $results]);
        } catch (\Throwable $e) {
            Log::error('apiSearchUsers query error: ' . $e->getMessage());
            return response()->json(['success' => true, 'data' => []]);
        }
    }

    /**
     * API: Edit an existing chat message owned by the authenticated user.
     */
    public function apiEditMessage(Request $request)
    {
        $userId = $this->resolveChatUserId();
        if (!$userId) {
            return response()->json(['success' => false, 'error' => 'Unauthorized. Please log in to edit messages.'], 401);
        }

        $messageId = (int) ($request->input('message_id') ?: $request->json('message_id', 0));
        $rawBody = $request->input('new_body') ?: ($request->input('body') ?: ($request->json('new_body') ?: $request->json('body', '')));
        $cleanBody = htmlspecialchars(trim((string) $rawBody), ENT_QUOTES, 'UTF-8');

        if ($messageId <= 0 || $cleanBody === '') {
            return response()->json(['success' => false, 'error' => 'Message ID and new body text are required.'], 400);
        }

        self::ensureChatSchema();

        $msg = \Illuminate\Support\Facades\DB::table('chat_messages')
            ->where('id', $messageId)
            ->first();

        if (!$msg) {
            return response()->json(['success' => false, 'error' => 'Message not found.'], 404);
        }

        if ((int) $msg->sender_id !== (int) $userId) {
            return response()->json(['success' => false, 'error' => 'You can only edit your own messages.'], 403);
        }

        if ($lockResponse = $this->guardLockedConversation($request, $userId, (int) $msg->conversation_id)) {
            return $lockResponse;
        }

        $now = now()->toDateTimeString();
        $updatePayload = ['body' => $cleanBody];
        if (Schema::hasColumn('chat_messages', 'is_edited')) {
            $updatePayload['is_edited'] = 1;
        }
        if (Schema::hasColumn('chat_messages', 'edited_at')) {
            $updatePayload['edited_at'] = $now;
        }

        \Illuminate\Support\Facades\DB::table('chat_messages')
            ->where('id', $messageId)
            ->update($updatePayload);

        return response()->json([
            'success' => true,
            'message_id' => $messageId,
            'conversation_id' => (int) $msg->conversation_id,
            'new_body' => $cleanBody,
            'is_edited' => true,
            'edited_at' => $now,
        ]);
    }

    /**
     * API: Lightweight unread message counter for nav badges.
     */
    public function apiGetUnreadCount(Request $request)
    {
        $userId = $this->resolveChatUserId();
        if (!$userId) {
            return response()->json([
                'success' => true,
                'unread' => 0,
                'chat_unread' => 0,
                'legacy_unread' => 0,
                'authenticated' => false,
            ]);
        }

        self::ensureChatSchema();

        $chatUnread = (int) \Illuminate\Support\Facades\DB::table('chat_messages as m')
            ->join('chat_conversations as c', 'm.conversation_id', '=', 'c.id')
            ->where(function ($q) use ($userId) {
                $q->where('c.user_one_id', $userId)->orWhere('c.user_two_id', $userId);
            })
            ->where('m.sender_id', '!=', $userId)
            ->where('m.is_read', 0)
            ->count();

        return response()->json([
            'success' => true,
            'unread' => $chatUnread,
            'chat_unread' => $chatUnread,
            'legacy_unread' => 0,
            'authenticated' => true,
            'user_id' => $userId,
        ]);
    }

    /**
     * API: Handle incoming chat request decision (accept or decline).
     */
    public function apiRequestAction(Request $request)
    {
        $userId = $this->resolveChatUserId();
        if (!$userId) {
            return response()->json(['success' => false, 'error' => 'Unauthorized. Please log in to access messages.'], 401);
        }

        $conversationId = (int) ($request->input('conversation_id') ?: $request->json('conversation_id', 0));
        $action = trim((string) ($request->input('action') ?: $request->json('action', '')));

        if ($conversationId <= 0 || !in_array($action, ['accept', 'decline'], true)) {
            return response()->json(['success' => false, 'error' => 'Invalid request action or conversation ID.'], 400);
        }

        $this->ensureChatSchema();

        $conv = \Illuminate\Support\Facades\DB::table('chat_conversations')
            ->where('id', $conversationId)
            ->where(function ($q) use ($userId) {
                $q->where('user_one_id', $userId)->orWhere('user_two_id', $userId);
            })
            ->first();

        if (!$conv) {
            return response()->json(['success' => false, 'error' => 'Conversation not found or access denied.'], 404);
        }

        if ($action === 'accept' && ($conv->status ?? 'accepted') === 'pending' && (int) ($conv->requested_by ?? 0) === $userId) {
            return response()->json(['success' => false, 'error' => 'Only the recipient can accept a pending message request.'], 403);
        }

        $status = $action === 'accept' ? 'accepted' : 'declined';
        \Illuminate\Support\Facades\DB::table('chat_conversations')
            ->where('id', $conversationId)
            ->update(['status' => $status]);

        return response()->json([
            'success' => true,
            'action' => $action,
            'conversation_id' => $conversationId,
            'status' => $status,
        ]);
    }

    /**
     * API: Follow actions (accept, decline, unfollow, follow).
     */
    public function apiFollowActions(Request $request)
    {
        $userId = $this->resolveChatUserId();
        if (!$userId) {
            return response()->json(['success' => false, 'error' => 'Unauthorized. Please log in to access messages.'], 401);
        }

        $targetId = (int) ($request->input('target_id') ?: $request->json('target_id', 0));
        $conversationId = (int) ($request->input('conversation_id') ?: $request->json('conversation_id', 0));
        $action = trim((string)($request->input('action') ?: $request->json('action', '')));

        $this->ensureChatSchema();

        try {
            if ($conversationId > 0 && in_array($action, ['accept', 'decline'], true)) {
                $conv = \Illuminate\Support\Facades\DB::table('chat_conversations')
                    ->where('id', $conversationId)
                    ->where(function ($q) use ($userId) {
                        $q->where('user_one_id', $userId)->orWhere('user_two_id', $userId);
                    })
                    ->first();

                if (!$conv) {
                    return response()->json(['success' => false, 'error' => 'Conversation not found or access denied.'], 404);
                }

                if ($action === 'accept' && ($conv->status ?? 'accepted') === 'pending' && (int) ($conv->requested_by ?? 0) === $userId) {
                    return response()->json(['success' => false, 'error' => 'Only the recipient can accept a pending message request.'], 403);
                }

                $status = ($action === 'accept') ? 'accepted' : 'declined';
                \Illuminate\Support\Facades\DB::table('chat_conversations')
                    ->where('id', $conversationId)
                    ->update(['status' => $status]);

                return response()->json([
                    'success' => true,
                    'action' => $action,
                    'conversation_id' => $conversationId,
                    'status' => $status
                ]);
            }

            if ($targetId <= 0 || $targetId === $userId) {
                return response()->json(['success' => false, 'error' => 'Invalid target user ID.'], 400);
            }

            if ($action === 'accept' || $action === 'decline') {
                $conv = \Illuminate\Support\Facades\DB::table('chat_conversations')
                    ->where(function($q) use ($userId, $targetId) {
                        $q->where('user_one_id', $userId)->where('user_two_id', $targetId);
                    })
                    ->orWhere(function($q) use ($userId, $targetId) {
                        $q->where('user_one_id', $targetId)->where('user_two_id', $userId);
                    })
                    ->first();

                if ($conv && $action === 'accept' && ($conv->status ?? 'accepted') === 'pending' && (int) ($conv->requested_by ?? 0) === $userId) {
                    return response()->json(['success' => false, 'error' => 'Only the recipient can accept a pending message request.'], 403);
                }

                $status = ($action === 'accept') ? 'accepted' : 'declined';
                if ($conv) {
                    \Illuminate\Support\Facades\DB::table('chat_conversations')
                        ->where('id', $conv->id)
                        ->update(['status' => $status]);
                }

                return response()->json(['success' => true, 'action' => $action, 'target_id' => $targetId, 'status' => $status]);
            }

            return response()->json(['success' => true, 'action' => $action, 'target_id' => $targetId, 'status' => 'accepted']);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('apiFollowActions error: ' . $e->getMessage());
            return response()->json(['success' => false, 'error' => 'Could not update conversation state.'], 500);
        }
    }

    /**
     * API: Broadcast typing indicator (Instagram-style).
     */
    public function apiTyping(Request $request)
    {
        $userId = $this->resolveChatUserId();
        if (!$userId) {
            return response()->json(['success' => false, 'error' => 'Unauthorized'], 401);
        }

        $conversationId = (int) ($request->input('conversation_id') ?: $request->json('conversation_id', 0));
        if ($conversationId > 0) {
            $typingFile = sys_get_temp_dir() . "/k71_typing_{$conversationId}_{$userId}";
            if ($request->input('stop') || $request->json('stop')) {
                \Illuminate\Support\Facades\Cache::forget("chat_typing_{$conversationId}_{$userId}");
                @unlink($typingFile);
            } else {
                \Illuminate\Support\Facades\Cache::put("chat_typing_{$conversationId}_{$userId}", time(), now()->addSeconds(8));
                @file_put_contents($typingFile, time());
            }
        }

        return response()->json(['success' => true]);
    }

    /**
     * API: Unsend a message (Instagram unsend feature).
     */
    public function apiUnsendMessage(Request $request)
    {
        $userId = $this->resolveChatUserId();
        if (!$userId) {
            return response()->json(['success' => false, 'error' => 'Unauthorized'], 401);
        }

        $messageId = (int) ($request->input('message_id') ?: $request->json('message_id', 0));
        if ($messageId <= 0) {
            return response()->json(['success' => false, 'error' => 'Invalid message ID.'], 400);
        }

        $msg = \Illuminate\Support\Facades\DB::table('chat_messages')
            ->where('id', $messageId)
            ->where('sender_id', $userId)
            ->first();

        if (!$msg) {
            return response()->json(['success' => false, 'error' => 'Message not found or you cannot unsend this message.'], 403);
        }

        if ($lockResponse = $this->guardLockedConversation($request, $userId, (int) $msg->conversation_id)) {
            return $lockResponse;
        }

        \Illuminate\Support\Facades\DB::table('chat_messages')->where('id', $messageId)->delete();

        // Update conversation last_message_at if needed
        $latest = \Illuminate\Support\Facades\DB::table('chat_messages')
            ->where('conversation_id', $msg->conversation_id)
            ->latest('id')
            ->first();
        if ($latest) {
            \Illuminate\Support\Facades\DB::table('chat_conversations')
                ->where('id', $msg->conversation_id)
                ->update(['last_message_at' => $latest->created_at]);
        }

        return response()->json([
            'success' => true,
            'message_id' => $messageId,
            'conversation_id' => (int) $msg->conversation_id
        ]);
    }

    /**
     * API: Delete entire conversation (Long-press / touch action).
     */
    public function apiDeleteConversation(Request $request)
    {
        $userId = $this->resolveChatUserId();
        if (!$userId) {
            return response()->json(['success' => false, 'error' => 'Unauthorized'], 401);
        }

        $conversationId = (int) ($request->input('conversation_id') ?: $request->json('conversation_id', 0));
        if ($conversationId <= 0) {
            return response()->json(['success' => false, 'error' => 'Invalid conversation ID.'], 400);
        }

        $conv = \Illuminate\Support\Facades\DB::table('chat_conversations')
            ->where('id', $conversationId)
            ->where(function($q) use ($userId) {
                $q->where('user_one_id', $userId)->orWhere('user_two_id', $userId);
            })
            ->first();

        if (!$conv) {
            return response()->json(['success' => false, 'error' => 'Conversation not found or access denied.'], 404);
        }

        self::ensureChatSchema();

        $updateData = [];
        $now = now()->toDateTimeString();

        if (Schema::hasColumn('chat_conversations', 'user_one_hidden_at')) {
            if ((int)$conv->user_one_id === (int)$userId) {
                $updateData['user_one_hidden_at'] = $now;
            }
            if ((int)$conv->user_two_id === (int)$userId) {
                $updateData['user_two_hidden_at'] = $now;
            }
        }

        if (!empty($updateData)) {
            \Illuminate\Support\Facades\DB::table('chat_conversations')
                ->where('id', $conversationId)
                ->update($updateData);
        }

        return response()->json([
            'success' => true,
            'action' => 'hidden',
            'conversation_id' => $conversationId,
            'message' => 'Conversation hidden from your list.'
        ]);
    }

    /**
     * API: Upload Photo / Attachment in chat (Instagram browser feature).
     */
    public function apiUploadPhoto(Request $request)
    {
        $userId = $this->resolveChatUserId();
        if (!$userId) {
            return response()->json(['success' => false, 'error' => 'Unauthorized. Please log in.'], 401);
        }

        $conversationId = (int) $request->input('conversation_id');
        if ($conversationId <= 0) {
            return response()->json(['success' => false, 'error' => 'Invalid conversation.'], 400);
        }

        $this->ensureChatSchema();

        $conv = \Illuminate\Support\Facades\DB::table('chat_conversations')
            ->where('id', $conversationId)
            ->where(function($q) use ($userId) {
                $q->where('user_one_id', $userId)->orWhere('user_two_id', $userId);
            })
            ->first();

        if (!$conv) {
            return response()->json(['success' => false, 'error' => 'Conversation not found or access denied.'], 404);
        }

        if (($conv->status ?? 'accepted') === 'declined') {
            return response()->json(['success' => false, 'error' => 'This message request was declined.'], 403);
        }

        if ($lockResponse = $this->guardLockedConversation($request, $userId, $conversationId)) {
            return $lockResponse;
        }

        if (!$request->hasFile('photo')) {
            return response()->json(['success' => false, 'error' => 'No photo uploaded.'], 400);
        }

        $file = $request->file('photo');
        if (!$file->isValid()) {
            return response()->json(['success' => false, 'error' => 'Uploaded photo is invalid.'], 400);
        }

        $mimeMap = [
            'image/jpeg' => 'jpg',
            'image/jpg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'image/gif' => 'gif',
            'image/avif' => 'avif',
        ];
        $mime = (string) $file->getMimeType();
        if (!isset($mimeMap[$mime])) {
            return response()->json(['success' => false, 'error' => 'Only JPG, PNG, WEBP, GIF, or AVIF images are supported.'], 400);
        }

        if ($file->getSize() > 10 * 1024 * 1024) {
            return response()->json(['success' => false, 'error' => 'Photo size exceeds maximum limit of 10MB.'], 400);
        }

        $ext = $mimeMap[$mime];
        $fileName = 'chat_' . $userId . '_' . time() . '_' . \Illuminate\Support\Str::random(8) . '.' . $ext;

        $targetDir = public_path('storage/chat_attachments');
        if (!file_exists($targetDir)) {
            @mkdir($targetDir, 0755, true);
        }

        $file->move($targetDir, $fileName);
        $attachmentUrl = asset('storage/chat_attachments/' . $fileName);

        $caption = htmlspecialchars(trim((string)$request->input('caption', '')), ENT_QUOTES, 'UTF-8');
        $body = $caption !== '' ? $caption : '📷 Photo';
        $now = now()->toDateTimeString();

        $messageId = \Illuminate\Support\Facades\DB::table('chat_messages')->insertGetId([
            'conversation_id' => $conversationId,
            'sender_id' => $userId,
            'body' => $body,
            'attachment_url' => $attachmentUrl,
            'attachment_type' => 'image',
            'is_read' => 0,
            'created_at' => $now,
        ]);

        $newConvStatus = ($conv->status ?? 'accepted');
        if ($newConvStatus === 'pending' && (int) ($conv->requested_by ?? 0) !== $userId) {
            $newConvStatus = 'accepted';
        }
        $convUpdate = ['last_message_at' => $now, 'status' => $newConvStatus];
        if (Schema::hasColumn('chat_conversations', 'user_one_hidden_at')) {
            $convUpdate['user_one_hidden_at'] = null;
            $convUpdate['user_two_hidden_at'] = null;
        }
        \Illuminate\Support\Facades\DB::table('chat_conversations')
            ->where('id', $conversationId)
            ->update($convUpdate);

        $msgPayload = [
            'id' => (int) $messageId,
            'conversation_id' => $conversationId,
            'body' => $body,
            'attachment_url' => $attachmentUrl,
            'attachment_type' => 'image',
            'sender_id' => $userId,
            'is_mine' => true,
            'is_read' => false,
            'created_at' => $now,
            'time_formatted' => date('g:i A', strtotime($now))
        ];

        return response()->json([
            'success' => true,
            'data' => $msgPayload,
            'message' => $msgPayload,
            'conversation_status' => $newConvStatus
        ]);
    }

    /**
     * API: Upload Video Attachment in chat (with instant inline video player).
     */
    public function apiUploadVideo(Request $request)
    {
        $userId = $this->resolveChatUserId();
        if (!$userId) {
            return response()->json(['success' => false, 'error' => 'Unauthorized. Please log in.'], 401);
        }

        $conversationId = (int) $request->input('conversation_id');
        if ($conversationId <= 0) {
            return response()->json(['success' => false, 'error' => 'Invalid conversation.'], 400);
        }

        $this->ensureChatSchema();

        $conv = \Illuminate\Support\Facades\DB::table('chat_conversations')
            ->where('id', $conversationId)
            ->where(function($q) use ($userId) {
                $q->where('user_one_id', $userId)->orWhere('user_two_id', $userId);
            })
            ->first();

        if (!$conv) {
            return response()->json(['success' => false, 'error' => 'Conversation not found or access denied.'], 404);
        }

        if (($conv->status ?? 'accepted') === 'declined') {
            return response()->json(['success' => false, 'error' => 'This message request was declined.'], 403);
        }

        if ($lockResponse = $this->guardLockedConversation($request, $userId, $conversationId)) {
            return $lockResponse;
        }

        if (!$request->hasFile('video')) {
            return response()->json(['success' => false, 'error' => 'No video uploaded.'], 400);
        }

        $file = $request->file('video');
        if (!$file->isValid()) {
            return response()->json(['success' => false, 'error' => 'Uploaded video is invalid.'], 400);
        }

        $videoMimeMap = [
            'video/mp4' => 'mp4',
            'video/webm' => 'webm',
            'video/ogg' => 'ogg',
            'video/quicktime' => 'mov',
            'video/x-msvideo' => 'avi',
            'video/3gpp' => '3gp',
            'video/x-matroska' => 'mkv',
            'video/x-m4v' => 'm4v',
        ];
        $mime = (string) $file->getMimeType();

        if (!isset($videoMimeMap[$mime])) {
            return response()->json(['success' => false, 'error' => 'Only MP4, WebM, MOV, and standard video formats are supported.'], 400);
        }

        if ($file->getSize() > 60 * 1024 * 1024) {
            return response()->json(['success' => false, 'error' => 'Video size exceeds maximum limit of 60MB.'], 400);
        }

        $ext = $videoMimeMap[$mime];
        $fileName = 'chat_video_' . $userId . '_' . time() . '_' . \Illuminate\Support\Str::random(8) . '.' . $ext;

        $targetDir = public_path('storage/chat_videos');
        if (!file_exists($targetDir)) {
            @mkdir($targetDir, 0755, true);
        }

        $file->move($targetDir, $fileName);
        $attachmentUrl = asset('storage/chat_videos/' . $fileName);

        $caption = htmlspecialchars(trim((string)$request->input('caption', '')), ENT_QUOTES, 'UTF-8');
        $body = $caption !== '' ? $caption : '🎥 Video';
        $now = now()->toDateTimeString();

        $messageId = \Illuminate\Support\Facades\DB::table('chat_messages')->insertGetId([
            'conversation_id' => $conversationId,
            'sender_id' => $userId,
            'body' => $body,
            'attachment_url' => $attachmentUrl,
            'attachment_type' => 'video',
            'is_read' => 0,
            'created_at' => $now,
        ]);

        $newConvStatus = ($conv->status ?? 'accepted');
        if ($newConvStatus === 'pending' && (int) ($conv->requested_by ?? 0) !== $userId) {
            $newConvStatus = 'accepted';
        }
        $convUpdate = ['last_message_at' => $now, 'status' => $newConvStatus];
        if (Schema::hasColumn('chat_conversations', 'user_one_hidden_at')) {
            $convUpdate['user_one_hidden_at'] = null;
            $convUpdate['user_two_hidden_at'] = null;
        }
        \Illuminate\Support\Facades\DB::table('chat_conversations')
            ->where('id', $conversationId)
            ->update($convUpdate);

        $msgPayload = [
            'id' => (int) $messageId,
            'conversation_id' => $conversationId,
            'body' => $body,
            'attachment_url' => $attachmentUrl,
            'attachment_type' => 'video',
            'sender_id' => $userId,
            'is_mine' => true,
            'is_read' => false,
            'created_at' => $now,
            'time_formatted' => date('g:i A', strtotime($now))
        ];

        return response()->json([
            'success' => true,
            'data' => $msgPayload,
            'message' => $msgPayload,
            'conversation_status' => $newConvStatus
        ]);
    }

    /**
     * API: Upload Voice Note / Audio Message (Instagram-style hold-to-speak).
     */
    public function apiUploadVoice(Request $request)
    {
        $userId = $this->resolveChatUserId();
        if (!$userId) {
            return response()->json(['success' => false, 'error' => 'Unauthorized. Please log in.'], 401);
        }

        $conversationId = (int) $request->input('conversation_id');
        if ($conversationId <= 0) {
            return response()->json(['success' => false, 'error' => 'Invalid conversation.'], 400);
        }

        $this->ensureChatSchema();

        $conv = \Illuminate\Support\Facades\DB::table('chat_conversations')
            ->where('id', $conversationId)
            ->where(function($q) use ($userId) {
                $q->where('user_one_id', $userId)->orWhere('user_two_id', $userId);
            })
            ->first();

        if (!$conv) {
            return response()->json(['success' => false, 'error' => 'Conversation not found or access denied.'], 404);
        }

        if (($conv->status ?? 'accepted') === 'declined') {
            return response()->json(['success' => false, 'error' => 'This message request was declined.'], 403);
        }

        if ($lockResponse = $this->guardLockedConversation($request, $userId, $conversationId)) {
            return $lockResponse;
        }

        if (!$request->hasFile('audio') && !$request->hasFile('voice')) {
            return response()->json(['success' => false, 'error' => 'No voice recording received.'], 400);
        }

        $file = $request->file('audio') ?: $request->file('voice');
        if (!$file->isValid()) {
            return response()->json(['success' => false, 'error' => 'Uploaded audio is invalid.'], 400);
        }

        if ($file->getSize() > 25 * 1024 * 1024) {
            return response()->json(['success' => false, 'error' => 'Audio file exceeds limit of 25MB.'], 400);
        }

        $voiceMimeMap = [
            'audio/webm' => 'webm',
            'video/webm' => 'webm',
            'audio/ogg' => 'ogg',
            'application/ogg' => 'ogg',
            'audio/mpeg' => 'mp3',
            'audio/mp3' => 'mp3',
            'audio/wav' => 'wav',
            'audio/x-wav' => 'wav',
            'audio/aac' => 'aac',
            'audio/mp4' => 'm4a',
            'audio/x-m4a' => 'm4a',
        ];
        $voiceMime = (string) $file->getMimeType();
        if (!isset($voiceMimeMap[$voiceMime])) {
            return response()->json(['success' => false, 'error' => 'Only WebM, OGG, MP3, WAV, AAC, or M4A audio recordings are supported.'], 400);
        }
        $ext = $voiceMimeMap[$voiceMime];
        $fileName = 'voice_' . $userId . '_' . time() . '_' . \Illuminate\Support\Str::random(8) . '.' . $ext;

        $targetDir = public_path('storage/chat_voice');
        if (!file_exists($targetDir)) {
            @mkdir($targetDir, 0755, true);
        }

        $file->move($targetDir, $fileName);
        $attachmentUrl = asset('storage/chat_voice/' . $fileName);

        $duration = (int) $request->input('duration', 0);
        $durationFormatted = $duration > 0 ? sprintf('%d:%02d', floor($duration / 60), $duration % 60) : '0:05';
        $body = '🎤 Voice message (' . $durationFormatted . ')';
        $now = now()->toDateTimeString();

        $messageId = \Illuminate\Support\Facades\DB::table('chat_messages')->insertGetId([
            'conversation_id' => $conversationId,
            'sender_id' => $userId,
            'body' => $body,
            'attachment_url' => $attachmentUrl,
            'attachment_type' => 'voice',
            'is_read' => 0,
            'created_at' => $now,
        ]);

        $newConvStatus = ($conv->status ?? 'accepted');
        if ($newConvStatus === 'pending' && (int) ($conv->requested_by ?? 0) !== $userId) {
            $newConvStatus = 'accepted';
        }
        $convUpdate = ['last_message_at' => $now, 'status' => $newConvStatus];
        if (Schema::hasColumn('chat_conversations', 'user_one_hidden_at')) {
            $convUpdate['user_one_hidden_at'] = null;
            $convUpdate['user_two_hidden_at'] = null;
        }
        \Illuminate\Support\Facades\DB::table('chat_conversations')
            ->where('id', $conversationId)
            ->update($convUpdate);

        \Illuminate\Support\Facades\Cache::forget("chat_typing_{$conversationId}_{$userId}");

        $msgPayload = [
            'id' => (int) $messageId,
            'conversation_id' => $conversationId,
            'body' => $body,
            'attachment_url' => $attachmentUrl,
            'attachment_type' => 'voice',
            'sender_id' => $userId,
            'is_mine' => true,
            'is_read' => false,
            'created_at' => $now,
            'time_formatted' => date('g:i A', strtotime($now))
        ];

        return response()->json([
            'success' => true,
            'data' => $msgPayload,
            'message' => $msgPayload,
            'conversation_status' => $newConvStatus
        ]);
    }

    /**
     * API: React to a message with an emoji (Instagram double-tap / emoji picker).
     */
    public function apiReactMessage(Request $request): JsonResponse
    {
        $userId = $this->resolveChatUserId();
        if (!$userId) {
            return response()->json(['success' => false, 'error' => 'Unauthorized.'], 401);
        }

        $validated = $request->validate([
            'message_id' => 'required|integer',
            'emoji' => 'nullable|string|max:16',
        ]);

        $this->ensureChatSchema();

        $message = DB::table('chat_messages')->where('id', $validated['message_id'])->first();
        if (!$message) {
            return response()->json(['success' => false, 'error' => 'Message not found.'], 404);
        }

        $conv = DB::table('chat_conversations')
            ->where('id', $message->conversation_id)
            ->where(function ($q) use ($userId) {
                $q->where('user_one_id', $userId)->orWhere('user_two_id', $userId);
            })
            ->first();

        if (!$conv) {
            return response()->json(['success' => false, 'error' => 'Unauthorized action on this conversation.'], 403);
        }

        if ($lockResponse = $this->guardLockedConversation($request, $userId, (int) $message->conversation_id)) {
            return $lockResponse;
        }

        $reactions = [];
        if (!empty($message->reactions_json)) {
            $decoded = json_decode($message->reactions_json, true);
            if (is_array($decoded)) {
                $reactions = $decoded;
            }
        }

        $emoji = trim((string) ($validated['emoji'] ?? ''));
        $userKey = (string) $userId;

        if ($emoji === '' || (isset($reactions[$userKey]) && $reactions[$userKey] === $emoji)) {
            unset($reactions[$userKey]);
            $action = 'removed';
        } else {
            $reactions[$userKey] = $emoji;
            $action = 'set';
        }

        DB::table('chat_messages')->where('id', $message->id)->update([
            'reactions_json' => !empty($reactions) ? json_encode($reactions) : null,
        ]);

        return response()->json([
            'success' => true,
            'message_id' => $message->id,
            'action' => $action,
            'reactions' => $reactions,
        ]);
    }

    private function guardLockedConversation(Request $request, int $userId, int $conversationId): ?JsonResponse
    {
        $lockService = app(\App\Services\ChatLockService::class);
        if (!$lockService->isLocked($userId, $conversationId)) {
            return null;
        }

        $token = $request->header('X-Chat-Unlock-Token') ?: $request->input('unlock_token');
        if ($lockService->hasValidUnlockToken($userId, $conversationId, is_string($token) ? $token : null)) {
            return null;
        }

        return response()->json([
            'success' => false,
            'locked' => true,
            'conversation_id' => $conversationId,
            'error' => 'This conversation is PIN-locked. Enter your 4-digit PIN to unlock it.',
        ], 423)->header('Cache-Control', 'private, no-store');
    }
}
