<?php

/*
 * Modules 7 and 8: Equipment Inventory, Loan and Return
 * Author: Ng Wei Hong (Member D)
 * Web services exposed to teammates (IFA format): getEquipmentAvailability, getActiveLoans
 */

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Equipment;
use App\Models\EquipmentLoan;
use App\Models\Student;
use App\Patterns\Strategy\LoanPolicy;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LoanServiceController extends Controller
{
    /** GET /api/v1/equipment/availability?category= */
    public function getEquipmentAvailability(Request $request): JsonResponse
    {
        $items = Equipment::when($request->filled('category'), fn ($q) => $q->where('category', $request->query('category')))->orderBy('name')->get()
            ->map(fn ($e) => ['equipmentId' => $e->id, 'name' => $e->name, 'isTracked' => $e->is_tracked, 'availableQty' => LoanPolicy::for($e)->available($e)]);

        return ApiResponse::success(['items' => $items->values()->all()]);
    }

    /** GET /api/v1/students/{userId}/loans */
    public function getActiveLoans(int $userId): JsonResponse
    {
        if (! Student::whereKey($userId)->exists()) {
            return ApiResponse::fail('Student not found');
        }
        $loans = EquipmentLoan::with('lines.equipment', 'lines.item')->where('student_id', $userId)->whereIn('status', ['requested', 'collected', 'overdue'])->get();

        return ApiResponse::success(['loans' => $loans->map(fn ($l) => [
            'loanId' => $l->id, 'loanStatus' => $l->status, 'dueAt' => $l->due_at->format('Y-m-d H:i:s'),
            'items' => $l->lines->map(fn ($x) => ['name' => $x->equipment->name, 'itemCode' => $x->item?->item_code, 'quantity' => $x->quantity])->values()->all(),
        ])->values()->all()]);
    }
}
