<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Room;
use Illuminate\Http\Request;

class RoomController extends Controller
{
    public function index()
    {
        $rooms = Room::with(['floor.building.dorm', 'beds'])->get();
        return response()->json($rooms);
    }

    public function store(Request $request)
    {
        $request->validate([
            'floor_id' => 'required|exists:floors,id',
            'room_number' => 'required|string|max:255',
            'code' => 'required|string|unique:rooms',
            'capacity' => 'required|integer|min:1',
            'monthly_rent' => 'nullable|numeric|min:0',
            'description' => 'nullable|string',
        ]);

        $room = Room::create($request->all());
        return response()->json($room, 201);
    }

    public function show(Room $room)
    {
        $room->load(['floor.building.dorm', 'beds.student.user']);
        return response()->json($room);
    }

    public function update(Request $request, Room $room)
    {
        $request->validate([
            'floor_id' => 'sometimes|exists:floors,id',
            'room_number' => 'sometimes|string|max:255',
            'code' => 'sometimes|string|unique:rooms,code,' . $room->id,
            'capacity' => 'sometimes|integer|min:1',
            'monthly_rent' => 'nullable|numeric|min:0',
            'description' => 'nullable|string',
            'is_active' => 'nullable|boolean',
        ]);

        $room->update($request->all());
        return response()->json($room);
    }

    public function destroy(Room $room)
    {
        $room->delete();
        return response()->json(['message' => 'Room deleted']);
    }
}