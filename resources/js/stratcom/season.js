/** The season pass: a track of levels with a row of rewards for everybody and another one for those who buy it. */

import { closeDossier, openDossier, register } from './dossiers.js';
import { clock, number } from './format.js';
import { card, mug, sample } from './looks.js';
import { send } from './orders.js';
import { collect } from './quests.js';
import { store, t, urls } from './store.js';
import { $, button, heading, icon, line, picture, timeLeft, toast } from './ui.js';

/** Without room beside the track, rewards open in a dossier. */
const NARROW = matchMedia('(max-width: 759px), (max-height: 500px)');

const TRACKS = ['free', 'pass'];
const LOOKS = ['avatar', 'frame', 'title', 'emblem', 'flag'];

const season = () => store.state.staff.season;
const look = () => store.state.player.look;
const isLook = ({ kind }) => LOOKS.includes(kind);

/** The reward that the player is looking at. */
let open = null;

const all = () => [
    ...season().before.map((reward) => ({ ...reward, track: 'before' })),
    ...season().levels.flatMap(({ level, ...tracks }) => TRACKS.filter((track) => tracks[track]).map((track) => ({ ...tracks[track], level, track }))),
];
const find = (key) => all().find((reward) => reward.key === key);
const chosen = () => find(open) ?? all().find(({ state }) => state === 'waiting') ?? all().find(({ state, track }) => state === 'ahead' && (track === 'free' || season().bought)) ?? all()[0];

/* ---------- at the top ---------- */

const influence = (amount) => `<img src="${picture('influence')}" alt="${t('influence')}">${number(amount)}`;

const buyButton = () => button('dossier', `${t('season.buy')} ${influence(season().price)}`, { value: 'buy-pass', style: 'go' });

export function hero(tabs) {
    const { number: count, name, running, ends, starts, level, levels, into, perLevel, bought } = season();
    const isLast = level === levels.length;
    const when = running ? `${t('season.left')} ${timeLeft(ends)}` : t(starts > store.state.now ? 'season.not_yet' : 'season.over');

    return `<header class="saga pass-head" data-key="pass-head">${tabs}
        <div class="episode" data-key="season-${count}" style="--im:url(${picture('headers/platform')})">
            <div class="stars">${mug({ avatar: 'raider', frame: 'tide' }, { isLarge: true })}${mug({ avatar: 'admiral', frame: 'gold' }, { isLarge: true })}</div>
            <div><small>${t('season.number', { number: count })} · ${when}</small><h1>${name}</h1>
                <div class="rank"><b class="lv" aria-label="${t('season.level', { level })}">${level}</b><span><span>${isLast ? t('season.last_level') : t('season.next_level', { level: level + 1, into: number(into), total: number(perLevel) })}</span><i style="--p:${(into / perLevel) * 100}%"></i></span></div></div>
            <div class="deal">${bought ? `<p class="owned">${icon('check')}${t('season.bought')}</p>` : running ? buyButton() : ''}</div></div></header>`;
}

/* ---------- the track ---------- */

/** What a reward looks like. The first picture is the one that flies when it is collected. */
const show = ({ kind, what }) => ({
    influence: () => `<img class="thing" src="${picture('influence')}" alt="">`,
    item: () => `<img class="thing" src="${picture(`items/${what}`)}" alt="">`,
}[kind] ?? (() => sample(kind, what, look().avatar)))();

const claimButton = ({ key }) => button('collect-level', t('story.claim'), { value: key, style: 'go claim' });

const nameOf = (reward) => (reward.kind === 'influence' ? `${number(reward.what)} ${reward.name}` : reward.name);

const MARKS = { claimed: 'check', needs_pass: 'lock' };

function cell(reward, track) {
    if (!reward) return `<div class="cell none ${track}" data-key="none"></div>`;

    const { key, state, kind, what } = reward;

    return `<div class="cell ${track} ${state} of-${kind} ${chosen().key === key ? 'on' : ''}" data-reward data-key="cell-${key}">
        ${button('season-reward', `<span class="shown" data-prize="${kind === 'influence' ? 'influence' : 'look'}" data-figure="${kind === 'influence' ? number(what) : ''}">${show(reward)}</span><span class="n">${nameOf(reward)}</span>${MARKS[state] ? `<em>${icon(MARKS[state])}</em>` : ''}`, {
            value: key, 'aria-pressed': chosen().key === key ? 'true' : 'false', 'aria-label': `${t('season.level', { level: reward.level })}, ${t(`season.track.${track}`)}: ${nameOf(reward)}, ${t(`season.states.${state}`)}`,
        })}${state === 'waiting' ? claimButton(reward) : ''}</div>`;
}

export function list() {
    const { levels, level, before, paused, bought, into, perLevel } = season();
    const share = (at) => (at <= level ? 100 : at === level + 1 ? (into / perLevel) * 100 : 0);

    return `${paused ? `<p class="locked">${icon('lock')}<span>${t('season.paused')}</span></p>` : ''}
        ${before.length ? `<h2>${t('season.before')}</h2><div class="kept">${before.map((reward) => cell(reward, 'free')).join('')}</div>` : ''}
        <div class="track"><div class="names"><b>${t('season.track.free')}</b><b class="${bought ? '' : 'closed'}">${bought ? '' : icon('lock')}${t('season.track.pass')}</b></div>
            <div class="levels" data-key="levels">${levels.map((row) => `<section class="level ${row.level <= level ? 'reached' : ''} ${row.level === level ? 'here' : ''}" data-key="level-${row.level}">
                ${cell(row.free && { ...row.free, level: row.level }, 'free')}<b class="lv" style="--p:${share(row.level)}%"><span>${row.level}</span></b>${cell(row.pass && { ...row.pass, level: row.level }, 'pass')}</section>`).join('')}</div></div>`;
}

