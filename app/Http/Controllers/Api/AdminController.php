<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Donation;
use App\Models\Project;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\ImageManagerStatic as Image;
use Illuminate\Support\Facades\Validator;

class AdminController extends Controller
{
    public function getPendingUsers()
    {
        $users = User::where('role', 'user')
            ->where('is_verified', false)
            ->latest()
            ->get();

        return response()->json($users);
    }

    // Verify User
    public function verifyUser($id)
    {
        $user = \App\Models\User::findOrFail($id);
        $user->update(['is_verified' => true]);

        return response()->json(['message' => "User {$user->name} berhasil diverifikasi."]);
    }

    public function index(Request $request)
    {
        $query = Project::latest();

        // Logika Pencarian
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('location', 'like', "%{$search}%");
            });
        }

        return response()->json($query->paginate(10));
    }

    public function show($id)
    {
        $project = Project::find($id);
        if (!$project) return response()->json(['message' => 'Not found'], 404);
        return response()->json($project);
    }

    public function dashboardStats()
    {
        // 1. Ringkasan Utama
        $totalProjects = Project::count();
        $totalDonations = Donation::where('status', 'paid')->sum('amount');
        $totalTrees = Donation::where('status', 'paid')->sum('tree_quantity');
        $totalDonors = Donation::where('status', 'paid')->distinct('donor_email')->count();

        // 2. Data Grafik (Donasi 6 Bulan Terakhir)
        $monthlyStats = Donation::select(
            DB::raw('DATE_FORMAT(created_at, "%Y-%m") as month'),
            DB::raw('SUM(amount) as total_amount')
        )
            ->where('status', 'paid')
            ->where('created_at', '>=', now()->subMonths(6))
            ->groupBy('month')
            ->orderBy('month')
            ->get();

        // 3. Aktivitas Terbaru (5 Donasi Terakhir)
        $recentDonations = Donation::with('project:id,title')
            ->where('status', 'paid')
            ->latest()
            ->take(5)
            ->get();

        return response()->json([
            'summary' => compact('totalProjects', 'totalDonations', 'totalTrees', 'totalDonors'),
            'chart' => $monthlyStats,
            'recent_activity' => $recentDonations
        ]);
    }

    // Membuat Project Baru
    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'image' => 'required|image|mimes:jpeg,png,jpg,webp|max:2048', // Validasi file
            'short_description' => 'required',
            'body' => 'required',
            'location' => 'required',
            'target_trees' => 'required|integer',
            'cost_per_tree' => 'required|integer',
            'partner_name' => 'required',
            'status' => 'in:active,pending,completed',
        ]);

        $validated['slug'] = Str::slug($request->title) . '-' . rand(1000, 9999);

        // Proses Gambar
        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $filename = time() . '.' . $file->getClientOriginalExtension();

            // Pastikan folder ada
            if (!Storage::disk('public')->exists('projects')) {
                Storage::disk('public')->makeDirectory('projects');
            }

            // Resize ke lebar 800px (tinggi menyesuaikan), kualitas 80%
            $img = Image::make($file->getRealPath());
            $img->resize(800, null, function ($constraint) {
                $constraint->aspectRatio();
                $constraint->upsize();
            })->save(storage_path('app/public/projects/' . $filename), 80);

            // Simpan URL lengkap (sesuaikan domain backend Anda)
            $validated['image_url'] = url('storage/projects/' . $filename);
        }

        $project = Project::create($validated);
        return response()->json(['message' => 'Berhasil', 'project' => $project]);
    }

    public function update(Request $request, $id)
    {
        $project = Project::findOrFail($id);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'short_description' => 'required|string',
            'body' => 'required',
            'location' => 'required|string',
            'target_trees' => 'required|integer',
            'cost_per_tree' => 'required|numeric',
            'partner_name' => 'required|string',
            'status' => 'in:active,completed,pending',
        ]);

        if ($request->title !== $project->title) {
            $validated['slug'] = Str::slug($request->title) . '-' . rand(1000, 9999);
        }

        // Kita abaikan input image jika ada, sesuai permintaan (hanya update data)

        $project->update($validated);

        return response()->json(['message' => 'Data proyek berhasil diperbarui', 'project' => $project]);
    }

    // Membuat Kabar Terbaru
    public function storeProjectUpdate(Request $request, $id)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'body' => 'required|string', // Isi kabar (bisa HTML dari Trix)
        ]);

        $project = Project::findOrFail($id);

        $update = $project->projectUpdates()->create([
            'title' => $request->title,
            'content' => $request->body,
        ]);

        return response()->json(['message' => 'Kabar terbaru berhasil dipublikasikan', 'data' => $update]);
    }

    // Soft Delete Project
    public function destroy(Project $project)
    {
        $project->delete(); // Ini akan melakukan soft delete karena Trait sudah dipasang
        return response()->json(['message' => 'Project berhasil dihapus (soft delete)']);
    }

    public function getProjectUpdates($id)
    {
        $project = Project::findOrFail($id);
        return response()->json($project->projectUpdates()->latest()->get());
    }

    public function updateDonationStatus(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'status' => 'required|string|in:paid,rejected', // paid = terima, rejected = tolak
            'admin_notes' => 'required_if:status,rejected|string|nullable', // Wajib isi alasan jika ditolak
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $donation = Donation::find($id);
        if (!$donation) return response()->json(['message' => 'Not found'], 404);

        $donation->status = $request->status;

        // Simpan alasan jika ada
        if ($request->status === 'rejected') {
            $donation->admin_notes = $request->admin_notes;
        } else {
            $donation->admin_notes = null; // Reset jika diterima
        }

        $donation->save();

        return response()->json(['message' => 'Status donasi berhasil diperbarui.', 'donation' => $donation]);
    }

    public function indexDonations(Request $request)
    {
        // Eager load 'project' dan 'user' untuk performa
        $query = Donation::with(['project:id,title', 'user:id,name,email'])
            ->latest(); // Urutkan dari yang terbaru

        // Fitur Filter (Opsional)
        if ($request->has('status') && $request->status != '') {
            $query->where('status', $request->status);
        }

        // Return pagination (10 per halaman)
        return response()->json($query->paginate(10));
    }

    public function showDonation($id)
    {
        $donation = Donation::with(['project', 'user'])->find($id);

        if (!$donation) {
            return response()->json(['message' => 'Data donasi tidak ditemukan.'], 404);
        }

        return response()->json($donation);
    }
}
