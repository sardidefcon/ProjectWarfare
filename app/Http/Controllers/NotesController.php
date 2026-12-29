<?php

namespace OGame\Http\Controllers;

use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use OGame\Services\NoteService;

/**
 * The notes that a player keeps.
 */
class NotesController extends OGameController
{
    /**
     * @throws Exception
     */
    public function index(NoteService $notes): View
    {
        return view('ingame.base')->with(['page' => 'notes', 'screen' => 'notes', 'state' => $notes->page()]);
    }

    /**
     * Saves a note, which is a new one unless it has an id.
     */
    public function save(Request $request, NoteService $notes): JsonResponse
    {
        $input = $request->validate([
            'id' => 'nullable|integer',
            'priority' => 'required|integer|between:1,3',
            'subject' => 'required|string|max:32',
            'text' => 'nullable|string|max:5000',
        ]);
        $values = ['priority' => (int)$input['priority'], 'subject' => $input['subject'], 'content' => $input['text'] ?? ''];

        if (empty($input['id'])) {
            return response()->json(['success' => true, 'id' => $notes->createNoteForUser($values)->id]);
        }
        if (!$notes->noteExistsAndBelongsToUser((int)$input['id'])) {
            return response()->json(['success' => false, 'message' => __('t_interface.account.no_note')]);
        }

        return response()->json(['success' => true, 'id' => $notes->updateNoteForUser((int)$input['id'], $values)->id]);
    }

    public function delete(Request $request, NoteService $notes): JsonResponse
    {
        $notes->deleteMarkedNotes([(int)$request->validate(['id' => 'required|integer'])['id']]);

        return response()->json(['success' => true]);
    }
}
