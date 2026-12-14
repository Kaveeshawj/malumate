<?php

namespace App\Modules\Settlements\Services;

use App\Modules\Settlements\Models\AdvanceRecovery;
use App\Modules\Settlements\Models\BoatLossLedger;
use App\Modules\Settlements\Models\SettlementLine;
use App\Modules\Settlements\Models\TripSettlement;
use App\Modules\Settlements\Models\WorkerAdvance;
use App\Modules\Trips\Models\Trip;
use Illuminate\Support\Facades\DB;

class CalculateSettlementService
{
    public function preview(Trip $trip): array
    {
        $grossIncome = '0.00';
        foreach ($trip->catchLines()->get(['line_total']) as $line) {
            $grossIncome = bcadd($grossIncome, (string) $line->line_total, 2);
        }

        $totalExpenses = '0.00';
        foreach ($trip->expenses()->get(['amount']) as $expense) {
            $totalExpenses = bcadd($totalExpenses, (string) $expense->amount, 2);
        }

        $tripResult = bcsub($grossIncome, $totalExpenses, 2);

        $lossBalance = $this->boatLossBalance($trip);
        $lossRecovered = '0.00';
        $distributableProfit = '0.00';
        $tripLoss = '0.00';

        if (bccomp($tripResult, '0.00', 2) < 0) {
            $tripLoss = ltrim(bcsub('0.00', $tripResult, 2), '-');
        } else {
            $lossRecovered = bccomp($tripResult, $lossBalance, 2) < 0 ? $tripResult : $lossBalance;
            $lossRecovered = bccomp($lossRecovered, '0.00', 2) > 0 ? $lossRecovered : '0.00';
            $distributableProfit = bcsub($tripResult, $lossRecovered, 2);
        }

        $distributableCents = $this->toCents($distributableProfit);
        $ownerShareBp = (int) $trip->boat->owner_share_bp;
        $ownerShareCents = bcdiv(bcmul($distributableCents, (string) $ownerShareBp, 0), '10000', 0);
        $crewPoolCents = bcsub($distributableCents, $ownerShareCents, 0);

        $trip->load(['crew.worker', 'boat']);
        $crew = $trip->crew;

        $supinTotal = '0.00';
        foreach ($crew as $assignment) {
            if ($assignment->crew_role === 'CAPTAIN') {
                $supinTotal = bcadd($supinTotal, (string) $assignment->supin_amount, 2);
            }
        }

        $lossAllowanceTotal = '0.00';
        if (bccomp($tripLoss, '0.00', 2) > 0) {
            $lossAllowanceTotal = (string) $trip->boat->loss_allowance_pool;
        }

        $ownerNetCents = bcsub(
            bcsub($ownerShareCents, $this->toCents($supinTotal), 0),
            $this->toCents($lossAllowanceTotal),
            0
        );

        $totalWeightHundredths = '0';
        foreach ($crew as $assignment) {
            $weightHundredths = bcmul((string) $assignment->share_weight, '100', 0);
            $totalWeightHundredths = bcadd($totalWeightHundredths, $weightHundredths, 0);
        }

        $crewLines = [];
        $allocatedCrewCents = '0';
        foreach ($crew as $assignment) {
            $grossCents = '0';
            if (bccomp($totalWeightHundredths, '0', 0) > 0) {
                $weightHundredths = bcmul((string) $assignment->share_weight, '100', 0);
                $grossCents = bcdiv(bcmul($crewPoolCents, $weightHundredths, 0), $totalWeightHundredths, 0);
            }

            $allocatedCrewCents = bcadd($allocatedCrewCents, $grossCents, 0);

            $lossAllowanceCents = '0';
            if ($crew->count() > 0 && bccomp($tripLoss, '0.00', 2) > 0) {
                $poolCents = $this->toCents($lossAllowanceTotal);
                $lossAllowanceCents = bcdiv($poolCents, (string) $crew->count(), 0);
            }

            $crewLines[] = [
                'worker_id' => $assignment->worker_id,
                'worker_name_snapshot' => $assignment->worker->full_name,
                'crew_role' => $assignment->crew_role,
                'share_weight' => (string) $assignment->share_weight,
                'gross_share_cents' => $grossCents,
                'supin_amount' => $assignment->crew_role === 'CAPTAIN' ? (string) $assignment->supin_amount : '0.00',
                'loss_allowance_cents' => $lossAllowanceCents,
            ];
        }

        // Any cents left after weighted division belong to the owner.
        $crewRemainderCents = bcsub($crewPoolCents, $allocatedCrewCents, 0);
        $ownerShareCents = bcadd($ownerShareCents, $crewRemainderCents, 0);
        $crewPoolCents = bcsub($crewPoolCents, $crewRemainderCents, 0);

        $ownerNetCents = bcsub(
            bcsub($ownerShareCents, $this->toCents($supinTotal), 0),
            $this->toCents($lossAllowanceTotal),
            0
        );

        $ownerShare = $this->fromCents($ownerShareCents);
        $crewPool = $this->fromCents($crewPoolCents);
        $ownerNetShare = $this->fromCents($ownerNetCents);

        $lossAllowancePerLineCents = $crew->count() > 0
            ? bcdiv($this->toCents($lossAllowanceTotal), (string) $crew->count(), 0)
            : '0';
        $lossAllowanceAllocatedCents = bcmul($lossAllowancePerLineCents, (string) $crew->count(), 0);
        $lossAllowanceRemainderCents = bcsub($this->toCents($lossAllowanceTotal), $lossAllowanceAllocatedCents, 0);

        $workerShares = [];
        foreach ($crewLines as $index => $line) {
            $allowanceCents = $lossAllowancePerLineCents;
            if ($index === 0) {
                $allowanceCents = bcadd($allowanceCents, $lossAllowanceRemainderCents, 0);
            }

            $grossShare = $this->fromCents($line['gross_share_cents']);
            $lossAllowance = $this->fromCents($allowanceCents);
            $supin = $line['supin_amount'];

            $payableBeforeAdvance = bcadd(bcadd($grossShare, $supin, 2), $lossAllowance, 2);
            $advanceDeducted = '0.00';
            $advanceRecoveries = [];

            if (bccomp($payableBeforeAdvance, '0.00', 2) > 0) {
                $advances = WorkerAdvance::query()
                    ->where('owner_id', $trip->owner_id)
                    ->where('worker_id', $line['worker_id'])
                    ->whereIn('status', ['OPEN', 'PARTIAL'])
                    ->orderBy('given_on')
                    ->orderBy('id')
                    ->get();

                $recoverable = $payableBeforeAdvance;
                foreach ($advances as $advance) {
                    if (bccomp($recoverable, '0.00', 2) <= 0) {
                        break;
                    }

                    $recoveredAlready = AdvanceRecovery::query()->where('advance_id', $advance->id)->sum('amount');
                    $advanceOutstanding = bcsub((string) $advance->amount, (string) ($recoveredAlready ?? '0.00'), 2);
                    $deduction = bccomp($advanceOutstanding, $recoverable, 2) <= 0 ? $advanceOutstanding : $recoverable;

                    if (bccomp($deduction, '0.00', 2) > 0) {
                        $advanceRecoveries[] = ['advance_id' => $advance->id, 'amount' => $deduction];
                        $advanceDeducted = bcadd($advanceDeducted, $deduction, 2);
                        $recoverable = bcsub($recoverable, $deduction, 2);
                    }
                }
            }

            $netPayable = bcsub($payableBeforeAdvance, $advanceDeducted, 2);
            $workerShares[] = array_merge($line, [
                'gross_share' => $grossShare,
                'loss_allowance' => $lossAllowance,
                'advance_deducted' => $advanceDeducted,
                'net_payable' => $netPayable,
                'advance_recoveries' => $advanceRecoveries,
            ]);
        }

        $inputPayload = [
            'trip_id' => $trip->id,
            'boat_owner_share_bp' => $ownerShareBp,
            'gross_income' => $grossIncome,
            'total_expenses' => $totalExpenses,
            'crew' => $trip->crew->map(fn ($c) => [
                'worker_id' => $c->worker_id,
                'crew_role' => $c->crew_role,
                'share_weight' => (string) $c->share_weight,
                'supin_amount' => (string) $c->supin_amount,
            ])->all(),
            'loss_balance' => $lossBalance,
        ];

        return [
            'gross_income' => $grossIncome,
            'total_expenses' => $totalExpenses,
            'trip_result' => $tripResult,
            'loss_recovered' => $lossRecovered,
            'distributable_profit' => $distributableProfit,
            'trip_loss' => $tripLoss,
            'owner_share_bp' => $ownerShareBp,
            'owner_share' => $ownerShare,
            'crew_pool' => $crewPool,
            'supin_total' => $supinTotal,
            'loss_allowance_total' => $lossAllowanceTotal,
            'owner_net_share' => $ownerNetShare,
            'crew_count' => $crew->count(),
            'worker_lines' => $workerShares,
            'inputs_hash' => hash('sha256', json_encode($inputPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)),
        ];
    }

