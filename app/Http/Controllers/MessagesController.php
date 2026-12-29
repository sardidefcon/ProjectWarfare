<?php

namespace OGame\Http\Controllers;

use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use OGame\Services\MessageService;
use OGame\Services\ReportStateService;

class MessagesController extends OGameController
{
    /**
     * Shows the reports screen, which the interface draws from the state.
     *
     * @throws Exception
     */
    public function index(Request $request, ReportStateService $reports): View
    {
        $this->setBodyId('messages');

        return view('ingame.base')->with([
            'page' => 'reports',
            'screen' => 'reports',
            'state' => $reports->page($request->string('folder')->value(), $request->integer('p', 1)),
        ]);
    }

    /**
     * Deletes a message, or all messages of a folder that have been seen.
     */
    public function delete(Request $request, MessageService $messages): JsonResponse
    {
        $input = $request->validate([
            'message' => 'required_without:folder|integer',
            'folder' => ['required_without:message', Rule::in(array_keys(MessageService::FOLDERS))],
        ]);

        if (isset($input['message'])) {
            $messages->deleteMessage((int)$input['message']);
        } else {
            $messages->emptyFolder($input['folder']);
        }

        return response()->json(['success' => true]);
    }
}
