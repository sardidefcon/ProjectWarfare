<?php

namespace Tests\Feature;

use OGame\Models\Alliance;
use OGame\Models\User;
use OGame\Services\AllianceService;
use OGame\Services\BuddyService;
use OGame\Services\ChatService;
use Tests\IsolatedAccountTestCase;

/**
 * Test chat system functionality.
 */
class ChatTest extends IsolatedAccountTestCase
{
    /**
     * Create an alliance for the current user via the AllianceService.
     */
    private function createAllianceForCurrentUser(): Alliance
    {
        $allianceService = resolve(AllianceService::class);
        $tag = 'CT' . substr(md5(uniqid((string) mt_rand(), true)), 0, 5);
        $name = 'ChatTestAlliance ' . substr(md5(uniqid((string) mt_rand(), true)), 0, 8);

        return $allianceService->createAlliance($this->currentUserId, $tag, $name);
    }

    /**
     * Test that the chat index page loads correctly.
     */
    public function testChatPageLoads(): void
    {
        $contacts = $this->interfaceState($this->get('/chat')->assertStatus(200))['contacts'];

        $this->assertNull($contacts['thread']);
        $this->assertNull($contacts['alliance']);
        $this->assertSame([], $contacts['people']);
    }

    /**
     * Test that the chat page shows a player chat thread when playerId is provided.
     */
    public function testChatPageShowsPlayerThread(): void
    {
        $otherUser = User::factory()->create(['username' => 'ChatPartner' . time()]);

        $contacts = $this->interfaceState($this->get('/chat?playerId=' . $otherUser->id)->assertStatus(200))['contacts'];

        $this->assertSame($otherUser->id, $contacts['thread']['player']);
        $this->assertSame([], $contacts['thread']['messages']);
        $this->assertSame($otherUser->username, $contacts['people'][0]['name']);
        $this->assertNull($contacts['people'][0]['online'], 'Only comrades and allies show whether they are online.');
    }

    /**
     * Test sending a direct message via the ChatService.
     */
    public function testSendDirectMessage(): void
    {
        $otherUser = User::factory()->create();
        $chatService = resolve(ChatService::class);

        $message = $chatService->sendDirectMessage(
            $this->currentUserId,
            $otherUser->id,
            'Hello there!'
        );

        $this->assertNotNull($message);
        $this->assertEquals($this->currentUserId, $message->sender_id);
        $this->assertEquals($otherUser->id, $message->recipient_id);
        $this->assertEquals('Hello there!', $message->message);
        $this->assertNull($message->alliance_id);

        $this->assertDatabaseHas('chat_messages', [
            'id' => $message->id,
            'sender_id' => $this->currentUserId,
            'recipient_id' => $otherUser->id,
            'message' => 'Hello there!',
        ]);
    }

    /**
     * Test sending a direct message via the controller endpoint.
     */
    public function testSendDirectMessageViaController(): void
    {
        $otherUser = User::factory()->create();

        $this->post('/chat/send', ['playerId' => $otherUser->id, 'text' => 'Hello from controller!'])
            ->assertStatus(200)
            ->assertJson(['success' => true]);

        $this->assertDatabaseHas('chat_messages', [
            'sender_id' => $this->currentUserId,
            'recipient_id' => $otherUser->id,
            'message' => 'Hello from controller!',
        ]);
    }

    /**
     * Test that sending an empty message is rejected.
     */
    public function testSendEmptyMessageRejected(): void
    {
        $otherUser = User::factory()->create();

        $this->post('/chat/send', ['playerId' => $otherUser->id, 'text' => '   '])
            ->assertStatus(422)
            ->assertJson(['success' => false, 'message' => __('t_interface.chat.empty')]);
        $this->assertDatabaseMissing('chat_messages', ['sender_id' => $this->currentUserId]);
    }

    /**
     * Test that sending a message that is too long is rejected.
     */
    public function testSendTooLongMessageRejected(): void
    {
        $otherUser = User::factory()->create();

        $this->post('/chat/send', ['playerId' => $otherUser->id, 'text' => str_repeat('a', 2001)])
            ->assertStatus(422)
            ->assertJson(['success' => false, 'message' => __('t_interface.chat.too_long')]);
        $this->assertDatabaseMissing('chat_messages', ['sender_id' => $this->currentUserId]);
    }

