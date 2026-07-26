<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class AttendanceController extends Controller
{
    // Fungsi Haversine untuk GPS (Tetap Sama)
    private function calculateDistance($lat1, $lon1, $lat2, $lon2)
    {
        $earthRadius = 6371000;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) * sin($dLat / 2) + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) * sin($dLon / 2);
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        return $earthRadius * $c;
    }

    public function upload(Request $request)
    {
        $request->validate([
            'image' => 'required|image',
            'lat' => 'required|numeric',
            'long' => 'required|numeric',
            'type' => 'required|in:in,out'
        ]);

        $user = auth()->user();
        
        // PAKSA MENGGUNAKAN ZONA WAKTU JAKARTA (WIB)
        $now = Carbon::now('Asia/Jakarta');
        $today = $now->toDateString();

        // 1. CEK SETTING KANTOR
        $setting = DB::table('office_settings')->first();
        if (!$setting) {
            return response()->json(['message' => 'Pengaturan kantor belum diisi.'], 400);
        }

        // Cek Jarak GPS
        $distance = $this->calculateDistance($request->lat, $request->long, $setting->office_latitude, $setting->office_longitude);
        if ($distance > $setting->max_radius_meters) {
            return response()->json(['message' => 'Anda berada di luar jangkauan kantor! (Jarak: ' . round($distance) . 'm)'], 400);
        }

        // 2. CEK WAJAH (PYTHON AI)
        $path = $request->file('image')->store('attendances', 'public');
        $fullPath = storage_path('app/public/' . $path);

        try {
            $response = Http::timeout(30)->post('http://127.0.0.1:8001/verify', [
                'image_path' => $fullPath,
                'user_id' => $user->id
            ]);

            if (!$response->successful() || $response->json('match') !== true) {
                return response()->json(['message' => 'Wajah tidak cocok atau tidak dikenali.'], 401);
            }
        } catch (\Exception $e) {
            return response()->json(['message' => 'Sistem AI sedang sibuk. Coba lagi.'], 500);
        }

        // 3. LOGIC SIMPAN ABSEN & HITUNG WAKTU
        $attendance = DB::table('attendances')->where('user_id', $user->id)->where('date', $today)->first();
        $isWeekend = $now->isWeekend();

        if ($request->type === 'in') {
            // =========================
            // ABSEN MASUK
            // =========================
            if ($attendance && $attendance->check_in_time) {
                return response()->json(['message' => 'Anda sudah absen masuk hari ini.'], 400);
            }

            // Hitung Telat dengan Tepat (Gabungkan Tanggal Hari ini + Jam Shift)
            $shiftStartStr = $isWeekend ? $setting->weekend_in : $setting->weekday_in;
            $shiftStart = Carbon::parse($today . ' ' . $shiftStartStr, 'Asia/Jakarta');
            
            $lateMinutes = 0;
            if ($now->greaterThan($shiftStart)) {
                $diff = $now->diffInMinutes($shiftStart);
                if ($diff > $setting->tolerance_minutes) {
                    $lateMinutes = $diff; // Hanya dicatat telat jika melewati batas toleransi
                }
            }

            DB::table('attendances')->insert([
                'user_id' => $user->id,
                'date' => $today,
                'check_in_time' => $now->toTimeString(),
                'check_in_lat' => $request->lat,
                'check_in_long' => $request->long,
                'check_in_photo' => $path,
                'late_minutes' => $lateMinutes,
                'status' => 'hadir',
                'is_valid' => false, // STATUS MENUNGGU VALIDASI ADMIN!
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            return response()->json(['message' => 'Absen Masuk Berhasil!'], 200);

        } else {
            // =========================
            // ABSEN PULANG
            // =========================
            if (!$attendance) {
                return response()->json(['message' => 'Anda belum absen masuk.'], 400);
            }

            // Hitung Lembur (Overtime)
            $overtimeMinutes = 0;
            if ($isWeekend) {
                // Sabtu/Minggu dihitung lembur penuh sejak jam masuk
                $checkInTime = Carbon::parse($today . ' ' . $attendance->check_in_time, 'Asia/Jakarta');
                $overtimeMinutes = $now->diffInMinutes($checkInTime);
            } else {
                // Senin-Jumat lembur dihitung jika lewat jam 19:00
                $overtimeStart = Carbon::parse($today . ' ' . $setting->weekday_overtime_start, 'Asia/Jakarta');
                if ($now->greaterThan($overtimeStart)) {
                    $overtimeMinutes = $now->diffInMinutes($overtimeStart);
                }
            }

            DB::table('attendances')
                ->where('id', $attendance->id)
                ->update([
                    'check_out_time' => $now->toTimeString(),
                    'check_out_lat' => $request->lat,
                    'check_out_long' => $request->long,
                    'check_out_photo' => $path,
                    'overtime_minutes' => $overtimeMinutes,
                    'is_valid' => false, // Tetap false sampai divalidasi admin
                    'updated_at' => $now,
                ]);

            return response()->json(['message' => 'Absen Pulang Berhasil!'], 200);
        }
    }

    // Fungsi todayStatus & history (TETAP SAMA SEPERTI SEBELUMNYA)
    public function todayStatus()
    {
        $user = auth()->user();
        $today = Carbon::today('Asia/Jakarta')->toDateString();

        $attendance = DB::table('attendances')->where('user_id', $user->id)->where('date', $today)->first();

        if (!$attendance || !$attendance->check_in_time) {
            return response()->json(['check_in' => null, 'check_out' => null, 'status_message' => 'ANDA BELUM ABSEN', 'action_button' => 'ABSEN MASUK'], 200);
        }
        if ($attendance->check_in_time && !$attendance->check_out_time) {
            return response()->json(['check_in' => date('H:i', strtotime($attendance->check_in_time)), 'check_out' => null, 'status_message' => 'SUDAH ABSEN MASUK', 'action_button' => 'ABSEN PULANG'], 200);
        }
        return response()->json(['check_in' => date('H:i', strtotime($attendance->check_in_time)), 'check_out' => date('H:i', strtotime($attendance->check_out_time)), 'status_message' => 'ABSENSI SELESAI', 'action_button' => 'SELESAI'], 200);
    }

    public function history()
    {
        $user = auth()->user();
        $attendances = DB::table('attendances')->where('user_id', $user->id)->orderBy('date', 'desc')->limit(30)->get();
        $reports = DB::table('daily_reports')->where('user_id', $user->id)->get()->keyBy('date');

        $formattedHistory = $attendances->map(function ($item) use ($reports) {
            $reportText = isset($reports[$item->date]) ? $reports[$item->date]->report_text : "Tidak ada laporan";
            
            // Tambahkan tulisan (Menunggu Validasi) jika is_valid = 0
            $statusFinal = $item->is_valid ? ucfirst($item->status) : 'Menunggu Validasi';

            return [
                'id' => $item->id,
                'date_raw' => $item->date,
                'date' => Carbon::parse($item->date)->translatedFormat('d M Y'),
                'check_in' => $item->check_in_time ? date('H:i', strtotime($item->check_in_time)) : '-',
                'check_out' => $item->check_out_time ? date('H:i', strtotime($item->check_out_time)) : '-',
                'status' => $statusFinal,
                'late_minutes' => $item->late_minutes,
                'overtime_minutes' => $item->overtime_minutes,
                'report' => $reportText
            ];
        });

        return response()->json(['status' => 'success', 'data' => $formattedHistory], 200);
    }
}