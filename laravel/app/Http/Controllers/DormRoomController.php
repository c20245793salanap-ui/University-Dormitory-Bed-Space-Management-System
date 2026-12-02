<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDormRoomRequest;
use App\Http\Requests\UpdateDormRoomRequest;
use App\Models\DormBuilding;
use App\Models\DormRoom;
use App\Services\DormitoryService;
use Illuminate\Http\JsonResponse;

class DormRoomController extends Controller
{
    public function index(): JsonResponse
    {
        $rooms = DormRoom::query()
            ->with('dormBuilding:id,name,code')
            ->withCount('bedSlots')
            ->orderBy('dorm_building_id')
            ->orderBy('room_number')
            ->paginate(20);

        return response()->json($rooms);
    }

    public function create(): JsonResponse
    {
        $buildings = DormBuilding::query()
            ->where('status', 'active')
            ->orderBy('name')
            ->get(['id', 'code', 'name']);

        return response()->json(['data' => ['buildings' => $buildings]]);
    }

    public function store(
        StoreDormRoomRequest $request,
        DormitoryService $dormitoryService,
    ): JsonResponse {
        $room = $dormitoryService->createRoom($request->validated());

        return response()->json(['data' => $room], 201);
    }

    public function show(DormRoom $dormRoom): JsonResponse
    {
        return response()->json([
            'data' => $dormRoom->load('dormBuilding:id,name,code', 'bedSlots'),
        ]);
    }

    public function update(
        UpdateDormRoomRequest $request,
        DormRoom $dormRoom,
        DormitoryService $dormitoryService,
    ): JsonResponse {
        $room = $dormitoryService->updateRoom($dormRoom, $request->validated());

        return response()->json(['data' => $room]);
    }

    public function destroy(DormRoom $dormRoom, DormitoryService $dormitoryService): JsonResponse
    {
        if (! $dormitoryService->deleteRoom($dormRoom)) {
            return response()->json([
                'message' => 'Rooms with contract history cannot be deleted.',
            ], 409);
        }

        return response()->json(null, 204);
    }
}
