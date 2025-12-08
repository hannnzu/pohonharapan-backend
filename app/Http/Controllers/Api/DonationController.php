<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Donation;
use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Intervention\Image\ImageManagerStatic as Image;

class DonationController extends Controller
{
    public function store(Request $request)
    {
        // 1. Validasi Input
        $validator = Validator::make($request->all(), [
            'project_id' => 'required|exists:projects,id',
            'amount' => 'required|numeric|min:10000',
            'payment_proof' => 'required|image|max:2048', // Bukti transfer wajib
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $user = auth()->guard('api')->user();

        // 2. Cek Donasi Pending (Mencegah Spam)
        $existingPending = Donation::where('user_id', $user->id)
            ->where('project_id', $request->project_id)
            ->where('status', 'pending')
            ->first();

        if ($existingPending) {
            return response()->json([
                'message' => 'Anda masih memiliki donasi pending di proyek ini. Harap tunggu verifikasi.'
            ], 403);
        }

        // 3. Logika Bisnis (Hitung Pohon & Kode Unik)
        $project = Project::findOrFail($request->project_id);

        // Hitung jumlah pohon otomatis berdasarkan harga
        $treeQuantity = floor($request->amount / $project->cost_per_tree);

        // Tambahkan kode unik (3 digit acak) agar mudah dicek di mutasi bank
        // Simpan nilai asli di kolom lain jika perlu, tapi biasanya langsung ditambahkan
        $uniqueCode = rand(100, 999);
        $totalAmount = $request->amount + $uniqueCode;

        if ($request->hasFile('payment_proof')) {
            $file = $request->file('payment_proof');
            $filename = time() . '.' . $file->getClientOriginalExtension();
            // Pastikan folder ada
            if (!Storage::disk('public')->exists('proofs')) {
                Storage::disk('public')->makeDirectory('proofs');
            }
            // Resize ke lebar 800px (tinggi menyesuaikan), kualitas 80%
            $img = Image::make($file->getRealPath());
            $img->resize(800, null, function ($constraint) {
                $constraint->aspectRatio();
                $constraint->upsize();
            })->save(storage_path('app/public/proofs/' . $filename), 80);
            // Simpan URL lengkap (sesuaikan domain backend Anda)
            $path = 'proofs/' . $filename;
        }

        // 5. Simpan ke Database
        $donation = Donation::create([
            'user_id' => $user->id,
            'project_id' => $request->project_id,
            'donor_name' => $user->name,
            'donor_email' => $user->email,
            'amount' => $totalAmount, // Simpan nominal + kode unik
            'tree_quantity' => $treeQuantity,
            'status' => 'pending',
            'payment_proof' => $path ? url('storage/' . $path) : null,
        ]);

        return response()->json([
            'message' => 'Donasi berhasil! Mohon transfer sesuai nominal unik.',
            'donation' => $donation,
            'unique_code' => $uniqueCode // Info kode unik ke frontend
        ], 201);
    }

    public function myDonations()
    {
        $user = auth()->guard('api')->user();
        $donations = Donation::with('project')
            ->where('user_id', $user->id)
            ->latest()
            ->get();

        return response()->json(['data' => $donations]);
    }


    public function uploadProof(Request $request, Donation $donation)
    {
        $request->validate([
            'payment_proof' => 'required|image|mimes:jpeg,png,jpg|max:2048',
        ]);

        if ($request->hasFile('payment_proof')) {
            $path = $request->file('payment_proof')->store('proofs', 'public');
            $donation->update(['payment_proof' => $path]);
        }

        return response()->json([
            'message' => 'Bukti pembayaran berhasil diunggah. Donasi Anda akan segera kami verifikasi.',
            'donation' => $donation
        ]);
    }
}
