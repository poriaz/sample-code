<?php

/**
 * Excerpt — Custom CodeIgniter 4 validation rule.
 *
 * Demonstrates: domain-specific authorization inside validation layer;
 * ensures the authenticated user is a participant in the chat being referenced.
 *
 * Registered in Validation config as: 'chat_access' => ChatAccessRule::class . '::chat_access'
 *
 * Not runnable standalone.
 */

namespace App\Validation;

use App\Models\ConversationModel;

class ChatAccessRule
{
    public function chat_access(?string $str, string $fields, array $data): bool
    {
        $chatId = (int) ($str ?? 0);

        if ($chatId <= 0) {
            return false;
        }

        $session = session();
        $token   = json_decode($session->get('token_data') ?? '', true);
        $userId  = (int) ($token['user_id'] ?? 0);

        if ($userId <= 0) {
            return false;
        }

        $chat = (new ConversationModel())->get_chat($chatId);

        if ($chat === null) {
            return false;
        }

        return (int) $chat['first_party'] === $userId
            || (int) $chat['second_party'] === $userId;
    }
}
