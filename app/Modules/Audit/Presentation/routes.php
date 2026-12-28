<?php

use App\Modules\Audit\Presentation\AuditController;
use Illuminate\Support\Facades\Route;

Route::get('admin/audit-logs', AuditController::class)->middleware(['auth:sanctum', 'role:admin']);
