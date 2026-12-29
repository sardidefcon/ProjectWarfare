<?php

namespace OGame\Services;

use Exception;
use OGame\Models\Note;
use RuntimeException;

/**
 * Class NoteService.
 *
 * NoteService object.
 *
 * @package OGame\Services
 */
class NoteService
{
    /**
     * NoteService constructor.
     */
    public function __construct(
        /**
         * The PlayerService object.
         */
        private PlayerService $player,
        private InterfaceStateService $interface,
    ) {
    }

    /**
     * Create a new note for a player.
     *
     * @param array<string, mixed> $data
     * @return Note
     */
    public function createNoteForUser(array $data): Note
    {
        $note = new Note();
        $note->user_id = $this->player->getId();
        $note->priority = $data['priority'];
        $note->subject = $data['subject'];
        $note->content = $data['content'];
        $note->save();

        return $note;
    }

    /**
     * Update a specific note for the current user.
     *
     * @param int $noteId
     * @param array<string, mixed> $data
     * @return Note
     */
    public function updateNoteForUser(int $noteId, array $data): Note
    {
        $note = Note::where('id', $noteId)
            ->where('user_id', $this->player->getId())
            ->first();

        if ($note === null) {
            throw new RuntimeException('Note not found.');
        }

        $note->update($data);

        return $note;
    }

    /**
     * Deletes marked notes.
     *
     * @param int[] $noteIds
     * @return void
     */
    public function deleteMarkedNotes(array $noteIds): void
    {
        Note::whereIn('id', $noteIds)
            ->where('user_id', $this->player->getId())
            ->delete();
    }

    /**
     * Check if a note exists and belongs to the current user.
     *
     * @param int $noteId
     * @return bool
     */
    public function noteExistsAndBelongsToUser(int $noteId): bool
    {
        return Note::where('id', $noteId)
            ->where('user_id', $this->player->getId())
            ->exists();
    }

    /**
     * What the interface shows: the most important notes first, and the newest of them.
     *
     * @return array<string, mixed>
     * @throws Exception
     */
    public function page(): array
    {
        $notes = Note::where('user_id', $this->player->getId())->orderBy('priority')->orderByDesc('updated_at')->orderByDesc('id')->get();

        return [
            ...$this->interface->frame(),
            'notes' => $notes->map(fn (Note $note): array => [
                'id' => $note->id,
                'subject' => (string)$note->subject,
                'text' => (string)$note->content,
                'priority' => $note->priority,
                'time' => (int)$note->updated_at?->timestamp,
            ])->all(),
        ];
    }
}
