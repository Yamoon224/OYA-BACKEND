<?php

use App\Modules\Reporting\Presentation\ReportController;
use Illuminate\Support\Facades\Route;

Route::get('admin/reports/occupancy', ReportController::class)->middleware(['auth:sanctum', 'role:manager']);
