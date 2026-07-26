<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ReportController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'report_text' => 'required|string|min:10'
        ]);

        $user = auth()->user();
        $today = Carbon::today()->toDateString();

        // Cek apakah hari ini sudah buat laporan (Bisa di-update atau ditolak)
        // Kita buat sistemnya: 1 hari 1 laporan. Jika ngirim lagi, maka akan meng-update yang lama.
        $existingReport = DB::table('daily_reports')
            ->where('user_id', $user->id)
            ->where('date', $today)
            ->first();

        if ($existingReport) {
            DB::table('daily_reports')
                ->where('id', $existingReport->id)
                ->update([
                    'report_text' => $request->report_text,
                    'updated_at' => now()
                ]);
            return response()->json(['message' => 'Laporan harian berhasil diperbarui!'], 200);
        } else {
            DB::table('daily_reports')->insert([
                'user_id' => $user->id,
                'date' => $today,
                'report_text' => $request->report_text,
                'created_at' => now(),
                'updated_at' => now()
            ]);
            return response()->json(['message' => 'Laporan harian berhasil dikirim!'], 200);
        }
    }
}