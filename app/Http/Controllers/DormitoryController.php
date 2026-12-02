<?php

namespace App\Http\Controllers;

use App\Services\DormitoryService;
use Inertia\Inertia;
use Inertia\Response;

class DormitoryController extends Controller
{
    public function __construct(private DormitoryService $service) {}

    public function dashboard(): Response
    {
        return Inertia::render('Dormitory/Dashboard', $this->service->dashboardData());
    }
}
