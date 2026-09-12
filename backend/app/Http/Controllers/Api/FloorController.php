<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Floor;
use Illuminate\Http\Request;

class FloorController extends Controller
{
    public function index()
    {
        $floors = Floor::with(['building.dorm', 'rooms.beds.student'])->get();
        return response()->json($floors);
    }

    public function store(Request $request)
    {
        $request->validate([
            'building_id' => 'required|exists:buildings,id',
            'name' => 'required|string|max:255',
            'code' => 'required|string|unique:floors',
            'gender' => 'required|in:male,female,mixed',
            'floor_number' => 'required|integer',
            'description' => 'nullable|string',
        ]);

        $floor = Floor::create($request->all());
        return response()->json($floor, 201);
    }

    public function show(Floor $floor)
    {
        $floor->load(['building.dorm', 'rooms.beds', 'leaders']);
        return response()->json($floor);
    }

    public function update(Request $request, Floor $floor)
    {
        $request->validate([
            'building_id' => 'sometimes|exists:buildings,id',
            'name' => 'sometimes|string|max:255',
            'code' => 'sometimes|string|unique:floors,code,' . $floor->id,
            'gender' => 'sometimes|in:male,female,mixed',
            'floor_number' => 'sometimes|integer',
            'description' => 'nullable|string',
            'is_active' => 'nullable|boolean',
        ]);

        $floor->update($request->all());
        return response()->json($floor);
    }

    public function destroy(Floor $floor)
    {
        $floor->delete();
        return response()->json(['message' => 'Floor deleted']);
    }
}