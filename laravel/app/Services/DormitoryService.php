<?php

namespace App\Services;

use App\Models\BedSlot;
use App\Models\DormBuilding;
use App\Models\DormContract;
use App\Models\DormRoom;
use App\Models\Student;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class DormitoryService
{
    public function createRoom(array $attributes): DormRoom
    {
        return DB::transaction(function () use ($attributes): DormRoom {
            $room = DormRoom::query()->create($this->sanitizeRoomAttributes($attributes));
            $slotStatus = $room->status === 'active' ? 'available' : 'inactive';
            $slots = [];

            for ($slotNumber = 1; $slotNumber <= $room->capacity; $slotNumber++) {
                $slots[] = [
                    'slot_number' => $slotNumber,
                    'status' => $slotStatus,
                ];
            }

            $room->bedSlots()->createMany($slots);

            return $room->load('dormBuilding:id,name,code', 'bedSlots');
        });
    }

    public function updateRoom(DormRoom $room, array $attributes): DormRoom
    {
        return DB::transaction(function () use ($room, $attributes): DormRoom {
            $room = DormRoom::query()->lockForUpdate()->findOrFail($room->getKey());
            $room->fill($this->sanitizeRoomAttributes($attributes));
            $capacity = $room->capacity;

            $hasAssignedSlotsAboveCapacity = $room->bedSlots()
                ->where('slot_number', '>', $capacity)
                ->whereHas('contracts', fn ($query) => $query->whereIn('status', ['pending', 'active']))
                ->exists();

            if ($hasAssignedSlotsAboveCapacity) {
                throw ValidationException::withMessages([
                    'capacity' => 'Capacity cannot be reduced while higher-numbered slots have pending or active contracts.',
                ]);
            }

            $hasCurrentContracts = $room->bedSlots()
                ->whereHas('contracts', fn ($query) => $query->whereIn('status', ['pending', 'active']))
                ->exists();

            if ($room->status !== 'active' && $hasCurrentContracts) {
                throw ValidationException::withMessages([
                    'status' => 'A room with pending or active contracts cannot be made unavailable.',
                ]);
            }

            $room->save();
            $slotStatus = $room->status === 'active' ? 'available' : 'inactive';

            for ($slotNumber = 1; $slotNumber <= $capacity; $slotNumber++) {
                $room->bedSlots()->firstOrCreate(
                    ['slot_number' => $slotNumber],
                    ['status' => $slotStatus],
                );
            }

            if ($room->status === 'active') {
                $room->bedSlots()
                    ->where('slot_number', '<=', $capacity)
                    ->where('status', 'inactive')
                    ->update(['status' => 'available']);
            } else {
                $room->bedSlots()->update(['status' => 'inactive']);
            }

            $room->bedSlots()
                ->where('slot_number', '>', $capacity)
                ->where('status', '!=', 'inactive')
                ->update(['status' => 'inactive']);

            return $room->load('dormBuilding:id,name,code', 'bedSlots');
        });
    }

    public function deleteRoom(DormRoom $room): bool
    {
        if ($room->bedSlots()->whereHas('contracts')->exists()) {
            return false;
        }

        return (bool) $room->delete();
    }

    public function createStudent(array $attributes): Student
    {
        return Student::query()->create($this->sanitizeStudentAttributes($attributes));
    }

    public function updateStudent(Student $student, array $attributes): Student
    {
        $student->update($this->sanitizeStudentAttributes($attributes));

        return $student->refresh();
    }

    public function createBuilding(array $attributes): DormBuilding
    {
        return DormBuilding::query()->create($this->sanitizeBuildingAttributes($attributes));
    }

    public function updateBuilding(DormBuilding $building, array $attributes): DormBuilding
    {
        $building->update($this->sanitizeBuildingAttributes($attributes));

        return $building->refresh();
    }

    public function createContract(array $attributes): DormContract
    {
        $attributes = $this->sanitizeContractAttributes($attributes);

        return DB::transaction(function () use ($attributes): DormContract {
            $student = Student::query()
                ->lockForUpdate()
                ->findOrFail($attributes['student_id']);
            $bedSlot = $this->lockBedSlot($attributes['bed_slot_id']);
            $this->ensureBedSlotAvailableForContract($bedSlot);

            if (($attributes['status'] ?? 'pending') === 'active') {
                $this->ensureStudentCanHaveActiveContract($student);
            }

            $contract = DormContract::query()->create($attributes);

            if ($contract->status === 'active') {
                $bedSlot->update(['status' => 'occupied']);
            }

            return $contract->load('student', 'bedSlot.dormRoom.dormBuilding');
        });
    }

    public function updateContract(DormContract $contract, array $attributes): DormContract
    {
        $attributes = $this->sanitizeContractAttributes($attributes);

        return DB::transaction(function () use ($contract, $attributes): DormContract {
            $contract = DormContract::query()
                ->lockForUpdate()
                ->findOrFail($contract->getKey());
            $previousBedSlotId = $contract->bed_slot_id;
            $previousStatus = $contract->status;
            $student = Student::query()
                ->lockForUpdate()
                ->findOrFail($attributes['student_id'] ?? $contract->student_id);
            $bedSlot = $this->lockBedSlot($attributes['bed_slot_id'] ?? $contract->bed_slot_id);
            $status = $attributes['status'] ?? $contract->status;
            $sameActiveSlot = $previousStatus === 'active'
                && $previousBedSlotId === $bedSlot->getKey();
            $this->ensureBedSlotAvailableForContract(
                $bedSlot,
                $contract->getKey(),
                $sameActiveSlot,
            );

            if ($status === 'active') {
                $this->ensureStudentCanHaveActiveContract($student, $contract->getKey());
            }

            $contract->update($attributes);

            if ($previousStatus === 'active'
                && ($status !== 'active' || $previousBedSlotId !== $bedSlot->getKey())) {
                $this->releaseBedSlot($previousBedSlotId);
            }

            if ($status === 'active') {
                $bedSlot->update(['status' => 'occupied']);
            }

            return $contract->load('student', 'bedSlot.dormRoom.dormBuilding');
        });
    }

    public function deleteContract(DormContract $contract): bool
    {
        if ($contract->status !== 'pending') {
            return false;
        }

        return (bool) $contract->delete();
    }

    private function ensureBedSlotAvailableForContract(
        BedSlot $bedSlot,
        ?int $exceptContractId = null,
        bool $allowOccupiedByCurrentContract = false,
    ): void {
        if (
            ($bedSlot->status !== 'available'
                && ! ($allowOccupiedByCurrentContract && $bedSlot->status === 'occupied'))
            || $bedSlot->dormRoom->status !== 'active'
            || $bedSlot->dormRoom->dormBuilding->status !== 'active'
        ) {
            throw ValidationException::withMessages([
                'bed_slot_id' => 'The selected bed slot is not available for assignment.',
            ]);
        }

        $existingContract = DormContract::query()
            ->where('bed_slot_id', $bedSlot->getKey())
            ->whereIn('status', ['pending', 'active']);

        if ($exceptContractId !== null) {
            $existingContract->where('id', '!=', $exceptContractId);
        }

        if ($existingContract->exists()) {
            throw ValidationException::withMessages([
                'bed_slot_id' => 'The bed slot already has a pending or active contract.',
            ]);
        }
    }

    private function ensureStudentCanHaveActiveContract(
        Student $student,
        ?int $exceptContractId = null,
    ): void {
        if ($student->status !== 'active') {
            throw ValidationException::withMessages([
                'student_id' => 'Only active students can receive an active dorm contract.',
            ]);
        }

        $activeStudentContract = DormContract::query()
            ->where('student_id', $student->getKey())
            ->where('status', 'active');

        if ($exceptContractId !== null) {
            $activeStudentContract->where('id', '!=', $exceptContractId);
        }

        if ($activeStudentContract->exists()) {
            throw ValidationException::withMessages([
                'student_id' => 'The student already has an active dorm contract.',
            ]);
        }
    }

    private function lockBedSlot(int $bedSlotId): BedSlot
    {
        $bedSlot = BedSlot::query()->lockForUpdate()->findOrFail($bedSlotId);
        $room = DormRoom::query()->lockForUpdate()->findOrFail($bedSlot->dorm_room_id);
        $building = DormBuilding::query()->lockForUpdate()->findOrFail($room->dorm_building_id);

        $room->setRelation('dormBuilding', $building);
        $bedSlot->setRelation('dormRoom', $room);

        return $bedSlot;
    }

    private function releaseBedSlot(int $bedSlotId): void
    {
        $bedSlot = $this->lockBedSlot($bedSlotId);
        $hasActiveContract = DormContract::query()
            ->where('bed_slot_id', $bedSlotId)
            ->where('status', 'active')
            ->exists();

        if (! $hasActiveContract) {
            $isRoomAvailable = $bedSlot->dormRoom->status === 'active'
                && $bedSlot->dormRoom->dormBuilding->status === 'active';

            $bedSlot->update(['status' => $isRoomAvailable ? 'available' : 'inactive']);
        }
    }

    private function sanitizeRoomAttributes(array $attributes): array
    {
        foreach (['room_number', 'room_type', 'status', 'description'] as $field) {
            if (array_key_exists($field, $attributes) && is_string($attributes[$field])) {
                $attributes[$field] = $this->cleanText($attributes[$field]);
            }
        }

        if (isset($attributes['room_number'])) {
            $attributes['room_number'] = Str::upper($attributes['room_number']);
        }

        if (isset($attributes['room_type'])) {
            $attributes['room_type'] = Str::lower($attributes['room_type']);
        }

        if (isset($attributes['status'])) {
            $attributes['status'] = Str::lower($attributes['status']);
        }

        return $attributes;
    }

    private function sanitizeStudentAttributes(array $attributes): array
    {
        foreach (['first_name', 'last_name', 'course', 'email'] as $field) {
            if (array_key_exists($field, $attributes) && is_string($attributes[$field])) {
                $attributes[$field] = $this->cleanText($attributes[$field]);
            }
        }

        if (isset($attributes['student_number'])) {
            $studentNumber = preg_replace('/\s+/', '', $this->cleanText($attributes['student_number'])) ?? '';
            $attributes['student_number'] = Str::upper($studentNumber);
        }

        if (isset($attributes['email'])) {
            $attributes['email'] = Str::lower($attributes['email']);
        }

        if (array_key_exists('phone', $attributes) && $attributes['phone'] !== null) {
            $phone = $this->cleanText((string) $attributes['phone']);
            $digits = preg_replace('/\D+/', '', $phone) ?? '';
            $attributes['phone'] = $digits === ''
                ? null
                : (str_starts_with($phone, '+') ? '+'.$digits : $digits);
        }

        return $attributes;
    }

    private function sanitizeBuildingAttributes(array $attributes): array
    {
        foreach (['code', 'name', 'address', 'status'] as $field) {
            if (array_key_exists($field, $attributes) && is_string($attributes[$field])) {
                $attributes[$field] = $this->cleanText($attributes[$field]);
            }
        }

        if (isset($attributes['code'])) {
            $attributes['code'] = Str::upper($attributes['code']);
        }

        if (isset($attributes['name'])) {
            $attributes['name'] = Str::title($attributes['name']);
        }

        if (isset($attributes['status'])) {
            $attributes['status'] = Str::lower($attributes['status']);
        }

        return $attributes;
    }

    private function sanitizeContractAttributes(array $attributes): array
    {
        if (array_key_exists('notes', $attributes) && is_string($attributes['notes'])) {
            $attributes['notes'] = $this->cleanText($attributes['notes']);
        }

        if (isset($attributes['status'])) {
            $attributes['status'] = Str::lower($this->cleanText($attributes['status']));
        }

        foreach (['monthly_rate', 'security_deposit', 'total_paid'] as $field) {
            if (isset($attributes[$field])) {
                $attributes[$field] = number_format((float) $attributes[$field], 2, '.', '');
            }
        }

        return $attributes;
    }

    private function cleanText(string $value): string
    {
        return trim(strip_tags($value));
    }
}
