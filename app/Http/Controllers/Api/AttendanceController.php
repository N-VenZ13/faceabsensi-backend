<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class AttendanceController extends Controller
{
    // public function upload(Request $request)
    // {

    //     // 1. Validasi request
    //     $request->validate([
    //         'image' => 'required|image|mimes:jpeg,png,jpg|max:5120', // max 5MB
    //     ]);

    //     // 2. Simpan file ke folder 'public/attendances'
    //     if ($request->hasFile('image')) {
    //         $path = $request->file('image')->store('attendances', 'public');

    //         // Di sinilah nanti kita akan memanggil Python/AI
    //         // Untuk sekarang, kita kembalikan respon sukses
    //         return response()->json([
    //             'status' => 'success',
    //             'message' => 'Foto absensi berhasil diunggah',
    //             'path' => $path
    //         ], 200);
    //     }

    //     return response()->json(['status' => 'error', 'message' => 'Gagal upload'], 400);
    // }

    public function upload(Request $request)
    {
        $request->validate(['image' => 'required|image']);
        $user = auth()->user();

        // 1. Simpan foto
        $path = $request->file('image')->store('attendances', 'public');
        $fullPath = storage_path('app/public/' . $path);

        try {
            // 2. Tembak ke Python API
            $response = Http::timeout(30)->post('http://127.0.0.1:8001/verify', [
                'image_path' => $fullPath,
                'user_id' => $user->id
            ]);

            // 3. Cek hasil dari Python
            if ($response->successful() && $response->json('match') === true) {

                // --- LOGIC ABSENSI ---
                $today = Carbon::today()->toDateString();
                $now = Carbon::now()->toTimeString();

                // Cek apakah hari ini sudah absen masuk
                $attendance = DB::table('attendances')
                    ->where('user_id', $user->id)
                    ->where('date', $today)
                    ->first();

                if (!$attendance) {
                    // Absen Masuk
                    DB::table('attendances')->insert([
                        'user_id' => $user->id,
                        'date' => $today,
                        'check_in' => $now,
                        'photo_path' => $path,
                        'status' => 'hadir',
                        'created_at' => now(),
                        'updated_at' => now()
                    ]);
                    $pesan = "Absensi MASUK berhasil!";
                } else {
                    // Absen Pulang
                    DB::table('attendances')
                        ->where('id', $attendance->id)
                        ->update([
                            'check_out' => $now,
                            'updated_at' => now()
                        ]);
                    $pesan = "Absensi PULANG berhasil!";
                }

                return response()->json(['message' => $pesan], 200);
            } else {
                // Wajah tidak cocok
                return response()->json(['message' => 'Wajah tidak dikenali!'], 401);
            }
        } catch (\Exception $e) {
            return response()->json(['message' => 'Server AI sedang sibuk. Coba lagi.'], 500);
        }
    }

    public function history()
    {
        // Ambil user yang sedang login via Sanctum
        $user = auth()->user();

        // Ambil data absensi user tersebut, urutkan dari yang terbaru (descending)
        // Ambil 30 data terakhir (1 bulan)
        $attendances = \DB::table('attendances')
            ->where('user_id', $user->id)
            ->orderBy('date', 'desc')
            ->limit(30)
            ->get();

        // Ubah format agar mudah dibaca oleh Android
        $formattedHistory = $attendances->map(function ($item) {
            return [
                'id' => $item->id,
                // Ubah format tanggal Y-m-d menjadi '04 Feb 2025'
                'date' => \Carbon\Carbon::parse($item->date)->translatedFormat('d M Y'),
                'check_in' => $item->check_in ? date('H:i', strtotime($item->check_in)) : '-',
                'check_out' => $item->check_out ? date('H:i', strtotime($item->check_out)) : '-',
                'status' => ucfirst($item->status), // 'hadir' jadi 'Hadir'
            ];
        });

        return response()->json([
            'status' => 'success',
            'data' => $formattedHistory
        ], 200);
    }

    public function todayStatus()
    {
        $user = auth()->user();
        $today = \Carbon\Carbon::today()->toDateString();

        $attendance = \DB::table('attendances')
            ->where('user_id', $user->id)
            ->where('date', $today)
            ->first();

        if (!$attendance) {
            // Belum absen sama sekali
            return response()->json([
                'check_in' => null,
                'check_out' => null,
                'status_message' => 'ANDA BELUM ABSEN',
                'action_button' => 'ABSEN MASUK'
            ], 200);
        }

        if ($attendance->check_in && !$attendance->check_out) {
            // Sudah absen masuk, belum pulang
            return response()->json([
                'check_in' => date('H:i', strtotime($attendance->check_in)),
                'check_out' => null,
                'status_message' => 'SUDAH ABSEN MASUK',
                'action_button' => 'ABSEN PULANG'
            ], 200);
        }

        // Sudah absen lengkap
        return response()->json([
            'check_in' => date('H:i', strtotime($attendance->check_in)),
            'check_out' => date('H:i', strtotime($attendance->check_out)),
            'status_message' => 'ABSENSI SELESAI',
            'action_button' => 'SELESAI'
        ], 200);
    }
}
