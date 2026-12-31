/** The missions of Captain Varga on every screen: her button, the list that follows them and the rewards to collect. */

import { ask, refresh } from './api.js';
import { number } from './format.js';
import { collectButton, missionImage, missionPrizes } from './missions.js';
import { send } from './orders.js';
import { objectiveImage } from './objectives.js';
import { isBasePage, page, store, t, urls } from './store.js';
import { say } from './talk.js';
import { $, $$, button, icon, link, picture, toast } from './ui.js';

const OPEN_KEY = 'stratcom.quests';
const WIDE = matchMedia('(min-width: 1200px) and (min-height: 620px)');

const story = () => store.state.story;
const log = () => story()?.log ?? null;
/** Missions of the day and of the week with a reward to collect. */
const missions = () => store.state.missionsReady;
/** Rewards of the season pass, which are collected on its own screen. */
const levels = () => store.state.season.waiting;
const hasList = () => Boolean(log()) || missions().length > 0 || levels() > 0;

/** Where the player left the list. On wide screens it starts open over the base, for those who want a guide. */
let isOpen = null;
const opens = () => isOpen ?? (isBasePage() && WIDE.matches && (localStorage.getItem(OPEN_KEY) ?? (story()?.guide ? '1' : '')) === '1');

export function toggleQuests(open = !opens()) {
    isOpen = open;
    if (isBasePage() && WIDE.matches) localStorage.setItem(OPEN_KEY, open ? '1' : '');
    drawQuests();
}

/* ---------- the button ---------- */

/** The face of Varga in the top bar, with the rewards that are waiting. */
export function questButton() {
    if (!hasList()) return '';

    const waiting = (log()?.waiting ?? 0) + missions().length + levels();

    return button('quests', `<img src="${picture('staff/varga')}" alt="">${waiting ? `<em>${waiting}</em>` : ''}`, {
        style: `quests ${waiting ? 'ready' : ''}`, 'aria-expanded': opens() ? 'true' : 'false', 'aria-label': waiting ? t('story.log_waiting', { count: waiting }) : t('story.log'), title: t('story.log'),
    });
}

/* ---------- the list ---------- */

export const prizes = (reward) => reward.map(({ image, name, amount }) => `<em data-prize="${image}"><img src="${picture(image)}" alt="${name}" title="${name}">${number(amount)}</em>`).join('');

export const claimButton = (step) => button('claim', t('story.claim'), { value: step, style: 'go claim' });

const ready = (step, image, name, reward) => `<li class="ready" data-reward data-key="q-${step}"><img src="${image}" alt=""><span><b>${name}</b><span class="prizes-of">${prizes(reward)}</span></span>${claimButton(step)}</li>`;

const mission = (one) => `<li class="ready" data-reward data-key="q-mission-${one.id}"><img src="${missionImage(one.kind)}" alt=""><span><b>${one.name}</b><span class="prizes-of">${missionPrizes(one)}</span></span>${collectButton(one.id)}</li>`;

const quest = ({ key, name, done, waiting, reward, url }, isNext) => {
    if (waiting) return ready(key, objectiveImage(key), name, reward);
    if (done) return `<li class="done" data-key="q-${key}">${icon('check')}<span>${name}</span></li>`;

    return `<li class="${isNext ? 'next' : ''}" data-key="q-${key}">${link(url ?? `${urls.campaign}?objective=${key}`, `${isNext ? `<img src="${objectiveImage(key)}" alt="">` : '<i></i>'}<span><b>${name}</b>${isNext ? `<span class="prizes-of">${prizes(reward)}</span>` : ''}</span>${icon('chevron-right')}`)}</li>`;
};

function chapterOf({ number: count, name, objectives, reward, waiting }) {
    const done = objectives.filter((one) => one.done).length;
    const next = objectives.find((one) => !one.done);

    return `<header><img src="${picture('staff/varga')}" alt=""><span><small>${t('story.chapter', { number: count })}</small><b>${name}</b></span>${button('quests', icon('x'), { 'aria-label': t('story.log_close') })}</header>
        <div class="steps" role="img" aria-label="${t('story.progress', { done, total: objectives.length })}">${objectives.map((one) => `<i class="${one.done ? 'on' : ''}"></i>`).join('')}</div>
        <ul>${waiting ? ready(`chapter-${count}`, picture('headers/campaign'), t('story.chapter_reward'), reward) : ''}${objectives.map((one) => quest(one, one === next)).join('')}</ul>`;
}

const plainHeader = () => `<header><img src="${picture('staff/varga')}" alt=""><span><small>${t('story.guide')}</small><b>${t('story.others')}</b></span>${button('quests', icon('x'), { 'aria-label': t('story.log_close') })}</header>`;

const stepImage = (step) => (step === 'end' || step.startsWith('chapter-') ? picture('headers/campaign') : objectiveImage(step));

export function drawQuests() {
    const element = $('#sc-quests');
    const isShown = hasList() && opens();
    element.hidden = !isShown;
    $('#sc-top .quests')?.setAttribute('aria-expanded', isShown ? 'true' : 'false');
    if (!isShown) return;

    const { chapter, others } = log() ?? { chapter: null, others: [] };
    const toCollect = [...others.map(({ step, name, reward }) => ready(step, stepImage(step), name, reward)), ...missions().map(mission)];
    const scrolled = $('.room-of', element)?.scrollTop ?? 0;
    element.innerHTML = `<div class="room-of">${chapter ? chapterOf(chapter) : plainHeader()}
        ${toCollect.length ? `${chapter ? `<h3>${t('story.others')}</h3>` : ''}<ul>${toCollect.join('')}</ul>` : ''}
        ${levels() ? `<ul><li class="next" data-key="q-season">${link(`${urls.campaign}?part=pass`, `<img src="${picture('avatars/raider')}" alt=""><span><b>${t('season.title')}</b><span class="prizes-of">${t('season.waiting', { count: levels() })}</span></span>${icon('chevron-right')}`)}</li></ul>` : ''}</div>
        ${link(urls.campaign, t('story.log_open'), { style: 'plate' })}`;
    $('.room-of', element).scrollTop = scrolled;
}

