<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDormContractRequest;
use App\Http\Requests\UpdateDormContractRequest;
use App\Models\BedSlot;
use App\Models\DormContract;
use App\Models\Student;
use App\Services\DormitoryService;
use Illuminate\Http\JsonResponse;

class DormContractController extends Controller
{
    public function index(): JsonResponse
    {
        $contracts = DormContract::query()
            ->with(['student', 'bedSlot.dormRoom.dormBuilding'])
            ->latest('id')
            ->paginate(20);

        return response()->json($contracts);
    }

    public function create(): JsonResponse
    {
        $students = Student::query()
            ->where('status', 'active')
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get(['id', 'student_number', 'first_name', 'last_name']);
        $bedSlots = BedSlot::query()
            ->where('status', 'available')
            ->whereDoesntHave('contracts', fn ($query) => $query->whereIn('status', ['pending', 'active']))
            ->whereHas('dormRoom', fn ($query) => $query
                ->where('status', 'active')
                ->whereHas('dormBuilding', fn ($buildingQuery) => $buildingQuery->where('status', 'active')))
            ->with('dormRoom:id,dorm_building_id,room_number', 'dormRoom.dormBuilding:id,name,code')
            ->orderBy('dorm_room_id')
            ->orderBy('slot_number')
            ->limit(200)
            ->get();

        return response()->json(['data' => [
            'students' => $students,
            'bed_slots' => $bedSlots,
        ]]);
    }

    public function store(
        StoreDormContractRequest $request,
        DormitoryService $dormitoryService,
    ): JsonResponse {
        $contract = $dormitoryService->createContract($request->validated());

        return response()->json(['data' => $contract], 201);
    }

    public function show(DormContract $dormContract): JsonResponse
    {
        return response()->json([
            'data' => $dormContract->load('student', 'bedSlot.dormRoom.dormBuilding'),
        ]);
    }

    public function update(
        UpdateDormContractRequest $request,
        DormContract $dormContract,
        DormitoryService $dormitoryService,
    ): JsonResponse {
        $contract = $dormitoryService->updateContract(
            $dormContract,
            $request->validated(),
        );

        return response()->json(['data' => $contract]);
    }

    public function destroy(
        DormContract $dormContract,
        DormitoryService $dormitoryService,
    ): JsonResponse {
        if (! $dormitoryService->deleteContract($dormContract)) {
            return response()->json([
                'message' => 'Only pending contracts can be deleted. Cancel or complete this contract instead.',
            ], 409);
        }

        return response()->json(null, 204);
    }
}
