<?php

namespace App\Services;

use App\Models\BedSlot;
use App\Models\DormBuilding;
use App\Models\DormContract;
use App\Models\DormRoom;
use App\Models\Student;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class DormitoryService
{
    public function dashboardData(): array
    {
        $totalBeds = $this->visibleResourceQuery('bed-slots')->count();
        $occupiedBeds = $this->visibleResourceQuery('bed-slots')
            ->where('status', 'Occupied')
            ->count();

        return [
            'buildingCount' => $this->visibleResourceQuery('buildings')->count(),
            'roomCount' => $this->visibleResourceQuery('rooms')->count(),
            'studentCount' => Student::query()->whereNull('archived_at')->count(),
            'totalBeds' => $totalBeds,
            'occupiedBeds' => $occupiedBeds,
            'availableBeds' => $totalBeds - $occupiedBeds,
            'occupancyRate' => $totalBeds === 0 ? 0 : (int) round($occupiedBeds / $totalBeds * 100),
            'activeContracts' => $this->visibleResourceQuery('contracts')
                ->where('lease_status', 'Active')
                ->count(),
            'totalPaid' => $this->visibleResourceQuery('contracts')->sum('total_paid'),
            'recentContracts' => $this->visibleResourceQuery('contracts')
                ->with(['student', 'bedSlot.dormRoom.dormBuilding'])
                ->latest()
                ->take(5)
                ->get(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function managementData(string $resource, ?int $record = null, string $search = '', bool $archived = false): array
    {
        $definition = $this->resourceDefinition($resource);
        $search = trim(strip_tags($search));
        $editingQuery = $this->visibleResourceQuery($resource);
        $editing = $record === null ? null : $editingQuery->findOrFail($record);
        if ($editing instanceof DormContract) {
            $contract = $editing;
            $editing = $editing->toArray();
            $editing['contract_start'] = $contract->contract_start?->toDateString();
            $editing['contract_end'] = $contract->contract_end?->toDateString();
        }
        $recordsQuery = $this->visibleResourceQuery($resource, $archived)->with($definition['with']);
        $records = $recordsQuery
            ->when($search !== '', function ($query) use ($definition, $search): void {
                $query->where(function ($query) use ($definition, $search): void {
                    foreach ($definition['searchable'] as $column) {
                        $query->orWhere($column, 'like', '%'.$search.'%');
                    }
                });
            })
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return [
            'resource' => $resource,
            'definition' => $definition,
            'records' => $records,
            'editing' => $editing,
            'search' => $search,
            'archived' => $archived,
            'formOptions' => $this->formOptions($resource),
        ];
    }

    public function create(string $resource, array $data): Model
    {
        $model = $this->resourceDefinition($resource)['model'];
        $data = $this->sanitize($data);
        $data = $this->calculateContractTotalPaid($resource, $data);

        return DB::transaction(function () use ($model, $resource, $data): Model {
            $this->ensureActiveRelationships($resource, $data);
            $bedSlot = null;

            if ($resource === 'contracts') {
                $bedSlot = $this->visibleResourceQuery('bed-slots')
                    ->lockForUpdate()
                    ->whereKey((int) $data['bed_slot_id'])
                    ->first();
                if (! $bedSlot instanceof BedSlot) {
                    throw ValidationException::withMessages([
                        'bed_slot_id' => 'Choose an active bed slot.',
                    ]);
                }
                $this->ensureVacantBedSlot($bedSlot);
            }

            $entry = $model::query()->create($data);

            if ($resource === 'contracts' && $entry instanceof DormContract && $entry->lease_status === 'Active') {
                $bedSlot->update(['status' => 'Occupied']);
            }

            return $entry;
        });
    }

    public function archive(string $resource, int $record): bool
    {
        return DB::transaction(function () use ($resource, $record): bool {
            $entry = $this->visibleResourceQuery($resource)
                ->lockForUpdate()
                ->findOrFail($record);

            if (
                in_array($resource, ['buildings', 'rooms', 'bed-slots'], true)
                && $this->hasOccupiedOrActiveBedSlots($resource, $record)
            ) {
                return false;
            }

            $entry->archived_at = now();
            $entry->save();
            if ($entry instanceof DormContract && $entry->lease_status === 'Active') {
                $this->syncBedSlotStatus($entry->bed_slot_id);
            }

            return true;
        });
    }

    public function restore(string $resource, int $record): bool
    {
        return DB::transaction(function () use ($resource, $record): bool {
            $entry = $this->visibleResourceQuery($resource, archived: true)
                ->lockForUpdate()
                ->findOrFail($record);

            if ($entry instanceof DormContract && $entry->lease_status === 'Active') {
                $bedSlot = $this->visibleResourceQuery('bed-slots')
                    ->lockForUpdate()
                    ->whereKey($entry->bed_slot_id)
                    ->first();

                if (! $bedSlot instanceof BedSlot || ! $this->isVacantBedSlot($bedSlot, $entry->id)) {
                    return false;
                }
            }

            $entry->archived_at = null;
            $entry->save();

            if ($entry instanceof DormContract && $entry->lease_status === 'Active') {
                $this->syncBedSlotStatus($entry->bed_slot_id);
            }

            return true;
        });
    }

    public function update(string $resource, int $record, array $data): Model
    {
        $model = $this->resourceDefinition($resource)['model'];
        $data = $this->sanitize($data);
        $data = $this->calculateContractTotalPaid($resource, $data);

        return DB::transaction(function () use ($model, $resource, $record, $data): Model {
            $entry = $this->visibleResourceQuery($resource)
                ->lockForUpdate()
                ->findOrFail($record);
            $this->ensureActiveRelationships($resource, $data);
            $previousBedSlotId = $entry instanceof DormContract ? $entry->bed_slot_id : null;
            $wasActive = $entry instanceof DormContract && $entry->lease_status === 'Active';

            if ($resource === 'contracts' && $entry instanceof DormContract) {
                $targetBedSlotId = (int) $data['bed_slot_id'];
                $isSameActiveSlot = $wasActive && $targetBedSlotId === $previousBedSlotId;

                if (! $isSameActiveSlot) {
                    $bedSlot = $this->visibleResourceQuery('bed-slots')
                        ->lockForUpdate()
                        ->whereKey($targetBedSlotId)
                        ->first();
                    if (! $bedSlot instanceof BedSlot) {
                        throw ValidationException::withMessages([
                            'bed_slot_id' => 'Choose an active bed slot.',
                        ]);
                    }
                    $this->ensureVacantBedSlot($bedSlot, $entry->id);
                }
            }

            $entry->update($data);

            if ($resource === 'contracts' && $entry instanceof DormContract) {
                if ($wasActive && ($entry->lease_status !== 'Active' || $previousBedSlotId !== $entry->bed_slot_id)) {
                    $this->syncBedSlotStatus($previousBedSlotId);
                }

                if ($entry->lease_status === 'Active') {
                    $this->syncBedSlotStatus($entry->bed_slot_id);
                }
            }

            return $entry;
        });
    }

    private function syncBedSlotStatus(int $bedSlotId): void
    {
        $hasActiveContract = DormContract::query()
            ->where('bed_slot_id', $bedSlotId)
            ->whereNull('archived_at')
            ->where('lease_status', 'Active')
            ->exists();

        BedSlot::query()
            ->whereKey($bedSlotId)
            ->update(['status' => $hasActiveContract ? 'Occupied' : 'Vacant']);
    }

    private function ensureVacantBedSlot(BedSlot $bedSlot, ?int $exceptContractId = null): void
    {
        if (! $this->isVacantBedSlot($bedSlot, $exceptContractId)) {
            throw ValidationException::withMessages([
                'bed_slot_id' => 'This bed slot is no longer vacant. Choose an available bed slot.',
            ]);
        }
    }

    private function isVacantBedSlot(BedSlot $bedSlot, ?int $exceptContractId = null): bool
    {
        $hasActiveContract = DormContract::query()
            ->where('bed_slot_id', $bedSlot->id)
            ->whereNull('archived_at')
            ->where('lease_status', 'Active')
            ->when($exceptContractId !== null, fn ($query) => $query->whereKeyNot($exceptContractId))
            ->exists();

        return $bedSlot->status === 'Vacant' && ! $hasActiveContract;
    }

    private function visibleResourceQuery(string $resource, bool $archived = false): Builder
    {
        $model = $this->resourceDefinition($resource)['model'];
        $query = $model::query();
        $archived
            ? $query->whereNotNull('archived_at')
            : $query->whereNull('archived_at');

        return match ($resource) {
            'rooms' => $query->whereHas(
                'dormBuilding',
                fn (Builder $buildingQuery) => $buildingQuery->whereNull('archived_at'),
            ),
            'bed-slots' => $query->whereHas('dormRoom', function (Builder $roomQuery): void {
                $roomQuery->whereNull('archived_at')
                    ->whereHas(
                        'dormBuilding',
                        fn (Builder $buildingQuery) => $buildingQuery->whereNull('archived_at'),
                    );
            }),
            'contracts' => $query->whereHas('bedSlot', function (Builder $bedSlotQuery): void {
                $bedSlotQuery->whereNull('archived_at')
                    ->whereHas('dormRoom', function (Builder $roomQuery): void {
                        $roomQuery->whereNull('archived_at')
                            ->whereHas(
                                'dormBuilding',
                                fn (Builder $buildingQuery) => $buildingQuery->whereNull('archived_at'),
                            );
                    });
            }),
            default => $query,
        };
    }

    private function ensureActiveRelationships(string $resource, array $data): void
    {
        $relatedResource = match ($resource) {
            'rooms' => 'buildings',
            'bed-slots' => 'rooms',
            'contracts' => 'students',
            default => null,
        };
        $foreignKey = match ($resource) {
            'rooms' => 'dorm_building_id',
            'bed-slots' => 'dorm_room_id',
            'contracts' => 'student_id',
            default => null,
        };
        $relatedLabel = match ($resource) {
            'rooms' => 'building',
            'bed-slots' => 'room',
            'contracts' => 'student',
            default => null,
        };

        if (
            $relatedResource !== null
            && $foreignKey !== null
            && $relatedLabel !== null
            && ! $this->visibleResourceQuery($relatedResource)
                ->whereKey((int) $data[$foreignKey])
                ->exists()
        ) {
            throw ValidationException::withMessages([
                $foreignKey => 'Choose an active '.$relatedLabel.'.',
            ]);
        }
    }

    private function hasOccupiedOrActiveBedSlots(string $resource, int $record): bool
    {
        $bedSlots = BedSlot::query()->where('status', 'Occupied');
        $activeContracts = DormContract::query()
            ->whereNull('archived_at')
            ->where('lease_status', 'Active');

        if ($resource === 'buildings') {
            $bedSlots->whereHas(
                'dormRoom',
                fn (Builder $roomQuery) => $roomQuery->where('dorm_building_id', $record),
            );
            $activeContracts->whereHas(
                    'bedSlot.dormRoom',
                    fn (Builder $roomQuery) => $roomQuery->where('dorm_building_id', $record),
            );
        } elseif ($resource === 'rooms') {
            $bedSlots->where('dorm_room_id', $record);
            $activeContracts->whereHas(
                'bedSlot',
                fn (Builder $bedSlotQuery) => $bedSlotQuery->where('dorm_room_id', $record),
            );
        } elseif ($resource === 'bed-slots') {
            $bedSlots->whereKey($record);
            $activeContracts->where('bed_slot_id', $record);
        } else {
            return false;
        }

        return $bedSlots->exists() || $activeContracts->exists();
    }

    /**
     * @return array<string, array<int|string, string>>
     */
    private function formOptions(string $resource): array
    {
        return match ($resource) {
            'rooms' => [
                'dorm_building_id' => DormBuilding::query()
                    ->whereNull('archived_at')
                    ->orderBy('building_name')
                    ->pluck('building_name', 'id')
                    ->all(),
            ],
            'bed-slots' => [
                'dorm_room_id' => $this->visibleResourceQuery('rooms')
                    ->with('dormBuilding')
                    ->orderBy('room_number')
                    ->get()
                    ->mapWithKeys(fn (DormRoom $room): array => [
                        $room->id => $room->dormBuilding->building_name.' · Room '.$room->room_number,
                    ])
                    ->all(),
                'status' => ['Vacant' => 'Vacant', 'Occupied' => 'Occupied'],
            ],
            'contracts' => [
                'student_id' => $this->visibleResourceQuery('students')
                    ->orderBy('student_name')
                    ->get()
                    ->mapWithKeys(fn (Student $student): array => [
                        $student->id => $student->student_name.' ('.$student->student_id.')',
                    ])
                    ->all(),
                'bed_slot_id' => $this->visibleResourceQuery('bed-slots')
                    ->with('dormRoom.dormBuilding')
                    ->orderBy('bed_slot')
                    ->get()
                    ->mapWithKeys(fn (BedSlot $slot): array => [
                        $slot->id => $slot->dormRoom->dormBuilding->building_name
                            .' · '.$slot->dormRoom->room_number
                            .' · Bed '.$slot->bed_slot,
                    ])
                    ->all(),
                'lease_status' => ['Pending' => 'Pending', 'Active' => 'Active'],
            ],
            default => [],
        };
    }

    /**
     * @return array{
     *     title: string,
     *     singular: string,
     *     model: class-string<Model>,
     *     fields: array<int, array{name: string, label: string, type: string, step?: string, min?: string, max?: string, readonly?: bool}>,
     *     columns: array<int, array{label: string, value: string}>,
     *     searchable: array<int, string>,
     *     with: array<int, string>,
     *     routePrefix: string,
     *     routeParameter: string
     * }
     */
    private function resourceDefinition(string $resource): array
    {
        return match ($resource) {
            'students' => [
                'title' => 'Students',
                'singular' => 'Student',
                'model' => Student::class,
                'fields' => [
                    ['name' => 'student_id', 'label' => 'Student ID', 'type' => 'text'],
                    ['name' => 'student_name', 'label' => 'Student name', 'type' => 'text'],
                ],
                'columns' => [
                    ['label' => 'Student ID', 'value' => 'student_id'],
                    ['label' => 'Student name', 'value' => 'student_name'],
                ],
                'searchable' => ['student_id', 'student_name'],
                'with' => [],
                'routePrefix' => 'dormitory.students',
                'routeParameter' => 'student',
            ],
            'buildings' => [
                'title' => 'Dorm buildings',
                'singular' => 'Building',
                'model' => DormBuilding::class,
                'fields' => [
                    ['name' => 'building_name', 'label' => 'Building name', 'type' => 'text'],
                ],
                'columns' => [
                    ['label' => 'Building name', 'value' => 'building_name'],
                ],
                'searchable' => ['building_name'],
                'with' => [],
                'routePrefix' => 'dormitory.buildings',
                'routeParameter' => 'building',
            ],
            'rooms' => [
                'title' => 'Dorm rooms',
                'singular' => 'Room',
                'model' => DormRoom::class,
                'fields' => [
                    ['name' => 'dorm_building_id', 'label' => 'Building', 'type' => 'select'],
                    ['name' => 'room_number', 'label' => 'Room number', 'type' => 'text'],
                ],
                'columns' => [
                    ['label' => 'Building', 'value' => 'dormBuilding.building_name'],
                    ['label' => 'Room number', 'value' => 'room_number'],
                ],
                'searchable' => ['room_number'],
                'with' => ['dormBuilding'],
                'routePrefix' => 'dormitory.rooms',
                'routeParameter' => 'room',
            ],
            'bed-slots' => [
                'title' => 'Bed slots',
                'singular' => 'Bed slot',
                'model' => BedSlot::class,
                'fields' => [
                    ['name' => 'dorm_room_id', 'label' => 'Room', 'type' => 'select'],
                    ['name' => 'bed_slot', 'label' => 'Bed slot', 'type' => 'text'],
                    ['name' => 'status', 'label' => 'Status', 'type' => 'select'],
                ],
                'columns' => [
                    ['label' => 'Building', 'value' => 'dormRoom.dormBuilding.building_name'],
                    ['label' => 'Room', 'value' => 'dormRoom.room_number'],
                    ['label' => 'Bed slot', 'value' => 'bed_slot'],
                    ['label' => 'Status', 'value' => 'status'],
                ],
                'searchable' => ['bed_slot', 'status'],
                'with' => ['dormRoom.dormBuilding'],
                'routePrefix' => 'dormitory.bed-slots',
                'routeParameter' => 'bedSlot',
            ],
            'contracts' => [
                'title' => 'Dorm contracts',
                'singular' => 'Contract',
                'model' => DormContract::class,
                'fields' => [
                    ['name' => 'student_id', 'label' => 'Student', 'type' => 'select'],
                    ['name' => 'bed_slot_id', 'label' => 'Bed slot', 'type' => 'select'],
                    ['name' => 'monthly_rate', 'label' => 'Monthly rate (₱)', 'type' => 'number', 'step' => '0.01', 'min' => '0', 'max' => '999999.99'],
                    ['name' => 'contract_start', 'label' => 'Contract start', 'type' => 'date'],
                    ['name' => 'contract_end', 'label' => 'Contract end', 'type' => 'date'],
                    ['name' => 'security_deposit', 'label' => 'Security deposit (₱)', 'type' => 'number', 'step' => '0.01', 'min' => '0', 'max' => '999999.99'],
                    ['name' => 'total_paid', 'label' => 'Total paid (₱)', 'type' => 'number', 'step' => '0.01', 'readonly' => true],
                    ['name' => 'lease_status', 'label' => 'Lease status', 'type' => 'select'],
                ],
                'columns' => [
                    ['label' => 'Student', 'value' => 'student.student_name'],
                    ['label' => 'Room', 'value' => 'bedSlot.dormRoom.room_number'],
                    ['label' => 'Bed', 'value' => 'bedSlot.bed_slot'],
                    ['label' => 'Monthly rate (₱)', 'value' => 'monthly_rate'],
                    ['label' => 'Security deposit (₱)', 'value' => 'security_deposit'],
                    ['label' => 'Total paid (₱)', 'value' => 'total_paid'],
                    ['label' => 'Lease status', 'value' => 'lease_status'],
                ],
                'searchable' => ['lease_status'],
                'with' => ['student', 'bedSlot.dormRoom.dormBuilding'],
                'routePrefix' => 'dormitory.contracts',
                'routeParameter' => 'contract',
            ],
            default => abort(404),
        };
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function sanitize(array $data): array
    {
        foreach ($data as $key => $value) {
            if (is_string($value)) {
                $data[$key] = trim(strip_tags($value));
            }
        }

        if (isset($data['student_id']) && is_string($data['student_id'])) {
            $data['student_id'] = Str::upper(preg_replace('/\s+/', '', $data['student_id']));
        }

        if (isset($data['building_name']) && is_string($data['building_name'])) {
            $data['building_name'] = Str::title($data['building_name']);
        }

        foreach (['monthly_rate', 'security_deposit', 'total_paid'] as $amountField) {
            if (isset($data[$amountField])) {
                $data[$amountField] = number_format((float) $data[$amountField], 2, '.', '');
            }
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function calculateContractTotalPaid(string $resource, array $data): array
    {
        if ($resource === 'contracts') {
            $data['total_paid'] = number_format(
                (float) $data['monthly_rate'] + (float) $data['security_deposit'],
                2,
                '.',
                '',
            );
        }

        return $data;
    }
}
