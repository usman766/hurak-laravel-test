<?php

namespace App\Repositories;

use App\Models\Lead;
use App\Models\LeadTimeline;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class LeadRepository
{
    /**
     * Get leads with filters and pagination
     */
    public function getFilteredLeads(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = Lead::with('timeline')->orderBy('created_at', 'desc');

        // Search functionality
        if (!empty($filters['q'])) {
            $search = $filters['q'];
            $query->where(function($q) use ($search) {
                $q->where('email', 'like', "%{$search}%")
                  ->orWhere('name', 'like', "%{$search}%")
                  ->orWhere('unique_id', 'like', "%{$search}%");
            });
        }

        // Status filter
        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        // Date range filter
        if (!empty($filters['created_from'])) {
            $query->whereDate('created_at', '>=', $filters['created_from']);
        }

        if (!empty($filters['created_to'])) {
            $query->whereDate('created_at', '<=', $filters['created_to']);
        }

        return $query->paginate($perPage);
    }

    /**
     * Find lead by ID with timeline
     */
    public function findWithTimeline(int $id): ?Lead
    {
        return Lead::with('timeline')->find($id);
    }

    /**
     * Find lead by email address
     */
    public function findByEmail(string $email): ?Lead
    {
        return Lead::where('email', $email)->first();
    }

    /**
     * Find lead by unique ID
     */
    public function findByUniqueId(string $uniqueId): ?Lead
    {
        return Lead::where('unique_id', $uniqueId)->first();
    }

    /**
     * Create new lead
     */
    public function create(array $data): Lead
    {
        return DB::transaction(function () use ($data) {
            return Lead::create($data);
        });
    }

    /**
     * Update lead
     */
    public function update(Lead $lead, array $data): bool
    {
        return $lead->update($data);
    }

    /**
     * Delete lead and its timeline
     */
    public function delete(Lead $lead): bool
    {
        return DB::transaction(function () use ($lead) {
            // Delete timeline entries first
            $lead->timeline()->delete();
            
            // Delete the lead
            return $lead->delete();
        });
    }

    /**
     * Search leads by query
     */
    public function searchLeads(string $query): LengthAwarePaginator
    {
        return Lead::where('email', 'like', "%{$query}%")
            ->orWhere('name', 'like', "%{$query}%")
            ->orWhere('unique_id', 'like', "%{$query}%")
            ->with('timeline')
            ->orderBy('created_at', 'desc')
            ->paginate(20);
    }

    /**
     * Add note to lead timeline
     */
    public function addNote(Lead $lead, string $note): LeadTimeline
    {
        return DB::transaction(function () use ($lead, $note) {
            return LeadTimeline::create([
                'lead_id' => $lead->id,
                'type' => 'note',
                'content' => $note,
                'timestamp' => now()
            ]);
        });
    }

    /**
     * Update lead status
     */
    public function updateStatus(Lead $lead, string $status): bool
    {
        return $this->update($lead, ['status' => $status]);
    }

    /**
     * Get lead statistics
     */
    public function getStatistics(): array
    {
        return [
            'total' => Lead::count(),
            'new' => Lead::where('status', 'new')->count(),
            'contacted' => Lead::where('status', 'contacted')->count(),
            'qualified' => Lead::where('status', 'qualified')->count(),
            'converted' => Lead::where('status', 'converted')->count(),
            'closed' => Lead::where('status', 'closed')->count(),
            'today' => Lead::whereDate('created_at', today())->count(),
            'this_week' => Lead::whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()])->count(),
            'this_month' => Lead::whereMonth('created_at', now()->month)->count(),
            'conversion_rate' => Lead::count() > 0 ? round((Lead::where('status', 'converted')->count() / Lead::count()) * 100, 2) : 0,
        ];
    }

    /**
     * Search leads
     */
    public function search(string $query, int $limit = 10): Collection
    {
        return Lead::where('name', 'like', "%{$query}%")
            ->orWhere('email', 'like', "%{$query}%")
            ->orWhere('unique_id', 'like', "%{$query}%")
            ->limit($limit)
            ->get();
    }

    /**
     * Get leads by date range for reporting
     */
    public function getLeadsByDateRange(\DateTime $startDate, \DateTime $endDate): Collection
    {
        return Lead::with('timeline')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Get recently created leads
     */
    public function getRecentLeads(int $limit = 10): Collection
    {
        return Lead::with('timeline')
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get();
    }

    /**
     * Check if unique ID exists
     */
    public function uniqueIdExists(string $uniqueId): bool
    {
        return Lead::where('unique_id', $uniqueId)->exists();
    }
} 