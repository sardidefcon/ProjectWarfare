/** The log of the campaign of Captain Varga: her route, the missions of each chapter, the drill and the reward at the end. */

import { clock, number } from './format.js';
import { closeDossier, register } from './dossiers.js';
import { objectiveImage } from './objectives.js';
import { send } from './orders.js';
import { claimButton, prizes, setGuide } from './quests.js';
import { now, store, t, urls } from './store.js';
import { button, heading, icon, line, link, picture, timeLeft, toast } from './ui.js';

/** Place of the end among the chapters. */
const END = 9;

/** What each chapter looks like. */
const SCENES = [
    '/img/bases/temperate/1/resources/background.webp', picture('headers/research'), picture('headers/shipyard'), picture('headers/overview-normal'), picture('headers/platform'),
    picture('headers/movement'), '/img/bases/arid/1/facilities/background.webp', picture('headers/alliance'), picture('headers/campaign'),
];

/** Height of each stop of the route, in hundredths, as on a chart. */
const COURSE = [64, 36, 58, 28, 52, 30, 60, 34, 48];

const story = () => store.state.staff.story;
const summary = () => store.state.story;

/** What the player has chosen, if anything. Links can ask for a mission or for a part of the screen. */
const asked = new URLSearchParams(location.search);
const view = { part: asked.get('part'), chapter: null, objective: asked.get('objective') };

const isOver = () => story().finished && !story().officerWaiting && !summary().log;

/** Which part is open: the campaign, the missions or the season pass. Missions go first once there is nothing left to learn or to collect. */
export function part() {
    if (view.part === 'missions' || view.part === 'pass') return view.part;

    return story() && (view.part === 'story' || !isOver()) ? 'story' : 'missions';
}

const isLeft = ({ done, waiting, objectives }) => !done || waiting || objectives.some((one) => one.waiting);

const chapterNumber = () => view.chapter
    ?? (view.objective && story().chapters.find(({ objectives }) => objectives.some(({ key }) => key === view.objective))?.number)
    ?? story().chapters.find(isLeft)?.number ?? END;
const chapter = () => story().chapters.find(({ number: count }) => count === chapterNumber());

const objective = () => {
    const { objectives } = chapter();

    return objectives.find(({ key }) => key === view.objective) ?? objectives.find(({ waiting }) => waiting) ?? objectives.find(({ done }) => !done) ?? objectives[0];
};

/* ---------- at the top ---------- */

/** Campaign, missions and season pass share the screen. */
export function parts(missionsDone) {
    const { level, levels, waiting } = store.state.season;
    const waits = { story: summary()?.log?.waiting, missions: store.state.missionsReady.length, pass: waiting };
    const tab = (name, extra) => button('story-part', `${t(`story.tab_${name}`)} <small>${extra}</small>${waits[name] ? `<em>${waits[name]}</em>` : ''}`, { value: name, style: 'plate', 'aria-pressed': name === part() ? 'true' : 'false' });

    return `<div class="parts">${story() ? tab('story', `${summary().done}/${summary().total}`) : ''}${tab('missions', missionsDone)}${tab('pass', `${level}/${levels}`)}</div>`;
}

/** The course of the campaign on a chart. What is behind the player is drawn, the rest is only planned. */
function route() {
    const stops = [
        ...story().chapters.map((one) => ({
            value: one.number, name: one.name, label: `${t('story.chapter', { number: one.number })}: ${one.name}`, done: one.done, waiting: one.waiting || one.objectives.some(({ waiting }) => waiting), mark: one.number,
        })),
        { value: END, name: t('story.final_reward'), label: t('story.final_reward'), done: story().finished, waiting: story().waiting || story().officerWaiting, mark: icon('trophy') },
    ];
    const place = (index) => `${(index + 0.5) * (900 / stops.length)} ${COURSE[index]}`;
    const course = (list) => `M${list.map((_, index) => place(index)).join(' L')}`;
    const behind = stops.findIndex(({ done }) => !done);
    const sailed = stops.slice(0, (behind === -1 ? stops.length : behind) + 1);

    return `<nav class="route" aria-label="${t('story.route')}"><svg viewBox="0 0 900 100" preserveAspectRatio="none" aria-hidden="true"><path d="${course(stops)}"/><path class="sailed" d="${course(sailed)}"/></svg>
        ${stops.map(({ value, name, label, done, waiting, mark }, index) => button('story-chapter', `<b>${done && value !== END ? icon('check') : mark}</b>${waiting ? '<i></i>' : ''}<span>${name}</span>`, {
            value, css: `--y:${COURSE[index]}`, style: `${done ? 'done' : ''} ${waiting ? 'ready' : ''}`, 'aria-pressed': value === chapterNumber() ? 'true' : 'false', 'aria-label': label, title: label,
        })).join('')}</nav>`;
}

