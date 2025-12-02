<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Donation;
use App\Models\Project;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function index()
    {
        $activeProjects = Project::where('status', 'active')->latest()->take(3)->get();
        $completedProjects = Project::where('status', 'completed')->latest()->take(3)->get();
        $pendingProjects = Project::where('status', 'pending')->latest()->take(3)->get();
        $totalTreesPlanted = Donation::where('status', 'paid')->sum('tree_quantity');
        $totalDonors = Donation::where('status', 'paid')->distinct('donor_name')->count();

        return response()->json([
            'active_projects' => $activeProjects,
            'completed_projects' => $completedProjects,
            'pending_projects' => $pendingProjects,
            'total_trees_planted' => $totalTreesPlanted,
            'total_donors' => $totalDonors,
        ]);
    }
}