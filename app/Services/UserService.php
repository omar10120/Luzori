<?php

namespace App\Services;

use App\Models\User;
use Kreait\Laravel\Firebase\Facades\Firebase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class UserService
{
    public function add($request)
    {
        DB::beginTransaction();

        $isSuperAdmin = ((int) get_user_role() === 1);

        // ✅ Only Super Admin may set is_default on create.
        //    Non-super-admins always get is_default = 0.
        $isDefault = $isSuperAdmin && !empty($request['is_default']);
        $request['is_default'] = $isDefault;

        if ($isDefault) {
            $this->resetOtherDefaults(null);
        }

        $user = User::create($request);

        if (isset($request['image'])) {
            $user->addMedia($request['image'])->toMediaCollection('User');
        }

        Log::info('User created', ['user' => $user]);

        if (isset($request['fcm_token'])) {
            $messaging = Firebase::messaging();
            $messaging->subscribeToTopic('all', $request['fcm_token']);
            $messaging->subscribeToTopic('users', $request['fcm_token']);

            $user->fcmTokens()->attach([
                'token' => $request['fcm_token'],
            ]);
        }

        $centerUser = auth('center_api')->user() ?? auth('center_user')->user();
        if ($centerUser) {
            $user->branch_id = $centerUser->branch_id;
            $user->save();
        }

        $user = User::find($user->id);
        DB::commit();
        return $user;
    }

    public function edit($request)
    {
        DB::beginTransaction();

        $user = User::withTrashed()->find($request['id']);
        $isSuperAdmin = ((int) get_user_role() === 1);

        if ($isSuperAdmin) {
            // Super Admin may change is_default.
            $isDefault = !empty($request['is_default']);
            $request['is_default'] = $isDefault;

            if ($isDefault) {
                $this->resetOtherDefaults($user->id);
            }
        } else {
            // ✅ Non-super-admin must NOT change is_default — drop it from the
            //    update payload so the existing DB value stays intact.
            unset($request['is_default']);
        }

        if (isset($request['image'])) {
            $user->clearMediaCollection('User');
            $user->addMedia($request['image'])->toMediaCollection('User');
        }

        $user->update($request);
        DB::commit();
        return $user;
    }

    /**
     * Set is_default = 0 for every user except (optionally) the given id.
     * Guarded: only Super Admin may call this — defense in depth.
     */
    private function resetOtherDefaults(?int $exceptId = null): void
    {
        if ((int) get_user_role() !== 1) {
            return;
        }

        $query = User::query()->where('is_default', true);

        if (!is_null($exceptId)) {
            $query->where('id', '!=', $exceptId);
        }

        $query->update(['is_default' => false]);
    }

 

    public function delete($id)
    {
        $user = User::withTrashed()->find($id);
        $user->tokens()->delete();
        $user->fcmTokens()->delete();
        $user->delete();
        return $user;
    }

}