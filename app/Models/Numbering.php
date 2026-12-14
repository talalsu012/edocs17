<?php

namespace App\Models;

use App\Enums\NumberDirection;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

/**
 * تسلسل أرقام الصادر والوارد لكل جهة ولكل سنة، آمن مع الطلبات المتزامنة.
 */
#[Fillable(['unit_id', 'year', 'direction', 'last_no'])]
class Numbering extends Model
{
    protected $table = 'numbering';

    protected function casts(): array
    {
        return ['direction' => NumberDirection::class];
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    /**
     * يحجز الرقم التالي ويعيد [seq, year, formatted]
     *
     * @return array{seq:int, year:int, number:string}
     */
    public static function next(Unit $unit, NumberDirection $direction, ?int $year = null): array
    {
        $year ??= (int) now()->year;

        return DB::transaction(function () use ($unit, $direction, $year) {
            static::query()->insertOrIgnore([
                'unit_id' => $unit->id, 'year' => $year, 'direction' => $direction->value,
                'last_no' => 0, 'created_at' => now(), 'updated_at' => now(),
            ]);

            $row = static::query()
                ->where(['unit_id' => $unit->id, 'year' => $year, 'direction' => $direction->value])
                ->lockForUpdate()
                ->first();

            $row->increment('last_no');

            return [
                'seq' => $row->last_no,
                'year' => $year,
                'number' => static::format($unit, $year, $row->last_no, $direction),
            ];
        });
    }

    /**
     * صيغة الرقم من الإعدادات. الرموز: {prefix} {unit} {year} {month} {seq} {seq4}
     * الافتراضي: جك/م ب ش/2026/0153 — والوارد: جك/م ب ش/و/2026/0042
     * صيغة الشهر (كالنموذج المرفق): {unit}/{month}/{year}/{seq} ← أ ش ع/10/2026/4
     */
    public static function format(Unit $unit, int $year, int $seq, NumberDirection $direction = NumberDirection::Outgoing, ?int $month = null): string
    {
        $pattern = $direction === NumberDirection::Incoming
            ? Setting::get('number_pattern_in', '{prefix}/{unit}/و/{year}/{seq4}')
            : Setting::get('number_pattern_out', '{prefix}/{unit}/{year}/{seq4}');

        return strtr($pattern, [
            '{prefix}' => Setting::get('number_prefix', 'جك'),
            '{unit}' => $unit->code,
            '{year}' => (string) $year,
            '{month}' => (string) ($month ?? now()->month),
            '{seq4}' => str_pad((string) $seq, 4, '0', STR_PAD_LEFT),
            '{seq}' => (string) $seq,
        ]);
    }
}