/** The chapter as a scene, with what Varga says about it. */
export function hero(tabs) {
    const count = chapterNumber();
    const one = chapter();
    const words = !summary().guide ? [] : count === END ? (story().finished && !story().waiting ? story().farewell : []) : [one.done && one.closing ? one.closing : one.opening];
    const title = count === END ? t(story().finished ? 'story.finished' : 'story.final_reward') : one.name;
    const small = count === END ? t('story.progress', summary()) : `${t('story.chapter', { number: count })} · ${t('story.progress', { done: one.objectives.filter(({ done }) => done).length, total: one.objectives.length })}`;

    return `<header class="saga" data-key="saga">${tabs}
        <div class="episode ${words.length ? '' : 'mute'}" data-key="episode-${count}" style="--im:url(${SCENES[count - 1]})"><img class="varga" src="${picture('varga')}" alt="">
            <div><small>${small}</small><h1>${title}</h1>${words.length ? `<blockquote>${words.map((text) => `<p>${text}</p>`).join('')}<cite>${t('story.guide')}</cite></blockquote>` : ''}</div></div>
        ${route()}</header>`;
}

/* ---------- on the left ---------- */

const row = ({ key, name, done, waiting, reward }, open) => `<div class="mission ${waiting ? 'ready' : done ? 'done' : ''} ${key === open ? 'on' : ''}" data-reward data-key="mission-${key}">
        ${button('objective', `<img src="${objectiveImage(key)}" alt=""><span><b>${name}</b><span class="prizes-of">${prizes(reward)}</span></span>`, { value: key, style: 'brief', 'aria-pressed': key === open ? 'true' : 'false' })}
        ${waiting ? claimButton(key) : done ? `<span class="got">${icon('check')}<small>${t('story.claimed')}</small></span>` : `<span class="ahead">${icon('chevron-right')}</span>`}</div>`;

/** The big reward of a chapter or of the campaign. */
const chest = (step, name, content, { done, waiting }, progress) => `<div class="chest ${waiting ? 'ready' : done ? 'done' : ''}" data-reward data-key="chest-${step}"><span><b>${name}</b><span class="prizes-of">${content}</span></span>
        ${waiting ? claimButton(step) : done ? `<span class="got">${icon('check')}<small>${t('story.claimed')}</small></span>` : `<span class="ahead">${progress}</span>`}</div>`;

const finalPrize = () => `${prizes(story().reward)}<em><img src="${picture('staff/commander')}" alt="">${t('story.officer_week')}</em>`;

const ending = () => chest('end', t('story.final_reward'), finalPrize(), { done: story().finished, waiting: story().waiting }, icon('lock'));

function lesson() {
    const { number: count, objectives, reward, done, waiting } = chapter();
    const progress = `${objectives.filter((one) => one.done).length}/${objectives.length}`;

    return `<section class="missions-of">${objectives.map((one) => row(one, objective().key)).join('')}
        ${chest(`chapter-${count}`, t('story.chapter_reward'), prizes(reward), { done, waiting }, progress)}</section>`;
}

const guideToggle = () => `<p class="tuned"><img src="${picture('staff/varga')}" alt=""><span>${t(summary().guide ? 'story.guide_on' : 'story.guide_off')}</span>${button('story-guide', t(summary().guide ? 'story.guide_ask_off' : 'story.guide_ask_on'), { value: summary().guide ? 0 : 1, style: 'plate' })}</p>`;

export const list = () => `${story().paused ? `<p class="locked">${icon('lock')}<span>${t('story.paused')}</span></p>` : ''}
    ${chapterNumber() === END ? ending() : lesson()}${guideToggle()}`;

/* ---------- on paper ---------- */

const rewardLines = (reward) => reward.map(({ image, name, amount, use }) => line(`${name}${use ? `<br><small>${use}</small>` : ''}`, number(amount), { image: picture(image) })).join('');

/** How the drill is going, or how the last one went. */
function drillReport() {
    const { drill } = summary();
    if (!drill) return '';
    if (drill.saved === null) return `<h2>${t('story.drill')}</h2>${line(t('story.drill_running'), timeLeft(drill.end), { image: picture('time') })}`;

    return `<h2>${t(drill.saved ? 'story.drill_saved' : 'story.drill_caught')}</h2>
        ${line(t('story.drill_ships'), number(drill.ships), { style: drill.ships ? 'no' : 'up' })}${line(t('story.drill_exposed'), number(drill.exposed), { style: drill.saved ? '' : 'no' })}
        <p class="t">${t(drill.saved ? 'story.drill_recall' : 'story.drill_no_loss')}</p>`;
}

