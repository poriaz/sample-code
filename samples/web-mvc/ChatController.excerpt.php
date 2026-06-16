<?php

/**
 * Excerpt — Web MVC + AJAX chat flow (CodeIgniter 4 pattern).
 *
 * Demonstrates: session auth, controller → service → model, HTML views for
 * page load, JSON for POST, HTML partial for polling refresh, CSRF rotation.
 *
 * Not runnable standalone. Representative excerpt from a production marketplace app.
 */

namespace App\Controllers;

use App\Models\ConversationModel;
use App\Models\ListingModel;
use Config\Services;

class ChatController extends BaseController
{
    private int $userId = 0;

    public function __construct()
    {
        $session      = session();
        $user         = json_decode($session->get('user') ?? '', true) ?? [];
        $this->userId = (int) ($user['id'] ?? 0);
    }

    /** Full page: chat list + active thread (Controller → Model → View). */
    public function show(int $chatId = 0)
    {
        $model = new ConversationModel();
        $chats = $model->list_chats_web($this->userId);

        $data = [
            'chats'          => $chats,
            'user_id'        => $this->userId,
            'active_chat_id' => $chatId ?: ($chats[0]['chat_id'] ?? 0),
            'messages'       => $chatId > 0
                ? $model->chat_messages($chatId)
                : ($chats ? $model->chat_messages($chats[0]['chat_id']) : []),
        ];

        return view('chat/index', $data);
    }

    /** AJAX POST: validate access, persist message, return JSON + fresh CSRF token. */
    public function sendMessage()
    {
        $chatId  = (int) $this->request->getPost('chat_id');
        $message = trim((string) $this->request->getPost('message'));

        $model = new ConversationModel();
        $chat  = $model->get_chat($chatId);

        if ($chat === null) {
            return $this->respondError('Chat not found.', 404);
        }

        if (! Services::conversation()->userCanAccessChat($chatId, $this->userId)) {
            return $this->respondError('You do not have access to this chat.', 403);
        }

        if ($message === '') {
            return $this->respondError('Message is required.', 400);
        }

        $listing = (new ListingModel())->get_basic_info((int) $chat['listing_id']);
        $sendTo  = $this->resolveRecipient($chat, $listing, $this->userId);

        $model->store_message($chatId, (int) $chat['listing_id'], $this->userId, $sendTo, $message);

        return $this->respondSuccessWithCsrf(['message' => 'Message sent.']);
    }

    /** AJAX GET: return HTML partial for message list (polled by chat.js). */
    public function loadMessages(int $chatId)
    {
        $model = new ConversationModel();
        $chat  = $model->get_chat($chatId);

        if ($chat === null || ! Services::conversation()->userCanAccessChat($chatId, $this->userId)) {
            return $this->respondError('Access denied.', 403);
        }

        return view('chat/_messages', [
            'messages' => $model->chat_messages($chatId),
            'user_id'  => $this->userId,
        ]);
    }

    private function resolveRecipient(array $chat, ?array $listing, int $userId): int
    {
        $ownerId = (int) ($listing['owner_id'] ?? 0);

        if ($ownerId !== $userId) {
            return $ownerId;
        }

        return (int) ($chat['first_party'] === $userId ? $chat['second_party'] : $chat['first_party']);
    }
}
