<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Odp extends Model
{
    use SoftDeletes;

    public const STATUSES = ['ACTIVE', 'MAINTENANCE', 'FAULT', 'OFFLINE', 'EMPTY'];

    public const RATIOS = ['1:4', '1:8', '1:16'];

    protected $guarded = [];

    public function customers()
    {
        return $this->hasMany(Customer::class);
    }

    public static function ratioNum(?string $r): int
    {
        return ($r && $r !== 'NONE') ? (int) (explode(':', $r)[1] ?? 0) : 0;
    }

    public static function like(string $s): string
    {
        return '%'.addcslashes($s, '%_\\').'%';
    }

    public function getCapacityAttribute(): int
    {
        return self::ratioNum($this->splitter1_ratio) + self::ratioNum($this->splitter2_ratio);
    }

    public function getUsedAttribute(): int
    {
        if (isset($this->attributes['customers_count'])) {
            return (int) $this->attributes['customers_count'];
        }

        return $this->relationLoaded('customers') ? $this->customers->count() : $this->customers()->count();
    }

    public function getFreeAttribute(): int
    {
        return max(0, $this->capacity - $this->used);
    }

    public function getPercentAttribute(): int
    {
        return $this->capacity ? (int) round($this->used / $this->capacity * 100) : 0;
    }

    public function badge(): string
    {
        return [
            'ACTIVE' => 'border border-emerald-500/30 bg-emerald-500/10 text-emerald-700',
            'MAINTENANCE' => 'border border-amber-500/30 bg-amber-500/10 text-amber-700',
            'FAULT' => 'border border-rose-500/30 bg-rose-500/10 text-rose-700',
            'OFFLINE' => 'border border-slate-500/30 bg-slate-500/10 text-zinc-600',
            'EMPTY' => 'border border-slate-500/30 bg-slate-500/10 text-zinc-600',
        ][$this->status] ?? 'bg-neutral-100';
    }

    /** Satu grup = Area + PON + Lantai. Area kosong (data lama) dianggap satu grup sendiri. */
public function scopeInGroup($q, ?string $area, string $pon, int $lantai)
{
    return $q->where('pon', $pon)->where('lantai', $lantai)
        ->when(
            $area === null || $area === '',
            fn ($q) => $q->whereNull('area'),
            fn ($q) => $q->where('area', $area)
        );
}

    public function scopeFilter($q, $r)
{
    return $q
        ->when($r->filled('pon'), fn ($q) => $q->where('pon', $r->input('pon')))
        ->when($r->filled('lantai'), fn ($q) => $q->where('lantai', (int) $r->input('lantai')))
        ->when($r->filled('area'), fn ($q) => $r->input('area') === '__none'
            ? $q->whereNull('area')
            : $q->where('area', $r->input('area')))
        ->when($r->filled('q'), function ($q) use ($r) {
            $like = self::like($r->input('q'));
            $q->where(fn ($w) => $w->where('nama', 'like', $like)
                ->orWhere('lokasi', 'like', $like)
                ->orWhere('pon', 'like', $like)
                ->orWhere('area', 'like', $like)
                ->orWhereHas('customers', fn ($c) => $c->where('name', 'like', $like)->orWhere('customer_code', 'like', $like)));
        });
    }
}
