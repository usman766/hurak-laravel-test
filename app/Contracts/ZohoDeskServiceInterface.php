<?php

namespace App\Contracts;

interface ZohoDeskServiceInterface
{
    /**
     * Create a new ticket in Zoho Desk
     *
     * @param array $ticketData Ticket creation data
     * @return array API response with ticket details
     * @throws \Exception If ticket creation fails
     */
    public function createTicket(array $ticketData): array;

    /**
     * Get or create a contact in Zoho Desk
     *
     * @param string $email Contact email address
     * @param string|null $name Contact name
     * @return array Contact data with contactId
     * @throws \Exception If contact creation fails
     */
    public function getOrCreateContact(string $email, ?string $name = null): array;

    /**
     * Get available departments from Zoho Desk
     *
     * @return array List of departments
     * @throws \Exception If departments fetch fails
     */
    public function getDepartments(): array;

    /**
     * Check if the service has valid authentication
     *
     * @return bool Authentication status
     */
    public function isAuthenticated(): bool;
} 