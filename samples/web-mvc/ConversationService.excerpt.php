<?php

/**
 * Excerpt — Chat domain service (CodeIgniter 4 pattern).
 *
 * Demonstrates: access-control logic extracted from controllers, reusable
 * across web session routes and JWT API routes.
 *
 * Not runnable standalone.
 */

namespace App\Services;

use App\Models\ConversationModel;
use App\Models\ListingModel;

class ConversationService
{
    public function __construct(
        private ?ConversationModel $conversationModel = null,
        private ?ListingModel $listingModel = null,
    ) {
        $this->conversationModel ??= new ConversationModel();
        $this->listingModel ??= new ListingModel();
    }

    public function userCanAccessChat(int $chatId, int $userId): bool
    {
        $chat = $this->conversationModel->get_chat($chatId);

        if ($chat === null) {
            return false;
        }

        $listing = $this->listingModel->get_basic_info((int) $chat['listing_id']);

        return (int) $chat['first_party'] === $userId
            || (int) $chat['second_party'] === $userId
            || (int) $chat['chat_created_by'] === $userId
            || ($listing !== null && (int) $listing['owner_id'] === $userId);
    }

    public function createOrGetChat(
        int $listingOwnerId,
        int $listingId,
        int $buyerId,
        int $sellerId,
        string $title
    ): int {
        $existing = $this->conversationModel->check_existing_chat(
            $listingOwnerId,
            $listingId,
            $buyerId,
            $buyerId,
            $sellerId
        );

        if ($existing > 0) {
            return $existing;
        }

        return $this->conversationModel->create_chat(
            $listingOwnerId,
            $listingId,
            $buyerId,
            $buyerId,
            $sellerId,
            $title
        );
    }

    public function storeMessage(int $chatId, int $listingId, int $from, int $to, string $message): void
    {
        $this->conversationModel->store_message($chatId, $listingId, $from, $to, $message);
    }
}