export function paper() {
    if (chapterNumber() === END) {
        const week = `<div class="ln"><img src="${picture('staff/commander')}" alt=""><span>${t('story.officer_week')}</span></div>`;

        return `<div class="snapshot"><img src="${picture('headers/campaign')}" alt=""></div>
            <div><p class="stencil">${t('story.guide')}</p><h2>${t(story().finished ? 'story.finished' : 'story.final_reward')}</h2>${rewardLines(story().reward)}${week}${story().finished ? '' : `<p class="t">${t('story.officer_note')}</p>`}</div>`;
    }

    const { key, name, text, steps = [], after, reward, done } = objective();

    return `<div class="snapshot"><img src="${objectiveImage(key)}" alt="">${done ? `<span class="stamped">${t('story.fulfilled')}</span>` : ''}</div>
        <div><p class="stencil">${t('story.order')} ${chapterNumber()}.${chapter().objectives.findIndex((one) => one.key === key) + 1}</p><h2>${name}</h2>${key === 'drill' ? drillReport() : ''}<p class="t">${text}</p>
            ${steps.length ? `<ol>${steps.map((step) => `<li>${step}</li>`).join('')}</ol>` : ''}${after ? `<p class="t">${after}</p>` : ''}
            ${reward.length ? `<h2>${t('story.objective_reward')}</h2><div class="${done ? 'paid' : ''}">${rewardLines(reward)}</div>` : ''}</div>`;
}

function drillSignature(done) {
    const { drill } = summary();
    const running = store.state.fleets.find((fleet) => fleet.drill);
    if (running) return `<p>${t('story.drill_fake')}</p>${link(running.drill, `${icon('anchor')}${t('story.drill_send')}`, { style: 'go' })}`;

    return `<p class="ok">${t(done ? 'story.done' : 'story.any_order')}</p>${button('drill', t(drill ? 'story.drill_again' : 'story.drill_start'), { style: done ? 'plate' : 'go', disabled: story().paused })}`;
}

export function signature() {
    if (chapterNumber() === END) {
        const { finished, officerWaiting, paused } = story();
        if (story().waiting) return `<p class="ok">${t('story.claim_note')}</p>${claimButton('end')}`;
        if (!finished) return `<p class="ok">${t('story.progress', summary())}</p>`;

        return officerWaiting ? `<p class="ok">${t('story.officer_note')}</p>${button('dossier', t('story.officer_start'), { value: 'start-officer', style: 'go', disabled: paused })}`
            : `<p class="ok">${t('story.officer_used')}</p>`;
    }

    const { key, done, waiting, url } = objective();
    if (waiting) return `<p class="ok">${t('story.claim_note')}</p>${claimButton(key)}`;
    if (key === 'drill') return drillSignature(done);

    return `<p class="ok">${t(done ? 'story.done' : 'story.any_order')}</p>${link(url, t('story.go'), { style: done ? 'plate' : 'go' })}`;
}

/* ---------- actions ---------- */

/**
 * @param {() => void} draw
 * @param {() => void} showPaper Brings the paper into view on narrow screens.
 */
export const actions = (draw, showPaper) => ({
    'story-part'(name) {
        view.part = name;
        history.replaceState(null, '', `${urls.campaign}?part=${name}`);
        draw();
    },

    'story-chapter'(count) {
        Object.assign(view, { chapter: Number(count), objective: null });
        draw();
    },

    objective(key) {
        // The chapter stays open even once it is done.
        Object.assign(view, { chapter: chapterNumber(), objective: key });
        draw();
        showPaper();
    },

    'story-guide'(value) {
        setGuide(value === '1').catch((error) => toast(error.message));
    },

    drill() {
        view.objective = 'drill';
        view.chapter = chapterNumber();
        send(urls.startDrill, {}, () => toast(t('story.drill_started', { minutes: Math.ceil((summary().drill.end - now()) / 60) })));
    },

    'start-officer': () => send(urls.startOfficer, {}, () => {
        // Without the prize waiting, the missions would open instead.
        Object.assign(view, { part: 'story', chapter: END });
        closeDossier();
        draw();
        toast(t('story.officer_started'));
    }),
});

register({
    'start-officer': () => ({
        body: `${heading(t('story.officer_question'), t('story.officer_week'))}
            ${line(t('story.officer_until'), clock(now() + story().officerDays * 86400), { image: picture('time') })}<p class="t">${t('story.officer_note')}</p>`,
        foot: `${button('start-officer', t('story.officer_start'), { style: 'go' })}${button('close', t('story.officer_wait'), { style: 'plate' })}`,
    }),
});
