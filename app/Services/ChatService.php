<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\AppException;
use App\Repositories\ChatRepository;

class ChatService
{
    private ChatRepository $chat;

    public function __construct()
    {
        $this->chat = new ChatRepository();
    }

    public function startOrReplyAsCustomer(int $customerId, ?int $conversationId, string $content, string $subject = 'Tư vấn sản phẩm & đơn hàng'): array
    {
        $content = trim($content);
        if ($content === '') {
            throw new AppException('Nội dung tin nhắn không được để trống.', 422);
        }

        if ($conversationId !== null && $conversationId > 0) {
            $conv = $this->chat->findById($conversationId);
            if (!$conv || (int) $conv['customer_id'] !== $customerId) {
                throw new AppException('Không tìm thấy hội thoại.', 404);
            }
        } else {
            $conversationId = $this->chat->createConversation($customerId, trim($subject) ?: 'Hỗ trợ khách hàng');
        }

        $msgId = $this->chat->addMessage($conversationId, $customerId, $content);
        return ['conversation_id' => $conversationId, 'message_id' => $msgId];
    }

    public function replyAsStaff(int $staffId, int $conversationId, string $content): int
    {
        $content = trim($content);
        if ($content === '') {
            throw new AppException('Nội dung phản hồi không được để trống.', 422);
        }
        $conv = $this->chat->findById($conversationId);
        if (!$conv) {
            throw new AppException('Không tìm thấy hội thoại.', 404);
        }
        if (empty($conv['assigned_staff_id'])) {
            $this->chat->assignStaff($conversationId, $staffId);
        }
        return $this->chat->addMessage($conversationId, $staffId, $content);
    }
}