    public function finalize(Trip $trip, int $userId): TripSettlement
    {
        return DB::transaction(function () use ($trip, $userId) {
            $trip->load(['crew.worker', 'boat']);
            $preview = $this->preview($trip);

            $existing = TripSettlement::query()
                ->where('trip_id', $trip->id)
                ->where('status', 'FINAL')
                ->first();

            if ($existing) {
                return $existing;
            }

            $settlement = TripSettlement::query()->create([
                'owner_id' => $trip->owner_id,
                'boat_id' => $trip->boat_id,
                'trip_id' => $trip->id,
                'status' => 'FINAL',
                'gross_income' => $preview['gross_income'],
                'total_expenses' => $preview['total_expenses'],
                'trip_result' => $preview['trip_result'],
                'loss_recovered' => $preview['loss_recovered'],
                'distributable_profit' => $preview['distributable_profit'],
                'trip_loss' => $preview['trip_loss'],
                'owner_share_bp' => $preview['owner_share_bp'],
                'owner_share' => $preview['owner_share'],
                'crew_pool' => $preview['crew_pool'],
                'supin_total' => $preview['supin_total'],
                'loss_allowance_total' => $preview['loss_allowance_total'],
                'owner_net_share' => $preview['owner_net_share'],
                'crew_count' => $preview['crew_count'],
                'inputs_hash' => $preview['inputs_hash'],
                'finalized_by' => $userId,
                'finalized_at' => now(),
            ]);

            foreach ($preview['worker_lines'] as $line) {
                $settlementLine = SettlementLine::query()->create([
                    'settlement_id' => $settlement->id,
                    'worker_id' => $line['worker_id'],
                    'worker_name_snapshot' => $line['worker_name_snapshot'],
                    'crew_role' => $line['crew_role'],
                    'share_weight' => $line['share_weight'],
                    'gross_share' => $line['gross_share'],
                    'supin_amount' => $line['supin_amount'],
                    'loss_allowance' => $line['loss_allowance'],
                    'advance_deducted' => $line['advance_deducted'],
                ]);

                foreach ($line['advance_recoveries'] as $recovery) {
                    AdvanceRecovery::query()->create([
                        'advance_id' => $recovery['advance_id'],
                        'settlement_line_id' => $settlementLine->id,
                        'amount' => $recovery['amount'],
                        'created_at' => now(),
                    ]);

                    $advance = WorkerAdvance::query()->findOrFail($recovery['advance_id']);
                    $recovered = AdvanceRecovery::query()->where('advance_id', $advance->id)->sum('amount');
                    $outstanding = bcsub((string) $advance->amount, (string) $recovered, 2);
                    $advance->update(['status' => bccomp($outstanding, '0.00', 2) <= 0 ? 'RECOVERED' : 'PARTIAL']);
                }
            }

            if (bccomp($preview['trip_loss'], '0.00', 2) > 0) {
                BoatLossLedger::query()->create([
                    'owner_id' => $trip->owner_id,
                    'boat_id' => $trip->boat_id,
                    'trip_id' => $trip->id,
                    'settlement_id' => $settlement->id,
                    'entry_type' => 'LOSS',
                    'amount' => $preview['trip_loss'],
                    'note' => 'Loss of trip '.$trip->trip_no.' carried forward',
                    'created_by' => $userId,
                    'created_at' => now(),
                ]);
            }

            if (bccomp($preview['loss_recovered'], '0.00', 2) > 0) {
                BoatLossLedger::query()->create([
                    'owner_id' => $trip->owner_id,
                    'boat_id' => $trip->boat_id,
                    'trip_id' => $trip->id,
                    'settlement_id' => $settlement->id,
                    'entry_type' => 'RECOVERY',
                    'amount' => '-'.ltrim($preview['loss_recovered'], '-'),
                    'note' => 'Loss recovered by trip '.$trip->trip_no,
                    'created_by' => $userId,
                    'created_at' => now(),
                ]);
            }

            $trip->update([
                'status' => 'SETTLED',
                'settled_at' => now(),
            ]);

            return $settlement;
        });
    }

    private function boatLossBalance(Trip $trip): string
    {
        $balance = '0.00';
        foreach (BoatLossLedger::query()->where('boat_id', $trip->boat_id)->get(['entry_type', 'amount']) as $entry) {
            $balance = bcadd($balance, (string) $entry->amount, 2);
        }

        return bccomp($balance, '0.00', 2) > 0 ? $balance : '0.00';
    }

    private function toCents(string $amount): string
    {
        return bcmul($amount, '100', 0);
    }

    private function fromCents(string $cents): string
    {
        return bcdiv($cents, '100', 2);
    }
}
