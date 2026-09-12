<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Bed;
use Illuminate\Http\Request;

class BedController extends Controller
{
    public function index()
    {
        $beds = Bed::with(['room.floor.building.dorm', 'student.user'])->get();
        return response()->json($beds);
    }

    public function store(Request $request)
    {
        $request->validate([
            'room_id' => 'required|exists:rooms,id',
            'bed_number' => 'required|string|max:255',
            'code' => 'required|string|unique:beds',
        ]);

        $bed = Bed::create($request->all());
        return response()->json($bed, 201);
    }

    public function show(Bed $bed)
    {
        $bed->load(['room.floor.building.dorm', 'student.user']);
        return response()->json($bed);
    }

    public function update(Request $request, Bed $bed)
    {
        $request->validate([
            'room_id' => 'sometimes|exists:rooms,id',
            'bed_number' => 'sometimes|string|max:255',
            'code' => 'sometimes|string|unique:beds,code,' . $bed->id,
            'status' => 'sometimes|in:available,occupied,maintenance',
        ]);

        $bed->update($request->all());
        return response()->json($bed);
    }

    public function destroy(Bed $bed)
    {
        $bed->delete();
        return response()->json(['message' => 'Bed deleted']);
    }
}