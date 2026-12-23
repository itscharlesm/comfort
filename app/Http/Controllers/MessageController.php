<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class MessageController extends Controller
{
    const UNSENT = 'This message was unsent';
    const IMAGE_DIR = 'images/messages/images';
    const IMAGE_PATTERN = '#^(?:images/messages/images|messages)/[a-z0-9]{32}\.(?:jpe?g|png|webp)$#';

    public function main(Request $request)
    {
        $uid = (int) session('usr_id');
        $search = (string) $request->query('search', '');

        // Conversation rail: one row per group with its latest message
        $query = DB::table('message_groups as mg')
            ->join('messages as lm', fn($j) => $j->on('lm.mes_id', '=', DB::raw(
                '(SELECT m2.mes_id FROM messages m2 WHERE m2.mesg_group_id = mg.mesg_group_id ORDER BY m2.mes_date_created DESC LIMIT 1)'
            )))
            ->join('users as s', 's.usr_id', '=', 'lm.mes_created_by')
            ->where('mg.usr_id', $uid)
            ->where('mg.mesg_active', 1)
            ->select(
                'mg.mesg_group_id', 'mg.mesg_group_name', 'mg.mesg_group_image',
                'lm.mes_content', 'lm.mes_image', 'lm.mes_active',
                'lm.mes_date_created as last_message_date',
                DB::raw("CONCAT(s.usr_first_name, ' ', s.usr_last_name) as sender_name"),
                'lm.mes_created_by as sender_id'
            )
            ->orderByDesc('lm.mes_date_created');

        if ($search !== '') {
            $query->where(fn($q) => $q->where('mg.mesg_group_name', 'LIKE', "%$search%")
                ->orWhereExists(fn($sub) => $sub->select(DB::raw(1))
                    ->from('message_groups as mg2')
                    ->join('users as u2', 'u2.usr_id', '=', 'mg2.usr_id')
                    ->whereColumn('mg2.mesg_group_id', 'mg.mesg_group_id')
                    ->where('mg2.mesg_active', 1)
                    ->where(DB::raw("CONCAT(u2.usr_first_name, ' ', u2.usr_last_name)"), 'LIKE', "%$search%")));
        }

        $conversations = $search === ''
            ? $query->paginate(10, ['*'], 'conversations_page')->appends($request->except('conversations_page'))
            : $query->get();
        $items = $search === '' ? collect($conversations->items()) : $conversations;

        $members = DB::table('message_groups as mg')
            ->join('users as u', 'u.usr_id', '=', 'mg.usr_id')
            ->whereIn('mg.mesg_group_id', $items->pluck('mesg_group_id'))
            ->where('mg.mesg_active', 1)
            ->select('mg.mesg_group_id', 'u.usr_id', 'u.usr_first_name', 'u.usr_last_name')
            ->get()
            ->groupBy('mesg_group_id');

        $link = array_filter(['search' => $search, 'conversations_page' => $request->query('conversations_page')]);

        $items = $items->map(function ($c) use ($members, $uid, $link) {
            $m = $members->get($c->mesg_group_id, collect());
            $others = $m->where('usr_id', '!=', $uid);
            $isGroup = $m->count() > 2 || !empty($c->mesg_group_name);
            $isSelf = (int) $c->sender_id === $uid;
            $text = (int) $c->mes_active === 0
                ? self::UNSENT
                : (trim((string) $c->mes_content) !== '' ? $c->mes_content : (!empty($c->mes_image) ? 'Image' : ''));

            return (object) [
                'id' => $c->mesg_group_id,
                'title' => $c->mesg_group_name ?: ($others->map(fn($u) => trim($u->usr_first_name . ' ' . $u->usr_last_name))->filter()->implode(', ') ?: 'Conversation'),
                'preview' => $isSelf ? 'You: ' . $text : ($isGroup ? $c->sender_name . ': ' . $text : $text),
                'is_group' => $isGroup,
                'is_active' => false,
                'last_message_label' => Carbon::parse($c->last_message_date)->format('M j'),
                'avatar_url' => $isGroup
                    ? (!empty($c->mesg_group_image) ? asset('images/messages/group_images/' . $c->mesg_group_image) : null)
                    : asset(getAvatar($others->first()->usr_id ?? $uid)),
                'avatar_icon' => $isGroup ? 'fas fa-users' : 'fas fa-user',
                'link' => url('messages/chat/' . $c->mesg_group_id) . ($link ? '?' . http_build_query($link) : ''),
            ];
        });

        $conversations = $search === '' ? $conversations->setCollection($items) : $items;

        $users = DB::table('users')
            ->where('usr_id', '!=', $uid)
            ->when(session('branch_id') != 1, fn($q) => $q->where('branch_id', session('branch_id'))) // branch 1 = ALL
            ->select('usr_id', 'usr_first_name', 'usr_middle_name', 'usr_last_name')
            ->orderBy('usr_first_name')
            ->get();

        return view('admin.messages.main', compact('conversations', 'users', 'search'));
    }

    public function personal(Request $request, $mesg_group_id)
    {
        $uid = (int) session('usr_id');
        $gid = (int) $mesg_group_id;
        $search = (string) $request->query('search', '');

        // Members + group info in one query (name/image repeat on every row)
        $members = DB::table('message_groups as mg')
            ->join('users as u', 'u.usr_id', '=', 'mg.usr_id')
            ->where('mg.mesg_group_id', $gid)
            ->where('mg.mesg_active', 1)
            ->select('u.usr_id', 'u.usr_first_name', 'u.usr_last_name', 'mg.mesg_group_name', 'mg.mesg_group_image')
            ->get();

        abort_unless($members->contains('usr_id', $uid), 403, 'Unauthorized');

        $group = $members->first();
        $isGroup = $members->count() > 2 || !empty($group->mesg_group_name);

        // Messages (oldest first) with a short-lived signed URL for images
        $messages = DB::table('messages as m')
            ->join('users as u', 'u.usr_id', '=', 'm.mes_created_by')
            ->where('m.mesg_group_id', $gid)
            ->select(
                'm.mes_id', 'm.mes_uuid', 'm.mes_content', 'm.mes_image',
                'm.mes_date_created', 'm.mes_date_modified', 'm.mes_created_by', 'm.mes_active',
                DB::raw("CONCAT(u.usr_first_name, ' ', u.usr_last_name) as sender_name"),
                'u.usr_first_name'
            )
            ->orderBy('m.mes_date_created')
            ->paginate(50, ['*'], 'messages_page')
            ->appends($request->except('messages_page'));

        $messages->getCollection()->transform(function ($m) {
            $m->mes_image_url = null;

            if ((int) $m->mes_active === 1 && is_string($m->mes_image) && preg_match(self::IMAGE_PATTERN, $m->mes_image)) {
                $token = hash_hmac('sha256', $m->mes_id . '|' . $m->mes_image, (string) config('app.key'));

                Cache::put(
                    'message-image:' . $m->mes_id,
                    ['path' => $m->mes_image, 'token_hash' => hash('sha256', $token)],
                    now()->addMinutes(max(1, (int) config('session.lifetime', 120)))
                );

                $m->mes_image_url = route('messages.image', ['mes_id' => (int) $m->mes_id, 'token' => $token], false);
            }

            return $m;
        });

        // Conversation rail (same as main, plus keeps the open chat on top)
        $query = DB::table('message_groups as mg')
            ->join('messages as lm', fn($j) => $j->on('lm.mes_id', '=', DB::raw(
                '(SELECT m2.mes_id FROM messages m2 WHERE m2.mesg_group_id = mg.mesg_group_id ORDER BY m2.mes_date_created DESC LIMIT 1)'
            )))
            ->join('users as s', 's.usr_id', '=', 'lm.mes_created_by')
            ->where('mg.usr_id', $uid)
            ->where('mg.mesg_active', 1)
            ->select(
                'mg.mesg_group_id', 'mg.mesg_group_name', 'mg.mesg_group_image',
                'lm.mes_content', 'lm.mes_image', 'lm.mes_active',
                'lm.mes_date_created as last_message_date',
                DB::raw("CONCAT(s.usr_first_name, ' ', s.usr_last_name) as sender_name"),
                'lm.mes_created_by as sender_id'
            )
            ->orderByDesc('lm.mes_date_created');

        if ($search !== '') {
            $query->where(fn($q) => $q->where('mg.mesg_group_name', 'LIKE', "%$search%")
                ->orWhereExists(fn($sub) => $sub->select(DB::raw(1))
                    ->from('message_groups as mg2')
                    ->join('users as u2', 'u2.usr_id', '=', 'mg2.usr_id')
                    ->whereColumn('mg2.mesg_group_id', 'mg.mesg_group_id')
                    ->where('mg2.mesg_active', 1)
                    ->where(DB::raw("CONCAT(u2.usr_first_name, ' ', u2.usr_last_name)"), 'LIKE', "%$search%")));
        }

        $activeQuery = clone $query; // paginate() modifies the builder, so copy it first

        $conversations = $search === ''
            ? $query->paginate(10, ['*'], 'conversations_page')->appends($request->except('conversations_page'))
            : $query->get();
        $items = $search === '' ? collect($conversations->items()) : $conversations;

        if ($search === '' && !$items->contains('mesg_group_id', $gid) && ($active = $activeQuery->where('mg.mesg_group_id', $gid)->first())) {
            $items = $items->prepend($active)->take($conversations->perPage());
        }

        $railMembers = DB::table('message_groups as mg')
            ->join('users as u', 'u.usr_id', '=', 'mg.usr_id')
            ->whereIn('mg.mesg_group_id', $items->pluck('mesg_group_id'))
            ->where('mg.mesg_active', 1)
            ->select('mg.mesg_group_id', 'u.usr_id', 'u.usr_first_name', 'u.usr_last_name')
            ->get()
            ->groupBy('mesg_group_id');

        $link = array_filter(['search' => $search, 'conversations_page' => $request->query('conversations_page')]);

        $items = $items->map(function ($c) use ($railMembers, $uid, $gid, $link) {
            $m = $railMembers->get($c->mesg_group_id, collect());
            $others = $m->where('usr_id', '!=', $uid);
            $isGroupItem = $m->count() > 2 || !empty($c->mesg_group_name);
            $isSelf = (int) $c->sender_id === $uid;
            $text = (int) $c->mes_active === 0
                ? self::UNSENT
                : (trim((string) $c->mes_content) !== '' ? $c->mes_content : (!empty($c->mes_image) ? 'Image' : ''));

            return (object) [
                'id' => $c->mesg_group_id,
                'title' => $c->mesg_group_name ?: ($others->map(fn($u) => trim($u->usr_first_name . ' ' . $u->usr_last_name))->filter()->implode(', ') ?: 'Conversation'),
                'preview' => $isSelf ? 'You: ' . $text : ($isGroupItem ? $c->sender_name . ': ' . $text : $text),
                'is_group' => $isGroupItem,
                'is_active' => (int) $c->mesg_group_id === $gid,
                'last_message_label' => Carbon::parse($c->last_message_date)->format('M j'),
                'avatar_url' => $isGroupItem
                    ? (!empty($c->mesg_group_image) ? asset('images/messages/group_images/' . $c->mesg_group_image) : null)
                    : asset(getAvatar($others->first()->usr_id ?? $uid)),
                'avatar_icon' => $isGroupItem ? 'fas fa-users' : 'fas fa-user',
                'link' => url('messages/chat/' . $c->mesg_group_id) . ($link ? '?' . http_build_query($link) : ''),
            ];
        });

        $conversations = $search === '' ? $conversations->setCollection($items) : $items;

        $users = DB::table('users')
            ->where('usr_id', '!=', $uid)
            ->when(session('branch_id') != 1, fn($q) => $q->where('branch_id', session('branch_id'))) // branch 1 = ALL
            ->select('usr_id', 'usr_first_name', 'usr_middle_name', 'usr_last_name')
            ->orderBy('usr_first_name')
            ->get();

        // Header info for the open chat
        $others = $members->where('usr_id', '!=', $uid);
        $chatContext = (object) [
            'title' => $group->mesg_group_name ?: ($others->map(fn($u) => trim($u->usr_first_name . ' ' . $u->usr_last_name))->filter()->implode(', ') ?: 'Conversation'),
            'subtitle' => $isGroup ? $members->count() . ' members' : 'Direct conversation',
            'group_name' => $group->mesg_group_name,
            'is_group' => $isGroup,
            'can_rename' => $members->count() > 2,
            'can_update_avatar' => $members->count() > 2,
            'has_group_avatar' => $isGroup && !empty($group->mesg_group_image),
            'avatar_url' => $isGroup
                ? (!empty($group->mesg_group_image) ? asset('images/messages/group_images/' . $group->mesg_group_image) : null)
                : asset(getAvatar($others->first()->usr_id ?? $uid)),
            'avatar_icon' => $isGroup ? 'fas fa-users' : 'fas fa-user',
        ];

        return view('admin.messages.personal', [
            'messages' => $messages,
            'members' => $members,
            'isGroup' => $isGroup,
            'mesg_group_id' => $mesg_group_id,
            'conversations' => $conversations,
            'users' => $users,
            'search' => $search,
            'chatContext' => $chatContext,
        ]);
    }

    public function send(Request $request)
    {
        $request->validate(['mesg_group_id' => 'required|integer']);
        $uid = (int) session('usr_id');

        abort_unless(
            DB::table('message_groups')
                ->where('mesg_group_id', $request->mesg_group_id)
                ->where('usr_id', $uid)
                ->where('mesg_active', 1)
                ->exists(),
            403
        );

        $request->validate([
            'mes_content' => 'nullable|string|max:5000',
            'mes_image' => 'nullable|image|mimes:jpeg,jpg,png,webp|max:8192',
        ]);

        $content = trim((string) $request->input('mes_content'));

        if ($content === '' && !$request->hasFile('mes_image')) {
            throw ValidationException::withMessages(['mes_content' => 'Write a message or attach an image.']);
        }

        // Re-encode and store the image (if any)
        $path = null;

        if ($image = $request->file('mes_image')) {
            $ext = strtolower($image->extension());
            $path = self::IMAGE_DIR . '/' . generateuuid() . '.' . $ext;
            $dir = config('filesystems.disks.public.root') . '/' . self::IMAGE_DIR;
            $full = $dir . '/' . basename($path);
            is_dir($dir) || mkdir($dir, 0755, true);

            $src = imagecreatefromstring(file_get_contents($image->getPathname()));

            if ($src === false) {
                throw new RuntimeException('Unable to process the message image.');
            }

            if ($ext === 'png') {
                imagepalettetotruecolor($src);
                imagealphablending($src, false);
                imagesavealpha($src, true);
            }

            $saved = match ($ext) {
                'png' => imagepng($src, $full, 7),
                'webp' => imagewebp($src, $full, 75),
                default => imagejpeg($src, $full, 75),
            };

            if (!$saved) {
                is_file($full) && unlink($full);

                throw new RuntimeException('Unable to store the message image.');
            }
        }

        try {
            DB::table('messages')->insert([
                'mes_uuid' => generateuuid(),
                'mesg_group_id' => (int) $request->mesg_group_id,
                'mes_content' => $content,
                'mes_image' => $path,
                'mes_date_created' => now(),
                'mes_date_modified' => null,
                'mes_created_by' => $uid,
                'mes_active' => 1,
            ]);
        } catch (Throwable $e) {
            if ($path) {
                Storage::disk('public')->delete($path);
            }

            throw $e;
        }

        return redirect()
            ->to(url('messages/chat/' . $request->mesg_group_id))
            ->with('successMessage', 'Message sent successfully.');
    }

    public function renameGroup(Request $request, $mesg_group_id)
    {
        $uid = (int) session('usr_id');
        $ids = DB::table('message_groups')
            ->where('mesg_group_id', $mesg_group_id)
            ->where('mesg_active', 1)
            ->distinct()
            ->pluck('usr_id');

        abort_unless($ids->contains($uid), 403, 'Unauthorized');
        abort_if($ids->count() <= 2, 403, 'Only group chats can be renamed.');

        $request->merge(['mesg_group_name' => trim((string) $request->input('mesg_group_name', ''))]);
        $data = $request->validate(['mesg_group_name' => 'required|string|max:100']);

        DB::table('message_groups')
            ->where('mesg_group_id', $mesg_group_id)
            ->where('mesg_active', 1)
            ->update(['mesg_group_name' => $data['mesg_group_name']]);

        return redirect()
            ->to(url('messages/chat/' . $mesg_group_id))
            ->with('successMessage', 'Group chat renamed successfully.');
    }

    public function updateGroupAvatar(Request $request, $mesg_group_id)
    {
        $uid = (int) session('usr_id');
        $gid = (int) $mesg_group_id;
        $ids = DB::table('message_groups')
            ->where('mesg_group_id', $gid)
            ->where('mesg_active', 1)
            ->distinct()
            ->pluck('usr_id');

        abort_unless($ids->contains($uid), 403, 'Unauthorized');
        abort_if($ids->count() <= 2, 403, 'Only group chats can be changed.');

        $data = $request->validate(['group_avatar' => 'required|image|mimes:jpeg,jpg,png,webp|max:8192']);

        $old = DB::table('message_groups')
            ->where('mesg_group_id', $gid)
            ->where('mesg_active', 1)
            ->whereNotNull('mesg_group_image')
            ->value('mesg_group_image');

        $file = 'group_' . $gid . '_' . time() . '_' . generateuuid() . '.' . strtolower($data['group_avatar']->getClientOriginalExtension());
        $data['group_avatar']->move(public_path('images/messages/group_images'), $file);

        DB::table('message_groups')
            ->where('mesg_group_id', $gid)
            ->where('mesg_active', 1)
            ->update(['mesg_group_image' => $file]);

        // Remove the old file unless another group still uses it
        if ($old && !DB::table('message_groups')->where('mesg_group_id', '!=', $gid)->where('mesg_group_image', $old)->exists()) {
            $oldPath = public_path('images/messages/group_images/' . basename($old));
            is_file($oldPath) && unlink($oldPath);
        }

        return redirect()
            ->to(url('messages/chat/' . $gid))
            ->with('successMessage', 'Group chat avatar updated successfully.');
    }

    public function removeGroupAvatar(Request $request, $mesg_group_id)
    {
        $uid = (int) session('usr_id');
        $gid = (int) $mesg_group_id;
        $ids = DB::table('message_groups')
            ->where('mesg_group_id', $gid)
            ->where('mesg_active', 1)
            ->distinct()
            ->pluck('usr_id');

        abort_unless($ids->contains($uid), 403, 'Unauthorized');
        abort_if($ids->count() <= 2, 403, 'Only group chats can be changed.');

        $old = DB::table('message_groups')
            ->where('mesg_group_id', $gid)
            ->where('mesg_active', 1)
            ->whereNotNull('mesg_group_image')
            ->value('mesg_group_image');

        DB::table('message_groups')
            ->where('mesg_group_id', $gid)
            ->where('mesg_active', 1)
            ->update(['mesg_group_image' => null]);

        if ($old && !DB::table('message_groups')->where('mesg_group_id', '!=', $gid)->where('mesg_group_image', $old)->exists()) {
            $oldPath = public_path('images/messages/group_images/' . basename($old));
            is_file($oldPath) && unlink($oldPath);
        }

        return redirect()
            ->to(url('messages/chat/' . $gid))
            ->with('successMessage', 'Group chat avatar removed successfully.');
    }

    public function compose(Request $request)
    {
        $request->validate([
            'recipients' => 'required|array|min:1',
            // Recipients must exist and, unless branch 1 (ALL), belong to the session branch
            'recipients.*' => ['integer', Rule::exists('users', 'usr_id')->where(
                fn($q) => session('branch_id') != 1 ? $q->where('branch_id', session('branch_id')) : $q
            )],
            'mes_content' => 'nullable|string|max:5000',
            'mes_image' => 'nullable|image|mimes:jpeg,jpg,png,webp|max:8192',
        ]);

        if (trim((string) $request->input('mes_content')) === '' && !$request->hasFile('mes_image')) {
            throw ValidationException::withMessages(['mes_content' => 'Write a message or attach an image.']);
        }

        $uid = (int) session('usr_id');
        $everyone = array_unique(array_merge([$uid], array_map('intval', $request->recipients)));
        sort($everyone);
        $total = count($everyone);

        // Existing group with EXACTLY these members (newest first; direct chats must be unnamed)
        $groupId = DB::table('message_groups')
            ->where('mesg_active', 1)
            ->when($total === 2, fn($q) => $q->where(fn($n) => $n->whereNull('mesg_group_name')->orWhere('mesg_group_name', '')))
            ->groupBy('mesg_group_id')
            ->havingRaw('COUNT(DISTINCT usr_id) = ?', [$total])
            ->havingRaw('COUNT(DISTINCT CASE WHEN usr_id IN (' . implode(',', array_fill(0, $total, '?')) . ') THEN usr_id END) = ?', [...$everyone, $total])
            ->orderByDesc(DB::raw('MAX(mesg_date_created)'))
            ->value('mesg_group_id');

        // Otherwise create it: one row per member
        if (!$groupId) {
            $groupId = ((int) DB::table('message_groups')->max('mesg_group_id')) + 1;

            DB::table('message_groups')->insert(array_map(fn($id) => [
                'mesg_uuid' => generateuuid(),
                'mesg_group_id' => $groupId,
                'mesg_group_name' => null,
                'mesg_group_image' => null,
                'usr_id' => $id,
                'mesg_date_created' => now(),
                'mesg_created_by' => $uid,
                'mesg_active' => 1,
            ], $everyone));
        }

        // Saving the message is the same as a normal send
        return $this->send($request->merge(['mesg_group_id' => $groupId]));
    }

    public function unsend(Request $request, $mes_id)
    {
        $uid = (int) session('usr_id');
        $message = DB::table('messages')->where('mes_id', (int) $mes_id)->first();

        abort_if(!$message, 404);
        abort_if((int) $message->mes_created_by !== $uid, 403);
        abort_if((int) $message->mes_active !== 1, 403, 'This message can no longer be changed.');
        abort_unless(
            DB::table('message_groups')
                ->where('mesg_group_id', $message->mesg_group_id)
                ->where('usr_id', $uid)
                ->where('mesg_active', 1)
                ->exists(),
            403
        );
        abort_if(Carbon::parse($message->mes_date_created)->addHour()->lt(now()), 403, 'Messages can only be changed within 1 hour.');

        DB::table('messages')
            ->where('mes_id', $message->mes_id)
            ->update(['mes_content' => self::UNSENT, 'mes_active' => 0]);

        Cache::forget('message-image:' . $message->mes_id);

        return redirect()
            ->to(url('messages/chat/' . $message->mesg_group_id))
            ->with('successMessage', 'Message unsent successfully.');
    }

    public function update(Request $request, $mes_id)
    {
        $uid = (int) session('usr_id');
        $message = DB::table('messages')->where('mes_id', (int) $mes_id)->first();

        abort_if(!$message, 404);
        abort_if((int) $message->mes_created_by !== $uid, 403);
        abort_if((int) $message->mes_active !== 1, 403, 'This message can no longer be changed.');
        abort_unless(
            DB::table('message_groups')
                ->where('mesg_group_id', $message->mesg_group_id)
                ->where('usr_id', $uid)
                ->where('mesg_active', 1)
                ->exists(),
            403
        );
        abort_if(Carbon::parse($message->mes_date_created)->addHour()->lt(now()), 403, 'Messages can only be changed within 1 hour.');

        // Text is required only when the message has no image
        $validator = Validator::make(
            $request->all(),
            ['mes_content' => [empty($message->mes_image) ? 'required' : 'nullable', 'string', 'max:5000']],
            ['mes_content.required' => 'Write a message before saving your changes.']
        );

        if ($validator->fails()) {
            return redirect()
                ->to(url('messages/chat/' . $message->mesg_group_id))
                ->withErrors($validator, 'editMessage')
                ->withInput()
                ->with('editMessageId', $message->mes_id);
        }

        DB::table('messages')
            ->where('mes_id', $message->mes_id)
            ->update([
                'mes_content' => trim((string) $request->input('mes_content')),
                'mes_date_modified' => now(),
            ]);

        return redirect()
            ->to(url('messages/chat/' . $message->mesg_group_id))
            ->with('successMessage', 'Message edited successfully.')
            ->with('success', 'Message edited successfully.');
    }

    public function image(Request $request, $mes_id)
    {
        $access = Cache::get('message-image:' . (int) $mes_id);
        $token = $request->query('token');

        abort_unless(
            is_array($access)
            && is_string($token)
            && isset($access['path'], $access['token_hash'])
            && hash_equals((string) $access['token_hash'], hash('sha256', $token))
            && preg_match(self::IMAGE_PATTERN, $access['path']),
            404
        );

        // New images live on the public disk, legacy ones on the local disk
        $path = $access['path'];
        $full = config('filesystems.disks.' . (str_starts_with($path, self::IMAGE_DIR) ? 'public' : 'local') . '.root') . '/' . $path;

        abort_unless(is_file($full), 404);

        $response = response()->file($full, [
            'Content-Disposition' => 'inline',
            'Content-Type' => mime_content_type($full) ?: 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
        ]);

        $response->setPrivate();
        $response->setMaxAge(0);
        $response->headers->addCacheControlDirective('no-store');

        return $response;
    }
}