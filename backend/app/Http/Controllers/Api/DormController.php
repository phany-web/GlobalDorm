<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Dorm;
use Illuminate\Http\Request;

class DormController extends Controller
{
    public function index()
    {
        $dorms = Dorm::with(['buildings.floors.rooms.beds'])->get();
        return response()->json($dorms);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'nullable|string|unique:dorms',
            'address' => 'nullable|string',
            'phone' => 'nullable|string',
            'email' => 'nullable|email',
            'description' => 'nullable|string',
        ]);

        if (empty($data['code'])) {
            $data['code'] = null;
        }

        $dorm = Dorm::create($data);
        return response()->json($dorm, 201);
    }

    public function show(Dorm $dorm)
    {
        $dorm->load(['buildings.floors.rooms.beds']);
        return response()->json($dorm);
    }

    public function update(Request $request, Dorm $dorm)
    {
        $data = $request->validate([
            'name' => 'sometimes|string|max:255',
            'code' => 'nullable|string|unique:dorms,code,' . $dorm->id,
            'address' => 'nullable|string',
            'phone' => 'nullable|string',
            'email' => 'nullable|email',
            'description' => 'nullable|string',
            'is_active' => 'nullable|boolean',
        ]);

        $dorm->update($data);
        return response()->json($dorm);
    }

    public function destroy(Dorm $dorm)
    {
        $dorm->delete();
        return response()->json(['message' => 'Dorm deleted']);
    }
}