<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;

class ActivityLogController extends Controller
{
    public function index()
    {
        return view('logs', ['logs' => ActivityLog::with('user')->orderByDesc('id')->paginate(30)]);
    }

    /** Hanya menghapus log yang lebih tua dari 12 bulan; tindakan ini sendiri dicatat. */
    public function clear()
    {
        $n = ActivityLog::where('created_at', '<', now()->subMonths(12))->delete();
        ActivityLog::record('CLEAR_LOG', 'Log', "Menghapus {$n} log berumur > 12 bulan");

        return back()->with('ok', "{$n} log lama dihapus.");
    }
}
