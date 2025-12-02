<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Donation;
use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class DonationController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'project_id' => 'required|exists:projects,id',
            'amount' => 'required|numeric|min:10000',
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
        ]);

        $project = Project::findOrFail($request->project_id);
        $treeQuantity = floor($request->amount / $project->cost_per_tree);
        $uniqueAmount = $request->amount + rand(100, 999);

        $donation = Donation::create([
            'user_id' => null,
            'project_id' => $request->project_id,
            'donor_name' => $request->name,
            'donor_email' => $request->email,
            'amount' => $uniqueAmount,
            'tree_quantity' => $treeQuantity,
            'status' => 'pending',
        ]);

        return response()->json([
            'message' => 'Data donasi berhasil dibuat. Silakan selesaikan pembayaran.',
            'donation' => $donation
        ], 201);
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