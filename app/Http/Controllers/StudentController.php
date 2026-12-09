<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreStudentRequest;
use App\Http\Requests\UpdateStudentRequest;
use App\Services\DormitoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class StudentController extends Controller
{
    public function __construct(private DormitoryService $service) {}

    public function index(Request $request): Response
    {
        return Inertia::render('Dormitory/Manage', $this->service->managementData(
            'students',
            search: $request->query('search', ''),
            archived: $request->boolean('archived'),
        ));
    }

    public function create(): Response
    {
        return Inertia::render('Dormitory/Manage', $this->service->managementData('students'));
    }

    public function store(StoreStudentRequest $request): RedirectResponse
    {
        $this->service->create('students', $request->validated());

        return to_route('dormitory.students.index')->with('success', 'Student added successfully.');
    }

    public function edit(int $student): Response
    {
        return Inertia::render('Dormitory/Manage', $this->service->managementData('students', $student));
    }

    public function update(UpdateStudentRequest $request, int $student): RedirectResponse
    {
        $this->service->update('students', $student, $request->validated());

        return to_route('dormitory.students.index')->with('success', 'Student updated successfully.');
    }

    public function archive(int $student): RedirectResponse
    {
        $this->service->archive('students', $student);

        return to_route('dormitory.students.index')->with('success', 'Student archived successfully.');
    }

    public function restore(int $student): RedirectResponse
    {
        $this->service->restore('students', $student);

        return to_route('dormitory.students.index', ['archived' => 1])
            ->with('success', 'Student restored successfully.');
    }
}