    /**
     * Test that sending a message to yourself is rejected.
     */
    public function testCannotMessageSelf(): void
    {
        $this->post('/chat/send', ['playerId' => $this->currentUserId, 'text' => 'Talking to myself'])
            ->assertStatus(422)
            ->assertJson(['success' => false, 'message' => __('t_interface.chat.no_conversation')]);
        $this->assertDatabaseMissing('chat_messages', ['sender_id' => $this->currentUserId]);
    }

    /**
     * Test that an ignored player cannot send messages.
     */
    public function testIgnoredPlayerCannotMessage(): void
    {
        $otherUser = User::factory()->create();

        // Other user ignores current user
        resolve(BuddyService::class)->ignorePlayer($otherUser->id, $this->currentUserId);

        $this->post('/chat/send', ['playerId' => $otherUser->id, 'text' => 'You should not see this'])
            ->assertStatus(422)
            ->assertJson(['success' => false, 'message' => __('t_interface.chat.ignored')]);
        $this->assertDatabaseMissing('chat_messages', ['sender_id' => $this->currentUserId]);
    }

    /**
     * Test getting conversation history between two players.
     */
    public function testGetConversationHistory(): void
    {
        $otherUser = User::factory()->create();
        $chatService = resolve(ChatService::class);

        // Send a few messages back and forth
        $chatService->sendDirectMessage($this->currentUserId, $otherUser->id, 'Message 1');
        $chatService->sendDirectMessage($otherUser->id, $this->currentUserId, 'Message 2');
        $chatService->sendDirectMessage($this->currentUserId, $otherUser->id, 'Message 3');

        $conversation = $chatService->getConversation($this->currentUserId, $otherUser->id);

        $this->assertCount(3, $conversation);
        $message0 = $conversation[0];
        $message1 = $conversation[1];
        $message2 = $conversation[2];
        if ($message0 === null || $message1 === null || $message2 === null) {
            $this->fail('Conversation message missing.');
        }
        $this->assertEquals('Message 1', $message0->message);
        $this->assertEquals('Message 2', $message1->message);
        $this->assertEquals('Message 3', $message2->message);
    }

    /**
     * Test that a conversation is read in parts, from the latest messages to the oldest.
     */
    public function testReadThreadInParts(): void
    {
        $otherUser = User::factory()->create();
        $chatService = resolve(ChatService::class);
        foreach (range(1, 60) as $number) {
            $chatService->sendDirectMessage($this->currentUserId, $otherUser->id, "Message {$number}");
        }

        $latest = $this->getJson('/chat/thread?playerId=' . $otherUser->id)->assertStatus(200);
        $this->assertCount(50, $latest->json('messages'));
        $this->assertTrue($latest->json('more'));
        $this->assertSame('Message 60', $latest->json('messages.49.text'));
        $this->assertTrue($latest->json('messages.49.mine'));

        $older = $this->getJson('/chat/thread?playerId=' . $otherUser->id . '&before=' . $latest->json('messages.0.id'));
        $this->assertCount(10, $older->json('messages'));
        $this->assertFalse($older->json('more'));
        $this->assertSame('Message 1', $older->json('messages.0.text'));
    }

    /**
     * Test marking messages as read.
     */
    public function testMarkMessagesAsRead(): void
    {
        $otherUser = User::factory()->create();
        $chatService = resolve(ChatService::class);

        // Other user sends messages to current user
        $chatService->sendDirectMessage($otherUser->id, $this->currentUserId, 'Unread 1');
        $chatService->sendDirectMessage($otherUser->id, $this->currentUserId, 'Unread 2');

        // Verify unread count
        $this->assertEquals(2, $chatService->getTotalUnreadMessageCount($this->currentUserId));

        // Mark as read
        $chatService->markAsRead($this->currentUserId, $otherUser->id);

        // Verify all read
        $this->assertEquals(0, $chatService->getTotalUnreadMessageCount($this->currentUserId));
    }

