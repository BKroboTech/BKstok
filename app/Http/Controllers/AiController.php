<?php

namespace App\Http\Controllers;

use App\Models\AiGateway;
use App\Models\InventoryAccess;
use App\Models\InventoryTree;
use App\Models\MediaImage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

final class AiController
{
    public function handle(Request $request, int $workspace, int $inventory)
    {
        $scope = ['workspace_id' => $workspace, 'inventory_id' => $inventory];
        $actor = InventoryAccess::memberships($request)->where($scope)->firstOrFail();
        abort_unless(InventoryAccess::permits($actor, 'ai') && InventoryAccess::permits($actor, 'product.create'), 403);
        $admin = $actor->role === 'admin';
        $user = $scope + ['user_id' => $actor->user_id];
        $profiles = DB::table('ai_profiles')->where($scope);
        $runs = DB::table('ai_runs')->where($user);
        $today = now('Europe/Istanbul')->toDateString();
        $month = substr($today, 0, 7).'-01';
        $lock = fn () => DB::table('inventories')->where('workspace_id', $workspace)->where('id', $inventory)->lockForUpdate()->firstOrFail();
        if ($request->isMethodSafe()) {
            if (! $admin) {
                $profiles->where('enabled', true);
            }
            $settings = $profiles->get(['task', 'provider', 'model', 'estimate', 'enabled', 'daily', 'monthly', 'budget', 'revision']);
            foreach ($settings as $s) {
                $s->ready = $s->enabled && config('ai.'.$s->provider) === true;
                $usage = (clone $runs)->where('task', $s->task)->where('day', '>=', $month);
                $s->month = $usage->count();
                $s->spent = (int) $usage->sum('estimate');
                $s->today = $usage->where('day', $today)->count();
            }
            $history = $runs->latest('id')->limit(40)->get(['request_id', 'task', 'provider', 'model', 'estimate', 'state', 'review_id', 'input_tokens', 'output_tokens', 'created_at']);

            return response()->json(compact('admin', 'history', 'settings') + ['tasks' => AiGateway::TASKS, 'switches' => ['openai' => config('ai.openai'), 'ollama' => config('ai.ollama')]]);
        }
        abort_unless($request->expectsJson(), 403);
        $data = $request->validate(['task' => ['required', Rule::in(array_keys(AiGateway::TASKS))], 'action' => 'required|in:configure,run']);
        $task = $data['task'];
        $key = $scope + ['task' => $task];
        if ($data['action'] === 'configure') {
            abort_unless($admin && is_string($request->current_password) && Hash::check($request->current_password, $request->user()->password), 403);
            $v = $request->validate(['provider' => 'required|in:ollama,openai', 'model' => ['required', 'string', 'max:100', 'regex:/^[a-zA-Z0-9][a-zA-Z0-9_.:-]*$/D'], 'daily' => 'required|integer|between:1,1000', 'monthly' => 'required|integer|between:1,30000|gte:daily', 'budget' => 'required|integer|between:0,10000000', 'estimate' => 'required|integer|between:0,100000', 'enabled' => 'required|boolean', 'api_key' => 'nullable|string|min:12|max:512']);
            $remote = $v['provider'] === 'openai';
            InventoryTree::ensure($task !== 'research' || $remote, 'Web araştırması yalnız OpenAI ile yapılandırılır.');
            InventoryTree::ensure($remote ? ($v['estimate'] > 0 && $v['budget'] >= $v['estimate']) : ($v['estimate'] == 0 && ! str_contains(strtolower($v['model']), 'cloud')), 'Maliyet ve model ayarlarını kontrol edin.');
            $secret = $v['api_key'] ?? null;
            unset($v['api_key']);

            return DB::transaction(function () use ($lock, $key, $v, $remote, $secret, $scope, $actor) {
                $lock();
                $old = DB::table('ai_profiles')->where($key)->first();
                $credential = $remote && $v['enabled'] ? ($secret ? Crypt::encryptString($secret) : $old?->credential) : null;
                InventoryTree::ensure(! $remote || ! $v['enabled'] || filled($credential), 'API anahtarı gerekli.');
                DB::table('ai_profiles')->updateOrInsert($key, $v + ['credential' => $credential, 'revision' => (string) Str::uuid(), 'updated_at' => now(), 'created_at' => $old?->created_at ?? now()]);
                DB::table('inventory_audit')->insert($scope + ['actor_id' => $actor->user_id, 'action' => 'ai_configure', 'success' => true]);

                return response()->noContent();
            });
        }
        $v = $request->validate(['request_id' => 'required|uuid', 'revision' => 'required|uuid', 'consent' => 'required|accepted', 'text' => 'nullable|string|max:2500', 'photo' => 'nullable|file|max:2048|mimetypes:image/jpeg,image/png,image/webp']);
        $text = $v['text'] ?? '';
        $file = $request->file('photo');
        $vision = in_array($task, ['identify', 'ocr', 'catalog'], true);
        InventoryTree::ensure($vision === ($file !== null) && ($vision || filled($text)), 'Göreve uygun görsel veya açıklama gerekli.');
        $photo = $file ? base64_encode(MediaImage::render($file->get(), $file->getMimeType(), [], $file->getRealPath())[1024]) : null;
        $id = $user + ['request_id' => $v['request_id']];
        $fingerprint = hash('sha256', json_encode([$task, $v['revision'], $text, $photo], JSON_THROW_ON_ERROR));
        $catalog = function (array $settings) use ($file) {
            $webp = MediaImage::render($file->get(), $file->getMimeType(), $settings, $file->getRealPath())[1024];

            return response()->json(['state' => 'completed', 'settings' => $settings, 'image' => base64_encode($webp)])->header('Cache-Control', 'no-store');
        };
        $decision = DB::transaction(function () use ($request, $lock, $key, $v, $runs, $today, $month, $id, $fingerprint, $task, $scope, $catalog) {
            $current = InventoryAccess::memberships($request)->where($scope)->lockForUpdate()->firstOrFail();
            abort_unless(InventoryAccess::permits($current, 'ai') && InventoryAccess::permits($current, 'product.create'), 403);
            $lock();
            $old = DB::table('ai_runs')->where($id)->first();
            if ($old) {
                abort_unless(hash_equals($old->fingerprint, $fingerprint), 409);

                if ($old->catalog_settings) {
                    return $catalog(json_decode($old->catalog_settings, true, flags: JSON_THROW_ON_ERROR));
                }

                return response()->json(['state' => $old->state, 'review_id' => $old->review_id]);
            }
            $profile = DB::table('ai_profiles')->where($key)->where('revision', $v['revision'])->where('enabled', true)->first();
            abort_unless($profile && config('ai.'.$profile->provider) === true, 409);
            if ($profile->provider === 'openai') {
                abort_unless($request->boolean('paid_consent'), 403);
            }
            $usage = $runs->where('task', $task)->where('day', '>=', $month);
            abort_if($usage->count() >= $profile->monthly || (int) $usage->sum('estimate') + $profile->estimate > $profile->budget || $usage->where('day', $today)->count() >= $profile->daily, 429);
            DB::table('ai_runs')->insert($id + ['task' => $task, 'fingerprint' => $fingerprint, 'state' => 'running', 'provider' => $profile->provider, 'model' => $profile->model, 'estimate' => $profile->estimate, 'day' => $today, 'created_at' => now(), 'updated_at' => now()]);

            return $profile;
        });
        if ($decision instanceof JsonResponse) {
            return $decision;
        }
        try {
            [$payload,$input,$output] = AiGateway::run($decision, $text, $photo);
            if ($task === 'catalog') {
                $response = $catalog($payload);
                DB::table('ai_runs')->where($id)->update(['state' => 'completed', 'catalog_settings' => json_encode($payload, JSON_THROW_ON_ERROR), 'input_tokens' => $input, 'output_tokens' => $output, 'updated_at' => now()]);

                return $response;
            }
            $review = (string) Str::uuid();
            DB::transaction(function () use ($id, $scope, $actor, $review, $payload, $input, $output) {
                DB::table('import_reviews')->insert($scope + ['id' => $review, 'created_by' => $actor->user_id, 'digest' => hash('sha256', 'ai:'.$review), 'payload' => json_encode($payload, JSON_THROW_ON_ERROR), 'created_at' => now(), 'updated_at' => now()]);
                DB::table('ai_runs')->where($id)->update(['state' => 'completed', 'review_id' => $review, 'input_tokens' => $input, 'output_tokens' => $output, 'updated_at' => now()]);
            });

            return response()->json(['state' => 'completed', 'review_id' => $review]);
        } catch (\Throwable) {
            DB::table('ai_runs')->where($id)->update(['state' => 'failed', 'updated_at' => now()]);

            return response()->json(['state' => 'failed'], 502);
        }
    }
}
