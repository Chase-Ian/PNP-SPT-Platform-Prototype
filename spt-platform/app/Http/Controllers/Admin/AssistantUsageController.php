<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AssistantUsageReport;
use Inertia\Inertia;

class AssistantUsageController extends Controller
{
    public function index(AssistantUsageReport $report)
    {
        return Inertia::render('Admin/AssistantUsage', ['usage' => $report->full()]);
    }
}