    /**
     * Test unread message counts per sender.
     */
    public function testUnreadCountsPerSender(): void
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        $chatService = resolve(ChatService::class);

        // User1 sends 2 messages, User2 sends 3 messages
        $chatService->sendDirectMessage($user1->id, $this->currentUserId, 'From user1 - 1');
        $chatService->sendDirectMessage($user1->id, $this->currentUserId, 'From user1 - 2');
        $chatService->sendDirectMessage($user2->id, $this->currentUserId, 'From user2 - 1');
        $chatService->sendDirectMessage($user2->id, $this->currentUserId, 'From user2 - 2');
        $chatService->sendDirectMessage($user2->id, $this->currentUserId, 'From user2 - 3');

        $counts = $chatService->getUnreadCounts($this->currentUserId);

        $this->assertEquals(2, $counts[$user1->id]);
        $this->assertEquals(3, $counts[$user2->id]);

        // Total unread
        $this->assertEquals(5, $chatService->getTotalUnreadMessageCount($this->currentUserId));

        // Unread conversation count
        $this->assertEquals(2, $chatService->getUnreadConversationCount($this->currentUserId));
    }

    /**
     * Test getting recent conversations list.
     */
    public function testGetRecentConversations(): void
    {
        $user1 = User::factory()->create(['username' => 'RecentPartner1_' . time()]);
        $user2 = User::factory()->create(['username' => 'RecentPartner2_' . time()]);
        $chatService = resolve(ChatService::class);

        $chatService->sendDirectMessage($this->currentUserId, $user1->id, 'Hello user1');
        $chatService->sendDirectMessage($user2->id, $this->currentUserId, 'Hello from user2');

        $conversations = $chatService->getRecentConversations($this->currentUserId);

        // Should have at least these 2 conversations
        $this->assertGreaterThanOrEqual(2, count($conversations));

        // Check that both partners are present
        $partnerIds = array_column($conversations, 'partner_id');
        $this->assertContains($user1->id, $partnerIds);
        $this->assertContains($user2->id, $partnerIds);

        // Verify conversation data structure
        $user1Conv = collect($conversations)->firstWhere('partner_id', $user1->id);
        if ($user1Conv === null) {
            $this->fail('Conversation not found.');
        }
        $this->assertEquals('Hello user1', $user1Conv['last_message']);
    }

    /**
     * Test canMessagePlayer returns false when player is ignored.
     */
    public function testCanMessagePlayerIgnored(): void
    {
        $otherUser = User::factory()->create();
        $chatService = resolve(ChatService::class);
        $buddyService = resolve(BuddyService::class);

        // Before ignoring
        $this->assertTrue($chatService->canMessagePlayer($this->currentUserId, $otherUser->id));

        // Other user ignores current user
        $buddyService->ignorePlayer($otherUser->id, $this->currentUserId);

        // After ignoring
        $this->assertFalse($chatService->canMessagePlayer($this->currentUserId, $otherUser->id));
    }

    /**
     * Test sending a message with a reply reference.
     */
    public function testSendMessageWithReply(): void
    {
        $otherUser = User::factory()->create();
        $chatService = resolve(ChatService::class);

        // Send initial message
        $original = $chatService->sendDirectMessage($otherUser->id, $this->currentUserId, 'Original message');

        // Reply to it
        $reply = $chatService->sendDirectMessage($this->currentUserId, $otherUser->id, 'My reply', $original->id);

        $this->assertEquals($original->id, $reply->reply_to_id);
        $this->assertNotNull($reply->replyTo);
        $this->assertEquals('Original message', $reply->replyTo->message);
    }

    /**
     * Test sending an alliance chat message via the controller.
     */
    public function testSendAllianceMessageViaController(): void
    {
        $alliance = $this->createAllianceForCurrentUser();

        // Re-fetch and re-authenticate so the user's alliance_id is reflected in auth.
        $this->be(User::findOrFail($this->currentUserId));

        $this->post('/chat/send', ['allianceId' => $alliance->id, 'text' => 'Alliance message!'])
            ->assertStatus(200)
            ->assertJson(['success' => true]);

        $this->assertDatabaseHas('chat_messages', [
            'sender_id' => $this->currentUserId,
            'alliance_id' => $alliance->id,
            'message' => 'Alliance message!',
        ]);
    }

    /**
     * Test that non-alliance members cannot send alliance messages.
     */
    public function testNonMemberCannotSendAllianceMessage(): void
    {
        // Create an alliance via another user so current user is NOT part of it
        $otherUser = User::factory()->create();
        $allianceService = resolve(AllianceService::class);
        $alliance = $allianceService->createAlliance($otherUser->id, 'OA' . substr(md5(uniqid()), 0, 5), 'OtherAlliance');

        $this->post('/chat/send', ['allianceId' => $alliance->id, 'text' => 'Sneaky message'])->assertStatus(422);
        $this->assertDatabaseMissing('chat_messages', ['alliance_id' => $alliance->id]);

        // Nor can they read it.
        $this->getJson('/chat/thread?allianceId=' . $alliance->id)->assertStatus(422);
        $this->assertNull($this->interfaceState($this->get('/chat?allianceId=' . $alliance->id))['contacts']['thread']);
    }

    /**
     * Test the chat page shows alliance chat thread when allianceId is provided.
     */
    public function testChatPageShowsAllianceThread(): void
    {
        $alliance = $this->createAllianceForCurrentUser();
        resolve(ChatService::class)->sendAllianceMessage($this->currentUserId, $alliance->id, 'Alliance test');

        // Re-fetch and re-authenticate so the user's alliance_id is reflected in auth.
        $this->be(User::findOrFail($this->currentUserId));

        $contacts = $this->interfaceState($this->get('/chat?allianceId=' . $alliance->id)->assertStatus(200))['contacts'];

        $this->assertSame($alliance->alliance_tag, $contacts['alliance']['tag']);
        $this->assertSame($alliance->id, $contacts['thread']['alliance']);
        $this->assertSame('Alliance test', $contacts['thread']['messages'][0]['text']);
    }

    /**
     * Test that visiting a player chat thread marks messages as read.
     */
    public function testVisitingChatThreadMarksAsRead(): void
    {
        $otherUser = User::factory()->create();
        $chatService = resolve(ChatService::class);

        // Other user sends messages
        $chatService->sendDirectMessage($otherUser->id, $this->currentUserId, 'Read me 1');
        $chatService->sendDirectMessage($otherUser->id, $this->currentUserId, 'Read me 2');

        $this->assertEquals(2, $chatService->getTotalUnreadMessageCount($this->currentUserId));

        // Visit the chat thread
        $this->get('/chat?playerId=' . $otherUser->id);

        // Messages should now be read
        $this->assertEquals(0, $chatService->getTotalUnreadMessageCount($this->currentUserId));
    }

    /**
     * Test that reading the latest messages of a thread marks them as read.
     */
    public function testReadingAThreadMarksItAsRead(): void
    {
        $otherUser = User::factory()->create();
        $chatService = resolve(ChatService::class);

        $message = $chatService->sendDirectMessage($otherUser->id, $this->currentUserId, 'Unread via thread');
        $this->assertEquals(1, $chatService->getTotalUnreadMessageCount($this->currentUserId));

        // Looking at what came before does not show the new one.
        $this->getJson('/chat/thread?playerId=' . $otherUser->id . '&before=' . $message->id);
        $this->assertEquals(1, $chatService->getTotalUnreadMessageCount($this->currentUserId));

        $this->getJson('/chat/thread?playerId=' . $otherUser->id);
        $this->assertEquals(0, $chatService->getTotalUnreadMessageCount($this->currentUserId));
    }

    /**
     * Test sending a message to a non-existent player.
     */
    public function testSendMessageToNonExistentPlayer(): void
    {
        $this->post('/chat/send', ['playerId' => 999999999, 'text' => 'Hello nobody'])
            ->assertStatus(422)
            ->assertJson(['success' => false, 'message' => __('t_interface.chat.no_conversation')]);
        $this->getJson('/chat/thread?playerId=999999999')->assertStatus(422);
    }
}
