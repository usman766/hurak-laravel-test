<?php

namespace App\Http\Controllers;

use App\Services\ZohoDeskService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ZohoDeskController extends Controller
{

    public function __construct(private ZohoDeskService $zohoService) {}

    /**
     * Get departments for dropdown
     */
    public function getDepartments(Request $request)
    {
        try {
            $departments = $this->zohoService->getDepartments();

            return response()->json([
                'success' => true,
                'data' => $departments
            ]);
        } catch (\Exception $e) {
            Log::error('Error fetching departments', ['error' => $e->getMessage()]);

            return response()->json([
                'success' => false,
                'message' => 'Error fetching departments'
            ], 500);
        }
    }
}
