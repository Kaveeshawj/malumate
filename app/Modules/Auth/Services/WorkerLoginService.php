<?php

namespace App\Modules\Auth\Services;

use App\Modules\Auth\Models\User;
use App\Modules\Crew\Models\Worker;
use App\Support\PhoneNumber;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use InvalidArgumentException;

class WorkerLoginService
{
    public function extractLoginPinFromNic(string $nic): string
    {
        $cleaned = strtoupper(preg_replace('/[^0-9VXvx]/', '', $nic) ?? '');

        if (! preg_match('/^(?:\d{9}[VX]|\d{12})$/', $cleaned)) {
            throw new InvalidArgumentException('Invalid NIC');
        }

        $digits = preg_replace('/[^0-9]/', '', $cleaned) ?? '';

        if (strlen($digits) < 4) {
            throw new InvalidArgumentException('Invalid NIC');
        }

        return substr($digits, -4);
    }

    public function createWorkerLogin(Worker $worker): User
    {
        $phone = PhoneNumber::normalizePhoneNumber((string) $worker->phone);
        $pin = $this->extractLoginPinFromNic((string) $worker->nic_no);

        return User::query()->updateOrCreate(
            ['worker_id' => $worker->id],
            [
                'owner_id' => $worker->owner_id,
                'name' => $worker->full_name,
                'role' => 'worker',
                'phone' => $phone,
                'password' => Hash::make($pin),
                'locale' => 'si',
                'is_active' => $worker->is_active ? 1 : 0,
            ]
        );
    }

    public function updateWorkerLoginPin(Worker $worker, bool $rotateSession = true): User
    {
        $user = $this->createWorkerLogin($worker);

        if ($rotateSession) {
            $user->forceFill(['remember_token' => Str::random(60)])->save();
        }

        return $user;
    }

    public function deactivateWorkerLogin(Worker $worker): void
    {
        User::query()->where('worker_id', $worker->id)->update([
            'is_active' => 0,
            'remember_token' => Str::random(60),
        ]);
    }
}
