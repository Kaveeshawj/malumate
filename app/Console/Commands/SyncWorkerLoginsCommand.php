<?php

namespace App\Console\Commands;

use App\Modules\Auth\Models\User;
use App\Modules\Auth\Services\WorkerLoginService;
use App\Modules\Crew\Models\Worker;
use App\Support\PhoneNumber;
use Illuminate\Console\Command;
use InvalidArgumentException;

class SyncWorkerLoginsCommand extends Command
{
    protected $signature = 'malumate:sync-worker-logins {--dry-run : Report counts without changing records}';

    protected $description = 'Create or update worker login users from worker NIC and phone values';

    public function handle(WorkerLoginService $loginService): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $workers = Worker::query()->where('is_active', true)->get();

        $counts = ['workers' => $workers->count(), 'created' => 0, 'updated' => 0, 'skipped' => 0];

        foreach ($workers as $worker) {
            try {
                $pin = $loginService->extractLoginPinFromNic((string) $worker->nic_no);
                $phone = PhoneNumber::normalizePhoneNumber((string) $worker->phone);

                if ($pin === '' || strlen($phone) < 9) {
                    $counts['skipped']++;

                    continue;
                }

                $existing = User::query()->where('worker_id', $worker->id)->exists();

                if (! $dryRun) {
                    $loginService->updateWorkerLoginPin($worker, false);
                }

                $counts[$existing ? 'updated' : 'created']++;
            } catch (InvalidArgumentException) {
                $counts['skipped']++;
            }
        }

        $this->line('workers='.$counts['workers']);
        $this->line('created='.$counts['created']);
        $this->line('updated='.$counts['updated']);
        $this->line('skipped='.$counts['skipped']);

        return self::SUCCESS;
    }
}
