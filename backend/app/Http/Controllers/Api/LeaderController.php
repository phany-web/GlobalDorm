<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Floor;
use Illuminate\Http\Request;

class LeaderController extends Controller
{
    public function index()
    {
        $leaders = User::where('role', 'leader')
            ->with(['floors.building.dorm'])
            ->get();
        return response()->json($leaders);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users',
            'password' => 'required|min:6',
            'phone' => 'nullable|string',
            'floor_ids' => 'nullable|array',
            'floor_ids.*' => 'exists:floors,id',
        ]);

        $leader = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => $request->password,
            'role' => 'leader',
            'phone' => $request->phone,
        ]);

        if (!empty($request->floor_ids)) {
            $leader->floors()->attach($request->floor_ids);
        }

        $leader->load(['floors.building.dorm']);
        return response()->json($leader, 201);
    }

    public function show(User $user)
    {
        if ($user->role !== 'leader') {
            return response()->json(['message' => 'Not a leader'], 404);
        }
        $user->load(['floors.building.dorm']);
        return response()->json($user);
    }

    public function update(Request $request, User $user)
    {
        $request->validate([
            'name' => 'sometimes|string|max:255',
            'phone' => 'nullable|string',
            'floor_ids' => 'nullable|array',
            'floor_ids.*' => 'exists:floors,id',
        ]);

        $user->update($request->only(['name', 'phone']));

        if ($request->has('floor_ids')) {
            $user->floors()->sync($request->floor_ids);
        }

        $user->load(['floors.building.dorm']);
        return response()->json($user);
    }

    public function destroy(User $user)
    {
        $user->floors()->detach();
        $user->delete();
        return response()->json(['message' => 'Leader deleted']);
    }
}