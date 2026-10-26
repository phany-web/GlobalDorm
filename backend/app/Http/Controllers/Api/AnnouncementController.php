<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Notification;
use App\Models\Student;
use Illuminate\Http\Request;

class AnnouncementController extends Controller
{
    public function index(Request $request)
    {
        $query = Announcement::with(['creator', 'floor.building.dorm']);

        if ($request->user()->role === 'student') {
            $student = $request->user()->student;
            $floorId = $student->bed?->room?->floor_id;
            $query->where('is_published', true)
                ->where(function ($q) use ($floorId) {
                    $q->where('audience', 'all')
                        ->orWhere('audience', 'students');
                    if ($floorId) {
                        $q->orWhere(function ($q2) use ($floorId) {
                            $q2->where('audience', 'specific_floor')
                                ->where('floor_id', $floorId);
                        });
                    }
                });
        } elseif ($request->user()->role === 'leader') {
            $floorIds = $request->user()->floors()->pluck('floors.id');
            $query->where(function ($q) use ($floorIds) {
                $q->whereIn('audience', ['all', 'leaders'])
                    ->orWhere(function ($q2) use ($floorIds) {
                        $q2->where('audience', 'specific_floor')
                            ->whereIn('floor_id', $floorIds);
                    });
            });
        }

        $announcements = $query->orderBy('published_at', 'desc')->get();
        return response()->json($announcements);
    }

    public function store(Request $request)
    {
        if ($request->user()->role === 'student') {
            return response()->json(['message' => 'Unauthorized. Only staff can post announcements.'], 403);
        }
        $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'required|string',
            'audience' => 'nullable|in:all,students,leaders,specific_floor',
            'floor_id' => 'nullable|exists:floors,id',
            'is_published' => 'nullable|boolean',
        ]);

        $announcement = Announcement::create([
            'title' => $request->title,
            'content' => $request->content,
            'audience' => $request->audience ?? 'all',
            'floor_id' => $request->audience === 'specific_floor' ? $request->floor_id : null,
            'created_by' => $request->user()->id,
            'is_published' => $request->is_published ?? true,
            'published_at' => now(),
        ]);

        // Notify target users
        if ($request->audience === 'all' || $request->audience === 'students') {
            $students = Student::with('user')->get();
            foreach ($students as $student) {
                Notification::create([
                    'user_id' => $student->user_id,
                    'title' => $announcement->title,
                    'message' => $announcement->content,
                    'type' => 'announcement',
                ]);
            }
        }

        if ($request->audience === 'leaders') {
            $leaders = \App\Models\User::where('role', 'leader')->get();
            foreach ($leaders as $leader) {
                Notification::create([
                    'user_id' => $leader->id,
                    'title' => $announcement->title,
                    'message' => $announcement->content,
                    'type' => 'announcement',
                ]);
            }
        }

        if ($request->audience === 'specific_floor' && $request->floor_id) {
            $students = Student::whereHas('bed.room.floor', function ($q) use ($request) {
                $q->where('floors.id', $request->floor_id);
            })->with('user')->get();
            foreach ($students as $student) {
                Notification::create([
                    'user_id' => $student->user_id,
                    'title' => $announcement->title,
                    'message' => $announcement->content,
                    'type' => 'announcement',
                ]);
            }
        }

        $announcement->load(['creator', 'floor.building.dorm']);
        return response()->json($announcement, 201);
    }

    public function show(Announcement $announcement)
    {
        $announcement->load(['creator', 'floor.building.dorm']);
        return response()->json($announcement);
    }

    public function update(Request $request, Announcement $announcement)
    {
        $user = $request->user();
        if ($user->role === 'student') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }
        if ($user->role === 'leader' && $announcement->created_by !== $user->id) {
            return response()->json(['message' => 'Unauthorized to edit this announcement.'], 403);
        }

        $request->validate([
            'title' => 'sometimes|string|max:255',
            'content' => 'sometimes|string',
            'audience' => 'sometimes|in:all,students,leaders,specific_floor',
            'floor_id' => 'nullable|exists:floors,id',
            'is_published' => 'nullable|boolean',
        ]);

        $announcement->update($request->all());
        $announcement->load(['creator', 'floor.building.dorm']);
        return response()->json($announcement);
    }

    public function destroy(Request $request, Announcement $announcement)
    {
        $user = $request->user();
        if ($user->role === 'student') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }
        if ($user->role === 'leader' && $announcement->created_by !== $user->id) {
            return response()->json(['message' => 'Unauthorized to delete this announcement.'], 403);
        }

        $announcement->delete();
        return response()->json(['message' => 'Announcement deleted']);
    }
}