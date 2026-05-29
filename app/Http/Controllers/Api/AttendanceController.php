<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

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

        // 1. Simpan foto sementara di storage
        $path = $request->file('image')->store('attendances', 'public');
        $fullPath = storage_path('app/public/' . $path);

        // 2. Panggil API Python (Face Recognition Service)
        // Kita kirim path foto dan ID user (asumsi ID didapat dari user yang sedang login)
        // Tambahkan 'timeout' => 30 detik agar tidak putus di tengah jalan
        $response = Http::timeout(30)->post('http://127.0.0.1:8001/verify', [
            'image_path' => $fullPath,
            'user_id' => auth()->id()
        ]);

        if ($response->successful() && $response->json('match') === true) {
            // 3. JIKA WAJAH COCOK -> Simpan data absensi ke DB MySQL
            // (Anda bisa menambahkan logic Simpan Absensi di sini)

            return response()->json([
                'status' => 'success',
                'message' => 'Absensi Berhasil, Wajah Terverifikasi',
                'distance' => $response->json('distance')
            ], 200);
        } else {
            // 4. JIKA TIDAK COCOK
            return response()->json([
                'status' => 'error',
                'message' => 'Wajah tidak dikenali atau tidak cocok'
            ], 401);
        }
    }
}
