<?php

declare(strict_types=1);

namespace Tests\Core;

use Stratum\Modules\Chat\ChatController;
use Stratum\Modules\Chat\ChatService;
use Tests\TestCase;

/**
 * Regression test for a real IDOR found during the non-API security pass
 * (2026-07-25): ChatController::pollMessages() checked only auth->check(),
 * never room membership, unlike every other chat action (postMessage,
 * room() itself). A logged-in member who was never added to a private
 * room could still read its live message stream by GET-polling
 * /chat/rooms/{id}/messages with a known/guessed room id.
 */
final class ChatPrivateRoomAccessTest extends TestCase
{
    private ?int $roomId = null;

    protected function tearDown(): void
    {
        if ($this->roomId !== null) {
            $this->db->execute('DELETE FROM ' . $this->db->table('chat_messages') . ' WHERE room_id = :id', ['id' => $this->roomId]);
            $this->db->execute('DELETE FROM ' . $this->db->table('chat_room_members') . ' WHERE room_id = :id', ['id' => $this->roomId]);
            $this->db->execute('DELETE FROM ' . $this->db->table('chat_rooms') . ' WHERE id = :id', ['id' => $this->roomId]);
        }

        parent::tearDown();
    }

    public function testNonMemberCannotPollPrivateRoomMessages(): void
    {
        $service = new ChatService($this->db);
        $this->roomId = $service->createAdminRoom('Private Test Room', null, 'private');
        $this->assertIsInt($this->roomId);

        $member = $this->createUser();
        $service->joinRoom($this->roomId, (int) $member['id']);
        $service->postMessage($this->roomId, (int) $member['id'], 'secret private-room content');

        $outsider = $this->createUser();
        $app = $this->asUser($outsider);
        $controller = new ChatController($app);

        $request = $this->makeRequest('GET', '/chat/rooms/' . $this->roomId . '/messages', query: ['after' => '0']);
        $request->setRouteParams(['id' => (string) $this->roomId]);

        $response = $controller->pollMessages($request);

        $this->assertSame(403, $response->status());
        $this->assertStringNotContainsString('secret private-room content', $response->body());
    }

    public function testActualMemberCanStillPollPrivateRoomMessages(): void
    {
        $service = new ChatService($this->db);
        $this->roomId = $service->createAdminRoom('Private Test Room 2', null, 'private');
        $this->assertIsInt($this->roomId);

        $member = $this->createUser();
        $service->joinRoom($this->roomId, (int) $member['id']);
        $service->postMessage($this->roomId, (int) $member['id'], 'visible to members only');

        $app = $this->asUser($member);
        $controller = new ChatController($app);

        $request = $this->makeRequest('GET', '/chat/rooms/' . $this->roomId . '/messages', query: ['after' => '0']);
        $request->setRouteParams(['id' => (string) $this->roomId]);

        $response = $controller->pollMessages($request);

        $this->assertSame(200, $response->status());
        $this->assertStringContainsString('visible to members only', $response->body());
    }
}
