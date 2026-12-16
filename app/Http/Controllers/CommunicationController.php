<?php

namespace App\Http\Controllers;

use App\Services\Communications;
use App\Services\Delegation;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CommunicationController extends Controller
{
    public function inbox(Request $request): View
    {
        return view('clyra.communications.inbox', [
            'items' => Communications::inbox($request->user())->paginate(20),
        ]);
    }

    public function message(Request $request, int $id): View
    {
        $item = Communications::inbox($request->user())->where('c.id', $id)
            ->addSelect('c.content', 'c.content_en')->first() ?? abort(404);
        if (! $item->read_at) {
            DB::table('message_recipients')->where('user_id', $request->user()->id)
                ->where('communication_id', $id)->whereNull('read_at')->update(['read_at' => now()]);
        }

        return view('clyra.communications.message', compact('item'));
    }

    public function readAll(Request $request): RedirectResponse
    {
        DB::table('message_recipients')->where('user_id', $request->user()->id)->whereNull('read_at')
            ->whereIn('communication_id', DB::table('communications')->where('status', 'published')->select('id'))
            ->update(['read_at' => now()]);

        return back()->with('message', __('全部站内信已标为已读。'));
    }

    public function index(): View
    {
        $counts = DB::table('message_recipients')->select('communication_id')
            ->selectRaw('count(*) as delivered, count(read_at) as opened')->groupBy('communication_id');
        $items = DB::table('communications as c')
            ->leftJoinSub($counts, 'counts', 'counts.communication_id', '=', 'c.id')
            ->join('users as u', 'c.author_id', '=', 'u.id')
            ->select('c.id', 'c.title', 'c.title_en', 'c.kind', 'c.receiver', 'c.target', 'c.status', 'c.published_at',
                'counts.delivered', 'counts.opened', 'u.name as author')
            ->latest('c.id')->paginate(15);

        return view('clyra.communications.index', compact('items'));
    }

    public function edit(?int $id = null): View
    {
        $item = $id === null ? null : (DB::table('communications')->find($id) ?? abort(404));

        return view('clyra.communications.edit', ['item' => $item, 'token' => $item->token ?? (string) Str::uuid()]);
    }

    public function save(Request $request, ?int $id = null): RedirectResponse
    {
        $data = $request->validate([
            'token' => 'required|uuid',
            'version' => 'required|integer|min:0',
            'operation' => 'required|in:draft,publish',
            'title' => 'required|string|max:120',
            'content' => 'required|string|max:20000',
            'title_en' => 'nullable|required_with:content_en|string|max:120',
            'content_en' => 'nullable|required_with:title_en|string|max:20000',
        ], [], ['title' => __('标题')]);
        $publishing = $data['operation'] === 'publish';

        DB::transaction(function () use ($request, $id, $data, $publishing) {
            DB::table('installation')->lockForUpdate()->find(1);
            abort_unless(Delegation::has($request->user(), 'ALL'), 403);
            $item = $id === null ? null : (DB::table('communications')->lockForUpdate()->find($id) ?? abort(404));
            if (! $item && DB::table('communications')->where('token', $data['token'])->exists()) {
                return;
            }
            if (($item && ($item->token !== $data['token'] || $item->status === 'withdrawn'))
                || ($item->version ?? 0) !== (int) $data['version']) {
                throw ValidationException::withMessages(['version' => __('内容已变化，请重新打开编辑页。')]);
            }

            $values = [
                'title' => $data['title'], 'content' => $data['content'],
                'title_en' => $data['title_en'] ?? null, 'content_en' => $data['content_en'] ?? null,
                'updated_at' => now(), 'version' => $data['version'] + 1,
            ];
            if ($item?->status === 'published') {
                abort_unless($publishing, 409);
                DB::table('communications')->where('id', $id)->update($values);

                return;
            }

            $kind = $request->validate(['kind' => ['required', Rule::in(array_keys(Communications::KINDS))]])['kind'];
            $audience = $kind === 'message' ? $this->audience($request) : ['receiver' => 'all', 'target' => null];
            $values += $audience + [
                'kind' => $kind, 'status' => $publishing ? 'published' : 'draft',
                'published_at' => $publishing ? now('UTC') : null,
            ];
            if ($item) {
                DB::table('communications')->where('id', $id)->update($values);
            } else {
                $id = DB::table('communications')->insertGetId($values + [
                    'token' => $data['token'], 'author_id' => $request->user()->id, 'created_at' => now(),
                ]);
            }
            if ($publishing && $kind !== 'announcement') {
                Communications::deliver($id, $audience);
            }
        }, 3);

        return to_route('communications.index')->with('message', $publishing ? __('内容已发布。') : __('草稿已保存。'));
    }

    /** @return array{receiver:string, target:?string} */
    private function audience(Request $request): array
    {
        $data = $request->validate([
            'receiver' => ['required', Rule::in(array_keys(Communications::RECEIVERS))],
            'uid' => 'exclude_unless:receiver,uid|required|integer|min:1',
            'email' => 'exclude_unless:receiver,email|required|email|max:254',
            'role' => ['exclude_unless:receiver,role', 'required', Rule::in(array_keys(Delegation::LABELS))],
        ]);

        return ['receiver' => $data['receiver'], 'target' => isset($data[$data['receiver']]) ? (string) $data[$data['receiver']] : null];
    }

    public function withdraw(int $id): RedirectResponse
    {
        $changed = DB::table('communications')->where('id', $id)->where('status', 'published')
            ->update(['status' => 'withdrawn', 'updated_at' => now()]);
        abort_unless($changed, 409);

        return to_route('communications.index')->with('message', __('内容已撤回。'));
    }
}
