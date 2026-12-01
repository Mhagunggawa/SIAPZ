<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class TransactionSummaryHelper
{
    /**
     * Parse input tanggal format Y-m-d secara aman; kembalikan null jika kosong atau tidak valid.
     */
    public static function parseDate(?string $value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }

        try {
            $parsed = Carbon::createFromFormat('Y-m-d', $value);

            return $parsed && $parsed->format('Y-m-d') === $value ? $value : null;
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Terapkan filter rentang tanggal (jika diisi) atau fallback filter tahun/bulan pada query.
     */
    public static function applyDateFilter(
        Builder $query,
        Request $request,
        string $dateColumn,
        ?int $tahun = null,
        mixed $bulan = null,
        ?string $yearColumn = null,
        ?string $monthColumn = null
    ): Builder {
        $start = self::parseDate($request->query('tanggal_mulai'));
        $end = self::parseDate($request->query('tanggal_selesai'));

        if ($start !== null || $end !== null) {
            if ($start !== null) {
                $query->whereDate($dateColumn, '>=', $start);
            }
            if ($end !== null) {
                $query->whereDate($dateColumn, '<=', $end);
            }

            return $query;
        }

        if ($tahun) {
            $yearColumn ? $query->where($yearColumn, $tahun) : $query->whereYear($dateColumn, $tahun);
        }

        if ($bulan) {
            $monthColumn ? $query->where($monthColumn, $bulan) : $query->whereMonth($dateColumn, $bulan);
        }

        return $query;
    }

    /**
     * Cek apakah tanggal (Carbon/string) masuk dalam rentang tanggal pada request.
     */
    public static function matchesDateRange(mixed $date, Request $request): bool
    {
        $start = self::parseDate($request->query('tanggal_mulai'));
        $end = self::parseDate($request->query('tanggal_selesai'));

        if ($start === null && $end === null) {
            return true;
        }

        if ($date === null || $date === '') {
            return false;
        }

        $dateStr = $date instanceof \DateTimeInterface
            ? $date->format('Y-m-d')
            : Carbon::parse((string) $date)->format('Y-m-d');

        if ($start !== null && $dateStr < $start) {
            return false;
        }

        if ($end !== null && $dateStr > $end) {
            return false;
        }

        return true;
    }

    /**
     * Hitung total nominal dan jumlah penerimaan dari query terfilter (sebelum pagination).
     *
     * @return array{total_nominal: float, jumlah_penerimaan: int, jumlah_transaksi: int}
     */
    public static function summarizeQuery(
        Builder $query,
        string $amountExpression,
        ?string $receiptConditionSql = null
    ): array {
        $countExpr = $receiptConditionSql
            ? "COALESCE(SUM(CASE WHEN {$receiptConditionSql} THEN 1 ELSE 0 END), 0)"
            : 'COUNT(*)';

        $row = (clone $query)->toBase()
            ->selectRaw("COALESCE(SUM({$amountExpression}), 0) as total_nominal, {$countExpr} as jumlah_penerimaan, COUNT(*) as jumlah_transaksi")
            ->first();

        return [
            'total_nominal' => (float) ($row->total_nominal ?? 0),
            'jumlah_penerimaan' => (int) ($row->jumlah_penerimaan ?? 0),
            'jumlah_transaksi' => (int) ($row->jumlah_transaksi ?? 0),
        ];
    }

    /**
     * Format nominal ke mata uang Rupiah (contoh: Rp15.000.000).
     */
    public static function formatRupiah(float|int|string|null $amount): string
    {
        $numeric = (float) ($amount ?? 0);
        $prefix = $numeric < 0 ? '-Rp' : 'Rp';

        return $prefix . number_format(abs($numeric), 0, ',', '.');
    }
}
