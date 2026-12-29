<?php

namespace OGame\Http\Controllers;

use Illuminate\View\View;
use OGame\Services\InterfaceMenuService;

/**
 * Shows a window of the old interface, such as the one to abandon a base, on a page of its own.
 */
class ToolController extends OGameController
{
    public function show(string $tool): View
    {
        abort_unless(isset(InterfaceMenuService::TOOLS[$tool]), 404);

        return view('ingame.tool')->with([
            'title' => __('t_interface.tools.' . $tool),
            'class' => $tool,
            'url' => route(InterfaceMenuService::TOOLS[$tool]),
        ]);
    }
}
