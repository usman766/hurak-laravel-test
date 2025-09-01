<?php

namespace App\Http\Controllers;

use App\Models\Email;
use App\Services\EmailProcessingService;
use App\Repositories\EmailRepository;
use App\Http\Requests\EmailFilterRequest;
use App\Http\Resources\EmailResource;
use App\Http\Resources\EmailCollection;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;

class EmailController extends Controller
{
    public function __construct(
        private readonly EmailProcessingService $emailProcessingService,
        private readonly EmailRepository $emailRepository
    ) {}
    /**
     * Get paginated emails with filters
     */
    public function index(EmailFilterRequest $request)
    {
        $filters = $request->only(['status', 'type', 'date', 'search']);
        $perPage = $request->get('per_page', 20);
        
        $emails = $this->emailRepository->getFilteredEmails($filters, $perPage);
        
        $stats = $this->emailRepository->getStatistics();
        
        return  EmailResource::collection($emails);    
    }

    /**
     * Get single email details
     */
    public function show(Email $email): EmailResource
    {
        return new EmailResource($email);
    }

    /**
     * Update email status
     */
    public function updateStatus(Request $request, Email $email)
    {
        $request->validate([
            'status' => 'required|in:pending,processed,forwarded,ignored'
        ]);

        $email->update(['status' => $request->status]);

        return response()->json([
            'success' => true,
            'message' => 'Email status updated successfully',
            'data' => $email
        ]);
    }

    /**
     * Delete email
     */
    public function destroy(Email $email)
    {
        $email->delete();

        return response()->json([
            'success' => true,
            'message' => 'Email deleted successfully'
        ]);
    }

    /**
     * Get email statistics
     */
    public function stats(): JsonResponse
    {
        $stats = $this->emailRepository->getStatistics();

        return response()->json([
            'success' => true,
            'data' => $stats
        ]);
    }

    /**
     * Process emails manually
     */
    public function processEmails(): JsonResponse
    {
        try {
            $result = $this->emailProcessingService->processEmails();
            
            return response()->json([
                'success' => true,
                'message' => 'Emails processed successfully',
                'data' => $result
            ]);
        } catch (\Exception $e) {
            Log::error('Manual email processing failed', ['error' => $e->getMessage()]);
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to process emails'
            ], 500);
        }
    }
} 