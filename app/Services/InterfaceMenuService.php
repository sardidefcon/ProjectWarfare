<?php

namespace OGame\Services;

/**
 * Everything the player can go to, grouped for the menu. The most used places have a picture.
 */
class InterfaceMenuService
{
    /**
     * Windows of the old interface that are shown on a page of their own until they are redesigned.
     *
     * @see \OGame\Http\Controllers\ToolController
     */
    public const array TOOLS = [
        'notes' => 'notes.overlay',
        'search' => 'search.overlay',
        'name' => 'changenick.overlay',
        'abandon' => 'planetabandon.overlay',
        'jump-gate' => 'jumpgate.index',
        'alliance-depot' => 'alliance-depot.index',
        'server' => 'serversettings.overlay',
        'rules' => 'rules.ajax',
        'legal' => 'legal.ajax',
    ];

    /**
     * Languages of the switcher, which is hidden unless it is enabled in the configuration.
     */
    private const array LANGUAGES = ['en' => 'EN', 'it' => 'IT', 'nl' => 'NL', 'fr' => 'FR', 'zh-TW' => '繁體中文'];

    /**
     * @return array<int, array{title: string, items: array<int, array{label: string, url: string, image?: string, count?: string, post?: bool}>}>
     */
    public function sections(PlayerService $player): array
    {
        $sections = [
            $this->section('command', [
                $this->item('merchant', route('merchant.index'), 'merchant'),
                $this->item('alliance', route('alliance.index'), 'alliance'),
                $this->item('ranking', route('highscore.index'), 'overview-normal'),
                $this->item('officers', route('premium.index'), 'officers'),
                $this->item('class', route('characterclass.index'), 'commander'),
                $this->item('market', route('merchant.resource-market'), 'market'),
            ]),
            $this->section('contacts', [
                $this->item('movement', route('fleet.movement')),
                $this->item('messages', route('messages.index'), count: 'messages'),
                $this->item('chat', route('chat.index'), count: 'chat'),
                $this->item('buddies', route('buddies.index'), count: 'buddies'),
                $this->item('search', $this->tool('search')),
                $this->item('notes', $this->tool('notes')),
            ]),
            $this->section('supplies', [
                $this->item('shop', route('shop.index')),
                $this->item('inventory', route('shop.index') . '#page=inventory'),
                $this->item('rewards', route('rewards.index')),
                $this->item('production', route('resources.settings')),
            ]),
            $this->section('account', [
                $this->item('settings', route('options.index')),
                $this->item('name', $this->tool('name')),
                $this->item('server', $this->tool('server')),
                $this->item('rules', $this->tool('rules')),
                $this->item('legal', $this->tool('legal')),
                [...$this->item('logout', route('logout')), 'post' => true],
            ]),
        ];

        if (config('app.language_switcher')) {
            $sections[] = $this->section('language', array_map(
                fn (string $language, string $label): array => ['label' => $label, 'url' => route('language.switch', ['lang' => $language])],
                array_keys(self::LANGUAGES),
                self::LANGUAGES,
            ));
        }

        if (app('impersonate')->isImpersonating()) {
            $sections[] = $this->section('masquerade', [$this->item('leave_masquerade', route('impersonate.leave'))]);
        } elseif ($player->isAdmin()) {
            $sections[] = $this->section('admin', [
                $this->item('admin_shortcuts', route('admin.developershortcuts.index')),
                $this->item('admin_settings', route('admin.serversettings.index')),
                $this->item('admin_fleets', route('admin.fleettiming.index')),
                $this->item('admin_rules', route('admin.rules.index')),
                $this->item('admin_server', route('admin.server-administration.index')),
            ]);
        }

        return $sections;
    }

    private function tool(string $tool): string
    {
        return route('tool.show', ['tool' => $tool]);
    }

    /**
     * @param array<int, array{label: string, url: string, image?: string, count?: string, post?: bool}> $items
     * @return array{title: string, items: array<int, array{label: string, url: string, image?: string, count?: string, post?: bool}>}
     */
    private function section(string $key, array $items): array
    {
        return ['title' => __("t_interface.menu.sections.{$key}"), 'items' => $items];
    }

    /**
     * @param string|null $image Name of the picture, only for the most used items.
     * @param string|null $count Which of the counters of the interface state belongs to this item.
     * @return array{label: string, url: string, image?: string, count?: string}
     */
    private function item(string $key, string $url, string|null $image = null, string|null $count = null): array
    {
        return [
            'label' => __("t_interface.menu.{$key}"),
            'url' => $url,
            ...($image === null ? [] : ['image' => "/img/interface/headers/{$image}.webp"]),
            ...($count === null ? [] : ['count' => $count]),
        ];
    }
}
