<?php

namespace App\Services;

use App\Models\KartuKeluarga;
use App\Models\PembelianBeras;
use Carbon\Carbon;

class BerasQuotaService
{
    public const MAX_PER_WEEK = 2;

    public function getWeekKey(?Carbon $date = null): string
    {
        $date = $date ?? Carbon::now();
        return $date->format('o-\WW');
    }

    public function getQuotaStatus(KartuKeluarga $kk): array
    {
        $now = Carbon::now();
        $currentWeek = $this->getWeekKey($now);
        $nextWeek = $this->getWeekKey($now->copy()->addWeek());

        $currentUsed = PembelianBeras::where('kartu_keluarga_id', $kk->id)
            ->where('minggu_kuota', $currentWeek)
            ->count();

        $nextUsed = PembelianBeras::where('kartu_keluarga_id', $kk->id)
            ->where('minggu_kuota', $nextWeek)
            ->count();

        $currentRemaining = max(0, self::MAX_PER_WEEK - $currentUsed);
        $nextRemaining = max(0, self::MAX_PER_WEEK - $nextUsed);

        $eligibleTargetWeek = null;
        if ($currentRemaining > 0) {
            $eligibleTargetWeek = $currentWeek;
        } elseif ($nextRemaining > 0) {
            $eligibleTargetWeek = $nextWeek;
        }

        $previousWeeks = PembelianBeras::where('kartu_keluarga_id', $kk->id)
            ->where('minggu_kuota', '<', $currentWeek)
            ->selectRaw('minggu_kuota, COUNT(*) as total')
            ->groupBy('minggu_kuota')
            ->orderByDesc('minggu_kuota')
            ->limit(10)
            ->get();

        return [
            'current_week' => $currentWeek,
            'next_week' => $nextWeek,
            'current_used' => $currentUsed,
            'current_remaining' => $currentRemaining,
            'next_used' => $nextUsed,
            'next_remaining' => $nextRemaining,
            'already_claimed_next_week' => $nextUsed > 0,
            'eligible_target_week' => $eligibleTargetWeek,
            'previous_weeks' => $previousWeeks,
        ];
    }
}
