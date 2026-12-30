/** The campaign of Captain Varga: what she says, her objectives, the drill and the reward at the end. */

import { refresh } from './api.js';
import { clock, number } from './format.js';
import { closeDossier, register } from './dossiers.js';
import { isReminderHidden, toggleReminder } from './news.js';
import { send } from './orders.js';
import { now, store, t, urls } from './store.js';
import { button, heading, icon, line, link, objectImage, picture, timeLeft, toast } from './ui.js';

const VARGA = picture('staff/varga');

const IMAGES = {
    solar: objectImage('solar_plant'),
    mine: objectImage('metal_mine'),
    electronics: objectImage('crystal_mine'),
    refinery: objectImage('deuterium_synthesizer'),
    production: picture('electricity'),
    factory: objectImage('robot_factory'),
    laboratory: objectImage('research_lab'),
    research: objectImage('energy_technology'),
    storage: objectImage('metal_store'),
    arsenal: objectImage('shipyard'),
    defense: objectImage('rocket_launcher'),
    patrol: objectImage('light_fighter'),
    supply: objectImage('small_cargo'),
    drone: objectImage('espionage_probe'),
    map: picture('map'),
    scout: objectImage('espionage_technology'),
    report: picture('reports'),
    platform: picture('headers/platform'),
    battle: objectImage('weapon_technology'),
    salvage: objectImage('recycler'),
    recall: picture('headers/movement'),
    drill: picture('fleet'),
    expeditions: objectImage('astrophysics'),
    expedition: objectImage('pathfinder'),
    market: picture('market'),
    item: picture('items/kraken-bronze'),
    assault: objectImage('colony_ship'),
    climates: picture('headers/overview-normal'),
    base: picture('base'),
    resources: objectImage('large_cargo'),
    class: picture('classes/warrior'),
    alliance: picture('alliance'),
    comrade: picture('avatars/commander'),
    officers: picture('staff/everyone'),
};

/** Place of the farewell among the chapters. */
const END = 9;

const story = () => store.state.staff.story;
const summary = () => store.state.story;

/** What the player has chosen, if anything. */
const view = { part: null, chapter: null, objective: null };

/** Missions go first once there is nothing left to learn. */
export const isShown = () => Boolean(story()) && (view.part ?? (story().finished && !story().officerWaiting ? 'missions' : 'story')) === 'story';

const chapterNumber = () => view.chapter ?? (story().finished ? END : (story().chapters.find(({ done }) => !done) ?? story().chapters.at(-1)).number);
const chapter = () => story().chapters.find(({ number: count }) => count === chapterNumber());

const objective = () => {
    const { objectives } = chapter();

    return objectives.find(({ key }) => key === view.objective) ?? objectives.find(({ done }) => !done) ?? objectives[0];
};

/* ---------- on the left ---------- */

const prizes = (reward) => reward.map(({ image, name, amount }) => `<em><img src="${picture(image)}" alt="${name}" title="${name}">${number(amount)}</em>`).join('');

const said = (text) => `<div class="guide"><img src="${VARGA}" alt=""><div><b>${t('story.guide')}</b>${[text].flat().map((words) => `<p>${words}</p>`).join('')}</div></div>`;

/** Campaign and missions share the screen. */
export function parts(missionsDone) {
    if (!story()) return '';

    const { done, total } = summary();
    const tab = (name, extra) => button('story-part', `${t(`story.tab_${name}`)} <small>${extra}</small>`, { value: name, style: 'plate', 'aria-pressed': (name === 'story') === isShown() ? 'true' : 'false' });

    return `<div class="parts">${tab('story', `${done}/${total}`)}${tab('missions', missionsDone)}</div>`;
}

function chapters() {
    const step = (value, label, content, style) => button('story-chapter', content, {
        value, style, 'aria-pressed': value === chapterNumber() ? 'true' : 'false', 'aria-label': label, title: label,
    });

    return `<div class="chapters">${story().chapters.map(({ number: count, name, done, objectives }) => step(count, `${t('story.chapter', { number: count })}: ${name}`,
        `<b>${count}</b><small>${done ? icon('check') : `${objectives.filter((one) => one.done).length}/${objectives.length}`}</small>`, done ? 'done' : '')).join('')}
        ${step(END, t('story.final_reward'), `<b>${icon('trophy')}</b><small>${story().finished ? icon('check') : icon('lock')}</small>`, story().finished ? 'done' : '')}</div>`;
}

const row = ({ key, name, done, reward }, open) => button('objective', `<img src="${IMAGES[key]}" alt="">
        <span class="tx"><b>${name}</b></span>
        <span class="count">${done ? `${icon('check')} ${t('story.done')}` : ''}</span>
        <span class="prize">${prizes(reward)}</span>`, {
    value: key, style: `task objective ${done ? 'done' : ''}`, 'aria-pressed': key === open ? 'true' : 'false', 'data-key': `objective-${key}`,
});

const finalPrize = () => `${prizes(story().reward)}<em><img src="${picture('staff/commander')}" alt="">${t('story.officer_week')}</em>`;

function ending() {
    const { finished, farewell } = story();

    return `${finished ? said(farewell) : ''}<p class="prizes"><span>${t('story.final_reward')}</span>${finalPrize()}</p>`;
}

function lesson() {
    const { number: count, name, opening, closing, objectives, reward, done } = chapter();
    const isStart = summary().done === 0 && count === 1;

    return `${said(isStart ? [story().greeting, opening] : done && closing ? closing : opening)}
        <section class="tasklist"><h2>${count}. ${name} <small>${t('story.progress', { done: objectives.filter((one) => one.done).length, total: objectives.length })}</small></h2>
        ${objectives.map((one) => row(one, objective().key)).join('')}</section>
        <p class="prizes ${done ? 'done' : ''}"><span>${t('story.chapter_reward')}</span>${prizes(reward)}</p>`;
}

const reminderToggle = () => (story().finished ? '' : button('story-reminder', t(isReminderHidden() ? 'story.reminder_show' : 'story.reminder_hide'), { style: 'plate' }));

export const list = () => `${chapters()}${story().paused ? `<p class="locked">${icon('lock')}<span>${t('story.paused')}</span></p>` : ''}
    ${chapterNumber() === END ? ending() : lesson()}${reminderToggle()}`;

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

        return `<div class="portrait"><img src="${VARGA}" alt=""></div>
            <div><h2>${t(story().finished ? 'story.finished' : 'story.final_reward')}</h2>${rewardLines(story().reward)}${week}${story().finished ? '' : `<p class="t">${t('story.officer_note')}</p>`}</div>`;
    }

    const { key, name, text, steps = [], after, reward } = objective();

    return `<div class="portrait"><img src="${IMAGES[key]}" alt=""></div>
        <div><h2>${name}</h2>${key === 'drill' ? drillReport() : ''}<p class="t">${text}</p>
            ${steps.length ? `<ol>${steps.map((step) => `<li>${step}</li>`).join('')}</ol>` : ''}${after ? `<p class="t">${after}</p>` : ''}
            ${reward.length ? `<h2>${t('story.objective_reward')}</h2>${rewardLines(reward)}` : ''}</div>`;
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
        if (!finished) return `<p class="ok">${t('story.progress', summary())}</p>`;

        return officerWaiting ? `<p class="ok">${t('story.officer_note')}</p>${button('dossier', t('story.officer_start'), { value: 'start-officer', style: 'go', disabled: paused })}`
            : `<p class="ok">${t('story.officer_used')}</p>`;
    }

    const { key, done, url } = objective();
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

    'story-reminder'() {
        toggleReminder();
        // The operations are part of the frame.
        refresh().catch(() => {});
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
