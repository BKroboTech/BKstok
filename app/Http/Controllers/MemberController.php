<?php

namespace App\Http\Controllers;

use App\Models\InventoryAccess;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rule;

class MemberController
{
    public function handle(Request $request, int $workspace, int $inventory, ?int $member = null)
    {
        return DB::transaction(function () use ($request, $workspace, $inventory, $member) {
            $scope = ['workspace_id' => $workspace, 'inventory_id' => $inventory];
            $actor = InventoryAccess::memberships($request)->where($scope)->lockForUpdate()->firstOrFail();
            abort_unless(InventoryAccess::permits($actor, 'members'), 403);
            $query = DB::table('inventory_members as m')->where('m.workspace_id', $workspace)->where('m.inventory_id', $inventory);
            if ($request->isMethod('get') || $request->isMethod('head')) {
                $people = $query->join('users as u', 'u.id', '=', 'm.user_id')
                    ->orderBy('u.username')->get(['m.user_id', 'u.username', 'u.name', 'm.role', 'm.state', 'm.last_login', 'm.abilities']);
                $actions = [...InventoryAccess::ACTIONS, 'members', 'rename'];
                $devices = DB::table('device_grants as dg')->join('trusted_devices as d','d.id','=','dg.device_id')
                    ->join('users as owner','owner.id','=','dg.user_id')
                    ->join('inventory_members as im',function ($join) {
                        $join->on('im.user_id','=','dg.user_id')->on('im.workspace_id','=','dg.workspace_id')
                            ->on('im.inventory_id','=','dg.inventory_id');
                    })->where('im.state','active')->whereColumn('im.valid_after','<=','d.signed_at')
                    ->whereColumn('owner.session_version','d.version')
                    ->where('dg.workspace_id',$workspace)->where('dg.inventory_id',$inventory)
                    ->get(['dg.user_id','d.id','d.label','d.signed_at'])->groupBy('user_id');
                foreach ($people as $person) {
                    $person->devices = $devices->get($person->user_id, collect())->map(fn($d)=>[
                        'id'=>$d->id,'label'=>$d->label,
                    ])->values();
                    $person->grants = array_values(array_filter($actions, fn ($action) => InventoryAccess::permits($person, $action)));
                    $person->abilities = json_decode($person->abilities ?? '[]', true);
                }

                return response()->json(['people' => $people, 'actions' => InventoryAccess::ACTIONS,
                    'security' => DB::table('inventory_audit')->where($scope)->latest('id')->limit(50)
                        ->get(['id', 'actor_id', 'action', 'success', 'created_at']),
                    'history' => DB::table('membership_events')->where($scope)->latest('id')->limit(30)
                        ->get(['id', 'actor_id', 'subject_id', 'action', 'changes', 'created_at'])]);
            }

            $changes = [];
            if ($member === null) {
                $action = 'create';
                $fields = $request->validate(['name' => 'required|string|max:100', 'username' => ['required', 'regex:/\A[a-zA-Z0-9._-]{3,64}\z/'],
                    'email' => 'required|email|max:254', 'password' => AccountController::passwordRules()]);
                $user = new User;
                $user->forceFill($fields + ['must_change' => true]);
                try {
                    $user->save();
                } catch (UniqueConstraintViolationException) {
                    abort(422, 'Bu bilgilerle hesap açılamadı.');
                }
                $member = $user->id;
                DB::table('workspace_members')->insert(['workspace_id' => $workspace, 'user_id' => $member]);
            } else {
                abort_if($member === $actor->user_id, 403);
                $target = $query->where('m.user_id', $member)->lockForUpdate()->firstOrFail();
                $action = $request->validate(['action' => 'required|in:edit,revoke,reset,device'])['action'];
            }

            if ($action === 'device') {
                $device = $request->validate(['device'=>'required|integer|min:1'])['device'];
                abort_unless(DB::table('device_grants')->where($scope)->where('user_id',$member)
                    ->where('device_id',$device)->delete(),404);
            } elseif ($action === 'reset') {
                abort_unless(config('mail.default') === 'smtp' || app()->runningUnitTests(), 503);
                $email = DB::table('users')->where('id', $member)->value('email');
                abort_unless(Password::sendResetLink(['email' => $email]) === Password::RESET_LINK_SENT, 429);
            } elseif ($action === 'revoke') {
                $query->update(['valid_after' => (int) (microtime(true) * 1000000)]);
            } else {
                $values = $request->validate(['role' => 'required|in:admin,operator,viewer', 'state' => 'required|in:active,inactive,locked',
                    'abilities' => 'sometimes|array', 'abilities.*' => ['string', 'distinct', Rule::in(InventoryAccess::ACTIONS)]]);
                $values['abilities'] = $values['role'] === 'operator' ? array_values($values['abilities'] ?? []) : [];
                $changes = $values;
                $values['abilities'] = json_encode($values['abilities']);
                if ($action === 'create') {
                    DB::table('inventory_members')->insert($scope + ['user_id' => $member] + $values);
                } else {
                    if ($values['state'] !== $target->state || $values['role'] !== $target->role) {
                        $values['valid_after'] = (int) (microtime(true) * 1000000);
                    }
                    $query->update($values);
                }
            }
            DB::table('membership_events')->insert($scope + ['subject_id' => $member, 'actor_id' => $actor->user_id,
                'action' => $action, 'changes' => json_encode($changes)]);

            return response()->noContent();
        });
    }
}
