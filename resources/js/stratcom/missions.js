/** Missions of the day and of the week, which are in the campaign. */

import { number, short } from './format.js';
import { send } from './orders.js';
import { store, t, urls } from './store.js';
import { button, icon, line, link, objectImage, picture, timeLeft, toast } from './ui.js';

const IMAGES = {
    login: picture('avatars/commander'),
    spy: objectImage('espionage_probe'),
    expedition: objectImage('pathfinder'),
    transport: objectImage('small_cargo'),
    transport_amount: objectImage('large_cargo'),
    deploy: objectImage('cruiser'),
    defenses: objectImage('rocket_launcher'),
    defense_cost: objectImage('gauss_cannon'),
    ships: objectImage('light_fighter'),
    ship_cost: objectImage('shipyard'),
    recycle: objectImage('recycler'),
    bid: picture('headers/auction'),
    upgrade: objectImage('robot_factory'),
    research: objectImage('research_lab'),
    win: objectImage('battle_ship'),
};

export const missionImage = (kind) => IMAGES[kind];

const missions = () => store.state.staff.missions;
const all = () => [...missions().day.missions, ...missions().week.missions];

/** A week is over once enough of its missions are done. */
const isOver = ({ done, rewarded }) => done >= rewarded;
const isClosed = (mission) => mission.done || (mission.period === 'week' && isOver(missions().week));

/** The mission on paper: the one the player chose, the first to collect or the first that is left. */
const chosen = (id) => all().find((mission) => mission.id === Number(id)) ?? all().find(({ ready }) => ready) ?? all().find((mission) => !isClosed(mission)) ?? all()[0];

const share = ({ progress, goal }) => Math.min(100, (progress / goal) * 100);

export const missionPrizes = ({ merits, influence }) => `<em data-prize="merits">${icon('chevrons-up')}${number(merits)}</em>${influence
    ? `<em data-prize="influence"><img src="${picture('influence')}" alt="${t('influence')}">${number(influence)}</em>` : ''}`;

/** Collects its reward. quests.js answers it. */
export const collectButton = (id) => button('collect', t('story.claim'), { value: id, style: 'go claim' });

const hint = ({ ready, waiting, done, end }) => {
    if (ready) return `<small>${t('mission_ready')}</small>`;

    return waiting && !done ? `<small>${t('mission_waiting', { time: timeLeft(end) })}</small>` : '';
};

const face = (mission, open) => button('open', `<img src="${IMAGES[mission.kind]}" alt="">
        <span class="tx"><b>${mission.name}</b>${hint(mission)}
            <i style="--p:${share(mission)}%"></i></span>
        <span class="count">${mission.done ? icon('check') : `${short(mission.progress)} / ${short(mission.goal)}`}</span>
        <span class="prize">${missionPrizes(mission)}</span>`, {
    value: mission.id, style: `task ${mission.ready ? 'ready' : mission.done ? 'done' : isClosed(mission) ? 'closed' : ''}`, 'aria-pressed': mission.id === open?.id ? 'true' : 'false', 'data-key': `mission-${mission.id}`,
});

const row = (mission, open) => (mission.ready ? `<div class="collectable" data-reward data-key="ready-${mission.id}">${face(mission, open)}${collectButton(mission.id)}</div>` : face(mission, open));

function group(period, open) {
    const { missions: list, done, rewarded, locked, next } = missions()[period];
    const isWeekDone = period === 'week' && isOver(missions().week);

    return `<section class="tasklist"><h2>${t(`missions_of.${period}`)} <small>${period === 'week' ? `${t('missions_done', { done, total: rewarded })} · ` : ''}${t(`missions_next.${period}`, { time: timeLeft(next) })}</small></h2>
        ${isWeekDone ? `<p class="t">${t('missions_enough')}</p>` : ''}${list.map((mission) => row(mission, open)).join('')}
        ${locked > 0 && !isWeekDone ? `<p class="locked">${icon('lock')}<span>${t('missions_locked')}</span></p>` : ''}</section>`;
}

export function list(id) {
    const open = chosen(id);
    const { season: pass } = store.state.staff;

    return `<div class="season" style="--im:url(${picture('headers/campaign')})"><div><h1>${t('season.level', { level: pass.level })}</h1><p>${pass.level === pass.levels.length ? t('season.last_level') : t('season.next_level', { level: pass.level + 1, into: number(pass.into), total: number(pass.perLevel) })}</p><i style="--p:${(pass.into / pass.perLevel) * 100}%"></i></div>${button('story-part', t('season.see'), { value: 'pass', style: 'plate' })}</div>
        ${missions().paused ? `<p class="locked">${icon('lock')}<span>${t('missions_paused')}</span></p>` : `<div class="tasks">${group('day', open)}${group('week', open)}</div>`}`;
}

export function paper(id) {
    const mission = chosen(id);
    if (!mission) return `<div><h2>${t('campaign')}</h2><p class="t">${t('missions_paused')}</p></div>`;

    const { kind, name, use, progress, goal, merits, influence, done, end } = mission;

    return `<div class="portrait"><img src="${IMAGES[kind]}" alt=""></div>
        <div><h2>${name}</h2><p class="t">${use}</p>
            ${line(t('mission_progress'), `${number(progress)} / ${number(goal)}`)}<div class="meter" style="--p:${share(mission)}%"></div>
            ${done ? '' : line(t('mission_ends'), timeLeft(end), { image: picture('time') })}
            <h2>${t('mission_rewards')}</h2>${line(t('merits'), number(merits))}${influence ? line(t('influence'), number(influence), { image: picture('influence') }) : ''}</div>`;
}

export function signature(id) {
    const mission = chosen(id);
    if (!mission) return '';
    if (mission.ready) return `<p class="ok">${t('story.claim_note')}</p>${collectButton(mission.id)}`;
    if (mission.done) return `<p class="ok">${t('mission_done')}</p>`;
    if (isClosed(mission)) return `<p>${t('mission_not_needed')}</p>`;

    const { canChange } = missions();
    const isDaily = mission.period === 'day';
    const change = isDaily ? button('change-mission', t('mission_change'), { value: mission.id, style: 'plate', disabled: !canChange }) : '';

    return `<p class="ok">${t('mission_on_its_own')}${isDaily ? ` ${t(canChange ? 'mission_change_use' : 'mission_change_used')}` : ''}</p>
        <div class="two">${change}${link(mission.url, t('mission_go'), { style: 'go' })}</div>`;
}

/** @param {(id: number) => void} show Puts a mission on paper. */
export const actions = (show) => ({
    'change-mission': (id) => send(urls.changeMission, { mission: id }, () => {
        show(Number(id));
        toast(t('mission_changed', { name: chosen(id).name }));
    }),
});
