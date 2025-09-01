<?php

namespace App\Repositories;

use App\Models\Email;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class EmailRepository
{
    /**
     * Check if email already exists by message ID
     */
    public function existsByMessageId(string $messageId): bool
    {
        return Email::where('message_id', $messageId)->exists();
    }

    /**
     * Create new email record
     */
    public function create(array $data): Email
    {
        return Email::create($data);
    }

    /**
     * Update email status
     */
    public function updateStatus(Email $email, string $status, array $additionalData = []): bool
    {
        return $email->update(array_merge(['status' => $status], $additionalData));
    }

    /**
     * Get emails with filters and pagination
     */
    public function getFilteredEmails(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = Email::orderBy('received_at', 'desc');

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        if (!empty($filters['date'])) {
            $query->whereDate('received_at', $filters['date']);
        }

        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('from_email', 'like', "%{$search}%")
                  ->orWhere('from_name', 'like', "%{$search}%")
                  ->orWhere('subject', 'like', "%{$search}%");
            });
        }

        return $query->paginate($perPage);
    }

    /**
     * Get email statistics
     */
    public function getStatistics(): array
    {
        return [
            'total' => Email::count(),
            'processed' => Email::whereIn('status', ['processed', 'forwarded'])->count(),
            'pending' => Email::where('status', 'pending')->count(),
            'failed' => Email::where('status', 'failed')->count(),
            'ignored' => Email::where('status', 'ignored')->count(),
            'issue' => Email::where('type', 'issue')->count(),
            'sales' => Email::where('type', 'sales')->count(),
            'mixed' => Email::where('type', 'mixed')->count(),
            'today' => Email::whereDate('received_at', today())->count(),
            'this_week' => Email::whereBetween('received_at', [now()->startOfWeek(), now()->endOfWeek()])->count(),
            'this_month' => Email::whereMonth('received_at', now()->month)->count(),
        ];
    }

    /**
     * Get emails by date range for reporting
     */
    public function getEmailsByDateRange(\DateTime $startDate, \DateTime $endDate): Collection
    {
        return Email::whereBetween('received_at', [$startDate, $endDate])
            ->orderBy('received_at', 'desc')
            ->get();
    }

    /**
     * Get failed emails for retry processing
     */
    public function getFailedEmails(int $limit = 50): Collection
    {
        return Email::where('status', 'failed')
            ->orderBy('updated_at', 'asc')
            ->limit($limit)
            ->get();
    }
} 