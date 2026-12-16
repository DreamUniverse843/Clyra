<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AccountPasswords;
use App\Services\Delegation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PasswordBatchController extends Controller
{
    public function template()
    {
        return $this->csv('clyra-account-template.csv', [['email', 'name']]);
    }

    public function import(Request $request)
    {
        $data = $request->validate([
            'file' => 'required|file|max:1024',
            'operation' => ['required', Rule::in(['provision', 'reset'])],
            'length' => 'required|integer|min:12|max:32',
            'role' => ['required_if:operation,provision', Rule::in(array_keys(Delegation::LABELS))],
            'participation_id' => 'nullable|integer',
        ]);
        $rows = $this->read($request->file('file')->getRealPath());
        $result = DB::transaction(function () use ($data, $rows, $request) {
            DB::table('installation')->lockForUpdate()->find(1);
            abort_unless(Delegation::has($request->user(), 'ALL'), 403);
            $output = [['email', 'name', 'password', 'status', 'uid']];
            foreach ($rows as $line => $row) {
                if ($data['operation'] === 'reset') {
                    $user = User::where('email', $row['email'])->first();
                    if (! $user) {
                        throw ValidationException::withMessages(['file' => __('第 :line 条记录的账户不存在，整批未执行。', ['line' => $line])]);
                    }
                    $password = AccountPasswords::reset($request->user(), $user, $data['length']);
                    $status = __('已重置');
                    DB::table('activity_log')->insert(['actor_id' => $request->user()->id, 'action' => '重置网页密码 · 账户 #'.$user->id, 'created_at' => now()]);
                } else {
                    [$user,$password] = AccountPasswords::provision($request->user(), $row + $data);
                    $status = $password === null ? __('已有账户，密码保留') : __('已创建');
                }
                $output[] = [$user->email, $user->name, $password ?? '', $status, (string) $user->id];
            }

            return $output;
        }, 3);

        return $this->csv('clyra-passwords-'.now()->format('Ymd-His').'.csv', $result);
    }

    private function read(string $path): array
    {
        $file = fopen($path, 'rb');
        try {
            if (fread($file, 3) !== "\xEF\xBB\xBF") {
                rewind($file);
            }
            $header = fgetcsv($file, escape: '');
            if (! in_array($header, [['email', 'name'], ['email']], true)) {
                throw ValidationException::withMessages(['file' => __('请使用 UTF-8 CSV，表头为 email,name 或 email。')]);
            }
            $rows = [];
            $seen = [];
            $line = 1;
            while (($values = fgetcsv($file, escape: '')) !== false) {
                $line++;
                if ($values === [null]) {
                    continue;
                }
                $row = ['email' => trim($values[0]), 'name' => trim($values[1] ?? '')];
                $key = strtolower($row['email']);
                if (count($values) !== count($header) || ! mb_check_encoding($values, 'UTF-8') || isset($seen[$key]) ||
                    Validator::make($row, ['email' => 'required|email|max:254', 'name' => 'nullable|string|max:100'])->fails()) {
                    throw ValidationException::withMessages(['file' => __('第 :line 条记录格式有误或邮箱重复。', ['line' => $line])]);
                }
                $seen[$key] = true;
                $rows[$line] = $row;
            }
            if (! $rows) {
                throw ValidationException::withMessages(['file' => __('CSV 中没有账户记录。')]);
            }

            return $rows;
        } finally {
            fclose($file);
        }
    }

    private function csv(string $name, array $rows)
    {
        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'wb');
            fwrite($out, "\xEF\xBB\xBF");
            foreach ($rows as $row) {
                $safe = array_map(fn (string $value) => preg_match('/^(?:[\x00-\x20]*[=+@-]|[\t\r\n])/u', $value) ? "'".$value : $value, $row);
                fputcsv($out, $safe, escape: '', eol: "\r\n");
            }
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }
}
