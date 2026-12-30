<?php

namespace OGame\Http\Controllers\Admin;

use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use OGame\Http\Controllers\OGameController;
use OGame\Services\AdminStateService;
use OGame\Services\SettingsService;

class RulesController extends OGameController
{
    /**
     * Shows the editor of the rules and the legal texts.
     *
     * @throws Exception
     */
    public function index(AdminStateService $state): View
    {
        return view('ingame.base')->with(['page' => 'admin', 'screen' => 'rules', 'state' => $state->page('rules')]);
    }

    /**
     * Saves all content.
     *
     * @param SettingsService $settingsService
     * @return RedirectResponse
     */
    public function update(SettingsService $settingsService): RedirectResponse
    {
        $settingsService->set('rules_content', (string)request('rules_content', ''));
        $settingsService->set('legal_content', (string)request('legal_content', ''));
        $settingsService->set('privacy_policy_content', (string)request('privacy_policy_content', ''));
        $settingsService->set('terms_content', (string)request('terms_content', ''));
        $settingsService->set('contact_content', (string)request('contact_content', ''));

        return redirect()->route('admin.rules.index')->with('success', __('t_admin.done.saved'));
    }
}
