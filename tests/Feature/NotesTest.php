<?php

namespace Tests\Feature;

use OGame\Models\Note;
use OGame\Models\User;
use Tests\IsolatedAccountTestCase;

/**
 * The notes of the player.
 */
class NotesTest extends IsolatedAccountTestCase
{
    /**
     * Notes are written, corrected and deleted. The important ones go first.
     */
    public function testNotes(): void
    {
        $minor = $this->save(['subject' => 'Later', 'priority' => 3, 'text' => '']);
        $important = $this->save(['subject' => 'Now', 'priority' => 1, 'text' => 'Attack <b>']);
        $this->assertSame([$important, $minor], array_column($this->notes(), 'id'));
        $this->assertSame('Attack <b>', $this->notes()[0]['text']);

        $this->assertSame($minor, $this->save(['id' => $minor, 'subject' => 'Changed', 'priority' => 2, 'text' => 'x']));
        $this->assertSame('Changed', $this->notes()[1]['subject']);

        $this->postJson(route('notes.delete'), ['id' => $minor])->assertOk();
        $this->assertSame([$important], array_column($this->notes(), 'id'));

        $this->postJson(route('notes.save'), ['subject' => '', 'priority' => 1])->assertUnprocessable();
    }

    /**
     * Nobody reads or touches the notes of another player.
     */
    public function testNotesOfOthers(): void
    {
        $note = new Note();
        $note->forceFill(['user_id' => User::factory()->create()->id, 'priority' => 1, 'subject' => 'Secret', 'content' => 'x'])->save();

        $this->assertSame([], $this->notes());
        $this->postJson(route('notes.save'), ['id' => $note->id, 'subject' => 'Mine', 'priority' => 1, 'text' => ''])
            ->assertJsonPath('success', false);
        $this->postJson(route('notes.delete'), ['id' => $note->id]);

        $this->assertSame('Secret', $note->refresh()->subject);
    }

    /**
     * @param array<string, mixed> $input
     */
    private function save(array $input): int
    {
        return $this->postJson(route('notes.save'), $input)->assertOk()->assertJsonPath('success', true)->json('id');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function notes(): array
    {
        return $this->interfaceState($this->get('/notes')->assertOk())['notes'];
    }
}
