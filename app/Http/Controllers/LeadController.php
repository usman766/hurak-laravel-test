<?php

namespace App\Http\Controllers;

use App\Models\Lead;
use App\Models\LeadTimeline;
use App\Repositories\LeadRepository;
use App\Http\Requests\AddNoteRequest;
use App\Http\Requests\UpdateLeadRequest;
use App\Http\Requests\UpdateLeadStatusRequest;
use App\Http\Resources\LeadResource;
use App\Http\Resources\LeadTimelineResource;
use App\Services\LeadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class LeadController extends Controller
{
    public function __construct(
        private readonly LeadRepository $leadRepository,
        private readonly LeadService $leadService
    ) {}

    /**
     * Get paginated leads with filters
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->only(['q', 'status', 'source', 'created_from', 'created_to']);
        $perPage = $request->get('per_page', 20);

        $leads = $this->leadRepository->getFilteredLeads($filters, $perPage);

        return LeadResource::collection($leads);
    }

    /**
     * Get single lead details with timeline
     */
    public function show(Lead $lead): LeadResource
    {
        $lead = $this->leadRepository->findWithTimeline($lead->id);
        
        return new LeadResource($lead);
    }

    /**
     * Update lead status
     */
    public function updateStatus(UpdateLeadStatusRequest $request, Lead $lead): JsonResponse
    {
        try {
            DB::beginTransaction();

            $oldStatus = $lead->status;
            $lead->update(['status' => $request->status]);

            // Create timeline entry
            $this->leadService->createTimelineEntry(
                $lead,
                'status_change',
                "Status changed from {$oldStatus} to {$request->status}"
            );

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Lead status updated successfully',
                'data' => new LeadResource($lead->fresh())
            ], Response::HTTP_OK);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to update lead status', [
                'lead_id' => $lead->id,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to update lead status'
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Add note to lead
     */
    public function addNote(AddNoteRequest $request, Lead $lead): JsonResponse
    {
        try {
            DB::beginTransaction();

            $timelineEntry = $this->leadService->addNote($lead, $request->note);

            DB::commit();

            return (new LeadTimelineResource($timelineEntry))
                ->response()
                ->setStatusCode(Response::HTTP_CREATED);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to add note to lead', [
                'lead_id' => $lead->id,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to add note'
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Update lead information
     */
    public function update(UpdateLeadRequest $request, Lead $lead): JsonResponse
    {
        try {
            DB::beginTransaction();

            $lead->update($request->validated());

            // Create timeline entry for update
            $this->leadService->createTimelineEntry(
                $lead,
                'update',
                'Lead information updated'
            );

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Lead updated successfully',
                'data' => new LeadResource($lead->fresh())
            ], Response::HTTP_OK);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to update lead', [
                'lead_id' => $lead->id,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to update lead'
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Delete lead
     */
    public function destroy(Lead $lead): JsonResponse
    {
        try {
            DB::beginTransaction();

            $this->leadService->deleteLead($lead);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Lead deleted successfully'
            ], Response::HTTP_OK);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to delete lead', [
                'lead_id' => $lead->id,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to delete lead'
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Get lead statistics
     */
    public function stats(): JsonResponse
    {
        try {
            $stats = $this->leadRepository->getStatistics();

            return response()->json([
                'success' => true,
                'data' => $stats
            ], Response::HTTP_OK);

        } catch (\Exception $e) {
            Log::error('Failed to get lead statistics', [
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to get statistics'
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Search leads
     */
    public function search(Request $request): AnonymousResourceCollection
    {
        $query = $request->get('q');

        if (empty($query)) {
            abort(Response::HTTP_BAD_REQUEST, 'Search query is required');
        }

        $leads = $this->leadRepository->searchLeads($query);

        return LeadResource::collection($leads);
    }
}