/** Brings the first reward to collect, or the current level, into view. */
export function showLevel() {
    const { levels, level } = season();
    const target = levels.find(({ free, pass }) => [free, pass].some((reward) => reward?.state === 'waiting'))?.level ?? Math.max(1, level);
    const element = $(`[data-key="level-${target}"]`);
    const track = $('.levels');
    if (!element) return;

    if (track.scrollWidth > track.clientWidth + 2) track.scrollLeft = element.offsetLeft - track.offsetLeft - element.offsetWidth * 1.5;
    else if (target > 3) element.scrollIntoView({ block: 'center' });
}

/* ---------- on paper ---------- */

/** What is only to look at is seen on the player, as the others would see it. */
function preview(reward) {
    if (isLook(reward)) return card({ ...look(), [reward.kind]: reward.what }, store.state.player.name);

    return `<div class="portrait"><img src="${picture(reward.kind === 'item' ? `items/${reward.what}` : 'influence')}" alt=""></div>`;
}

const describe = (reward) => `${preview(reward)}<div><p class="stencil">${t(`season.track.${reward.track}`)} · ${t('season.level', { level: reward.level })}</p><h2>${nameOf(reward)}</h2>
    <p class="t">${reward.use}</p>${isLook(reward) ? `<p class="t">${t('season.only_looks')}</p>` : ''}</div>`;

function order(reward) {
    const { key, state, kind, what, level } = reward;
    const { merits, perLevel, running } = season();
    if (state === 'waiting') return `<p class="ok">${t('story.claim_note')}</p>${claimButton(reward)}`;
    if (state === 'needs_pass') return running ? `<p>${t('season.needs_pass')}</p>${buyButton()}` : `<p>${t('season.over')}</p>`;
    if (state === 'ahead') return running ? `<p>${t('season.missing', { merits: number(level * perLevel - merits) })}</p>` : `<p>${t('season.over')}</p>`;
    if (!isLook(reward)) return `<p class="ok">${t('season.states.claimed')}</p>`;

    return look()[kind] === what ? `<p class="ok">${t('season.in_use')}</p>` : `<p class="ok">${t('season.yours')}</p>${button('wear', t('season.use'), { value: `${kind}:${what}`, style: 'go', 'data-reward-key': key })}`;
}

export const paper = () => describe(chosen());
export const signature = () => order(chosen());

/* ---------- actions ---------- */

/** Puts something on, or takes it off without a name. */
export const wear = (value, then = () => {}) => {
    const [kind, name] = value.split(':');

    return send(urls.wear, { kind, name: name || null }, () => {
        toast(t(name ? 'looks.changed' : 'looks.removed'));
        then();
    });
};

/** @param {() => void} draw */
export const actions = (draw) => ({
    'season-reward'(key) {
        open = key;
        draw();
        if (NARROW.matches) openDossier('season-reward', key);
    },

    'collect-level'(key) {
        const [number_, track, level] = key.split('-');
        const reward = find(key);
        closeDossier();
        collect('collect-level', key, urls.collectLevel, { season: Number(number_), track, level: Number(level) }, () => {
            open = key;
            draw();
            if (isLook(reward)) toast(t('season.won', { name: reward.name }));
        });
    },

    'buy-pass': () => send(urls.buyPass, {}, () => {
        closeDossier();
        draw();
        toast(t('season.now_bought'));
    }),

    wear: (value) => wear(value, () => {
        closeDossier();
        draw();
    }),
});

register({
    'season-reward'(key) {
        const reward = find(key);

        return reward && { body: describe(reward), foot: order(reward) };
    },

    'buy-pass'() {
        const { price, levels, ends, level, bought } = season();
        if (bought) return null;

        const rewards = levels.map(({ pass }) => pass).filter(Boolean);
        const now = rewards.filter(({ state }) => state === 'needs_pass').length;
        const missing = price - store.state.player.influence;
        const count = (kinds) => rewards.filter(({ kind }) => kinds.includes(kind)).length;

        return {
            body: `${heading(t('season.buy_question'), season().name)}${line(t('price'), number(price), { image: picture('influence') })}
                ${line(t('season.lasts'), clock(ends), { image: picture('time') })}
                <h2>${t('season.brings', { count: rewards.length })}</h2>
                ${line(t('season.kinds.avatar'), count(['avatar']))}${line(t('season.kinds.others'), count(['frame', 'title', 'emblem', 'flag']))}${line(t('season.kinds.item'), count(['item']))}
                <p class="t">${now ? t('season.at_once', { count: now, level }) : t('season.step_by_step')}</p><p class="t">${t('season.never_lost')}</p>`,
            foot: `${missing > 0 ? `<p>${t('missing_influence', { amount: number(missing) })}</p>` : ''}${button('buy-pass', `${t('season.buy')} ${influence(price)}`, { style: 'go', disabled: missing > 0 })}${button('close', t('back'), { style: 'plate' })}`,
        };
    },
});
