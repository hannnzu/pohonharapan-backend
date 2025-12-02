<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Project;
use App\Models\Donation;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class AdminController extends Controller
{
    public function index()
    {
        $projects = Project::paginate(10);
        return response()->json($projects);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'title' => 'required|string|max:255|unique:projects',
            'short_description' => 'required|string|max:255',
            'body' => 'required|string',
            'location' => 'required|string|max:255',
            'target_trees' => 'required|numeric|min:0',
            'cost_per_tree' => 'required|numeric|min:0',
            'partner_name' => 'required|string|max:255',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'status' => 'required|string|in:active,pending,completed',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $project = Project::create([
            'title' => $request->title,
            'slug' => Str::slug($request->title),
            'short_description' => $request->short_description,
            'body' => $request->body,
            'location' => $request->location,
            'target_trees' => $request->target_trees,
            'cost_per_tree' => $request->cost_per_tree,
            'partner_name' => $request->partner_name,
            'collected_amount' => 0,
            'start_date' => $request->start_date,
            'end_date' => $request->end_date,
            'status' => $request->status,
        ]);

        return response()->json(['message' => 'Project created successfully', 'project' => $project], 201);
    }

    public function show($id)
    {
        $project = Project::find($id);

        if (!$project) {
            return response()->json(['message' => 'Project not found'], 404);
        }

        return response()->json($project);
    }

    public function update(Request $request, $id)
    {
        $project = Project::find($id);

        if (!$project) {
            return response()->json(['message' => 'Project not found'], 404);
        }

        $validator = Validator::make($request->all(), [
            'title' => 'required|string|max:255|unique:projects,title,' . $id,
            'short_description' => 'required|string|max:255',
            'body' => 'required|string',
            'location' => 'required|string|max:255',
            'target_trees' => 'required|numeric|min:0',
            'cost_per_tree' => 'required|numeric|min:0',
            'partner_name' => 'required|string|max:255',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'status' => 'required|string|in:active,pending,completed',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $project->update([
            'title' => $request->title,
            'slug' => Str::slug($request->title),
            'short_description' => $request->short_description,
            'body' => $request->body,
            'location' => $request->location,
            'target_trees' => $request->target_trees,
            'cost_per_tree' => $request->cost_per_tree,
            'partner_name' => $request->partner_name,
            'start_date' => $request->start_date,
            'end_date' => $request->end_date,
            'status' => $request->status,
        ]);

        return response()->json(['message' => 'Project updated successfully', 'project' => $project]);
    }

    public function destroy($id)
    {
        $project = Project::find($id);

        if (!$project) {
            return response()->json(['message' => 'Project not found'], 404);
        }

        $project->delete();

        return response()->json(['message' => 'Project deleted successfully']);
    }

    public function indexDonations()
    {
        $donations = Donation::with('project')->paginate(10);
        return response()->json($donations);
    }

    public function showDonation($id)
    {
        $donation = Donation::with('project')->find($id);

        if (!$donation) {
            return response()->json(['message' => 'Donation not found'], 404);
        }

        return response()->json($donation);
    }

    public function updateDonationStatus(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'status' => 'required|string|in:paid,pending,failed',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $donation = Donation::find($id);

        if (!$donation) {
            return response()->json(['message' => 'Donation not found'], 404);
        }

        $donation->status = $request->status;
        $donation->save();

        return response()->json(['message' => 'Donation status updated successfully', 'donation' => $donation]);
    }

    public function dashboardStats()
    {
        $totalProjects = Project::count();
        $totalDonations = Donation::count();
        $totalCollectedAmount = Donation::where('status', 'approved')->sum('amount');
        $activeProjects = Project::where('status', 'active')->count();
        $completedProjects = Project::where('status', 'completed')->count();

        return response()->json([
            'total_projects' => $totalProjects,
            'total_donations' => $totalDonations,
            'total_collected_amount' => $totalCollectedAmount,
            'active_projects' => $activeProjects,
            'completed_projects' => $completedProjects,
        ]);
    }
}