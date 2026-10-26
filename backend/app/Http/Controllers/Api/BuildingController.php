<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Building;
use Illuminate\Http\Request;

class BuildingController extends Controller
{
    public function index()
    {
        $buildings = Building::with(['dorm', 'floors.rooms.beds'])->get();
        return response()->json($buildings);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'dorm_id' => 'required|exists:dorms,id',
            'name' => 'required|string|max:255',
            'code' => 'nullable|string|unique:buildings',
            'total_floors' => 'nullable|integer',
            'description' => 'nullable|string',
        ]);

        if (empty($data['code'])) {
            $data['code'] = null;
        }

        $building = Building::create($data);
        return response()->json($building, 201);
    }

    public function show(Building $building)
    {
        $building->load(['dorm', 'floors.rooms.beds']);
        return response()->json($building);
    }

    public function update(Request $request, Building $building)
    {
        $data = $request->validate([
            'dorm_id' => 'sometimes|exists:dorms,id',
            'name' => 'sometimes|string|max:255',
            'code' => 'nullable|string|unique:buildings,code,' . $building->id,
            'total_floors' => 'nullable|integer',
            'description' => 'nullable|string',
            'is_active' => 'nullable|boolean',
        ]);

        $building->update($data);
        return response()->json($building);
    }

    public function destroy(Building $building)
    {
        $building->delete();
        return response()->json(['message' => 'Building deleted']);
    }
}