/* ---------- collecting ---------- */

const TARGETS = { materials: '#sc-resource-0', components: '#sc-resource-1', fuel: '#sc-resource-2', influence: '#sc-top .inf', merits: '.season h1' };

/** The pictures of a reward fly to the place where it goes, and its figure stays for a moment. */
function fly(prizesOf) {
    if (matchMedia('(prefers-reduced-motion: reduce)').matches) return;

    prizesOf.forEach(({ image, look, text, from }, index) => {
        const target = $(TARGETS[image] ?? '#sc-top .av');
        if (!target) return;

        const to = (target.querySelector('img') ?? target).getBoundingClientRect();
        const left = to.left + to.width / 2 - from.left - from.width / 2;
        const top = to.top + to.height / 2 - from.top - from.height / 2;
        for (let copy = 0; copy < (image === 'look' ? 1 : 5); copy += 1) {
            const coin = look.cloneNode(true);
            coin.setAttribute('class', `loot ${image}`);
            Object.assign(coin.style, { left: `${from.left}px`, top: `${from.top}px`, width: `${from.width}px`, height: `${from.height}px` });
            document.body.append(coin);
            const spread = [(copy - 2) * 22, -26 - (copy % 2) * 22];
            coin.animate([
                { transform: 'scale(1)', opacity: 1 },
                { transform: `translate(${spread[0]}px, ${spread[1]}px) scale(1.5)`, opacity: 1, offset: .3, easing: 'cubic-bezier(.5, 0, .8, .4)' },
                { transform: `translate(${left}px, ${top}px) scale(.8)`, opacity: .9 },
            ], { duration: 760, delay: index * 130 + copy * 45, easing: 'ease-out', fill: 'both' }).finished.then(() => coin.remove());
        }

        if (!text) return;

        const figure = document.createElement('b');
        figure.className = 'loot-figure';
        figure.textContent = `+${text}`;
        Object.assign(figure.style, { left: `${to.left + to.width / 2}px`, top: `${to.bottom}px` });
        document.body.append(figure);
        figure.animate([
            { transform: 'translate(-50%, 0) scale(.6)', opacity: 0 },
            { transform: 'translate(-50%, 10px) scale(1.15)', opacity: 1, offset: .2 },
            { transform: 'translate(-50%, 12px) scale(1)', opacity: 1, offset: .75 },
            { transform: 'translate(-50%, 26px)', opacity: 0 },
        ], { duration: 1500, delay: 620 + index * 130, fill: 'both' }).finished.then(() => figure.remove());
    });
}

/** Collects one reward. Where the player taps is where it flies from. */
export function collect(action, value, url, body, then = () => {}) {
    const buttons = $$(`[data-action="${action}"][data-value="${value}"]`);
    const place = (buttons.find((one) => one === document.activeElement) ?? buttons[0])?.closest('[data-reward]') ?? buttons.map((one) => one.closest('[data-reward]')).find(Boolean);
    const from = $$('[data-prize]', place ?? undefined).slice(0, 6).map((prize) => {
        const look = $('img, .ic', prize) ?? prize.firstElementChild;

        return { image: prize.dataset.prize, look, text: prize.dataset.figure ?? prize.textContent, from: look.getBoundingClientRect() };
    });

    return send(url, body, (answer) => {
        if (place) fly(from);
        else toast(t('story.collected'));
        then(answer);
    });
}

export const claim = (step) => collect('claim', step, urls.claimReward, { step }, ({ words }) => {
    // She waits until the reward has landed.
    if (words.length) setTimeout(() => say(words), 1300);
});

export const collectMission = (id) => collect('collect', id, urls.collectMission, { mission: Number(id) });

/* ---------- the welcome ---------- */

export async function setGuide(wanted) {
    await ask(urls.storyGuide, { guide: wanted ? 1 : 0 });
    await refresh();
}

/** Varga greets each player once, over their base or their campaign. Her missions are the same whatever they answer. */
export function greet() {
    const welcome = story()?.welcome;
    if (!welcome || !(isBasePage() || (page === 'staff' && $('#sc-base').dataset.screen === 'campaign'))) return;

    const { lines, beginner, veteran, opening } = welcome;
    const choose = (wanted, words, text) => async () => {
        try {
            await setGuide(wanted);
        } catch (error) {
            // She will ask again on the next page.
            toast(error.message);
            return null;
        }

        return { lines: words, answers: [{ text, then: () => { if (wanted) toggleQuests(true); } }] };
    };

    say(lines, [
        { text: t('story.answer_beginner'), use: t('story.answer_beginner_use'), then: choose(true, [beginner, opening].filter(Boolean), t('story.first_mission')) },
        { text: t('story.answer_veteran'), use: t('story.answer_veteran_use'), style: 'plate', then: choose(false, [veteran], t('story.to_base')) },
    ], { welcome: true });
}

WIDE.addEventListener('change', drawQuests);
