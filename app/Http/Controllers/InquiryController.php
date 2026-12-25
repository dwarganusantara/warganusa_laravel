<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class InquiryController extends Controller
{
    public function index(Request $request)
    {
        $params = $request->query();
        $q = is_string($params['q'] ?? null) ? $params['q'] : null;
        $status = is_string($params['status'] ?? null) ? $params['status'] : null;
        $page = max(1, filter_var($params['page'] ?? 1, FILTER_VALIDATE_INT) ?: 1);
        $query = DB::table('inquiries');
        if ($status === 'unread') {
            $query->where('is_read', 0);
        }
        if ($q) {
            $pattern = '%'.strtr($q, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
            $query->where(fn ($filter) => $filter
                ->whereRaw("name LIKE ? ESCAPE '!'", [$pattern])
                ->orWhereRaw("organization LIKE ? ESCAPE '!'", [$pattern]));
        }
        $total = $query->count();
        $last = max(1, (int) ceil($total / 12));

        return view('admin.inquiries', [
            'title' => 'Pesan Masuk',
            'auth_user' => $request->user(),
            'unread_count' => DB::table('inquiries')->where('is_read', 0)->count(),
            'q' => $q,
            'status' => $status,
            'query' => array_filter(['q' => $q, 'status' => $status], fn ($value) => $value !== null && $value !== ''),
            'result' => [
                'items' => $page <= $last ? $query->orderByDesc('created_at')->orderByDesc('id')->forPage($page, 12)->get()->all() : [],
                'page' => $page, 'last_page' => $last, 'total' => $total,
            ],
        ]);
    }

    public function read(Request $request, int $id)
    {
        DB::transaction(function () use ($request, $id) {
            $item = DB::table('inquiries')->where('id', $id)->lockForUpdate()->first();
            abort_unless($item, 404);
            $now = now()->toDateTimeString();
            if (!(int) $item->is_read) {
                DB::table('inquiries')->where('id', $id)->update(['is_read' => 1, 'updated_at' => $now]);
            }
            DB::table('audit_logs')->insert([
                'user_id' => $request->user()->id, 'action' => 'Membaca pesan #'.$id,
                'created_at' => $now, 'updated_at' => $now,
            ]);
        });
        $url = app_url('admin/pesan');
        $referer = $request->headers->get('referer', '');
        if (str_starts_with($referer, $url.'?')) {
            $url = $referer;
        }

        return redirect()->to($url, 303)->with('success', 'Pesan ditandai sudah dibaca.');
    }
}
