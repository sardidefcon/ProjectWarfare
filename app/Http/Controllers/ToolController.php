<?php

namespace OGame\Http\Controllers;

use Illuminate\View\View;
use OGame\Services\InterfaceMenuService;

/**
 * Shows a window of the old interface, such as the notes, on a page of its own.
 */
class ToolController extends OGameController
{
    public function show(string $tool): View
    {
        abort_unless(isset(InterfaceMenuService::TOOLS[$tool]), 404);

        return view('ingame.tool')->with([
            'title' => __('t_interface.tools.' . $tool),
            // The scripts of the notes look for their window under another name.
            'class' => $tool === 'notes' ? 'notices' : $tool,
            'url' => route(InterfaceMenuService::TOOLS[$tool]),
        ]);
    }
}
