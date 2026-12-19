<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Area;
use App\Models\Odp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AreaController extends Controller
{
    private function validated(Request $r, ?int $ignore = null): array
    {
        return $r->validate(
            ['name' => ['required', 'string', 'max:60', Rule::unique('areas', 'name')->ignore($ignore)]],
            [
                'name.required' => 'Nama area wajib diisi.',
                'name.max' => 'Nama area maksimal 60 karakter.',
                'name.unique' => 'Nama area sudah ada.',
            ]
        );
    }

    public function store(Request $r)
    {
        $d = $this->validated($r);
        $area = Area::create(['name' => $d['name']]);
        ActivityLog::record('CREATE_AREA', $area->name, 'Menambah area');
        return back()->with('ok', "Area {$area->name} ditambahkan.")->with('area_open', true);
    }

    public function update(Request $r, Area $area)
    {
        $d = $this->validated($r, $area->id);
        $old = $area->name;
        DB::transaction(function () use ($area, $d, $old) {
            Odp::withTrashed()->where('area', $old)->update(['area' => $d['name']]);
            $area->update(['name' => $d['name']]);
            ActivityLog::record('UPDATE_AREA', $d['name'], "Mengubah nama area dari {$old}");
        });
        return back()->with('ok', "Area diubah menjadi {$d['name']}.")->with('area_open', true);
    }

    public function destroy(Area $area)
    {
        $n = Odp::withTrashed()->where('area', $area->name)->count();
        if ($n > 0) {
            return back()->withErrors([
                'name' => "Area {$area->name} masih dipakai {$n} ODP (termasuk di recycle bin). Pindahkan ODP-nya ke area lain terlebih dahulu.",
            ])->with('area_open', true);
        }
        $area->delete();
        ActivityLog::record('DELETE_AREA', $area->name, 'Menghapus area');
        return back()->with('ok', "Area {$area->name} dihapus.")->with('area_open', true);
    }
}