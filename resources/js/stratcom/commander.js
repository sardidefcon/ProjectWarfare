/** Creation of the commander, the first page of a new player: name and portrait, and then the class. */

import { escape, number } from './format.js';
import { send } from './orders.js';
import { drawScreen, patch } from './scene.js';
import { store, t, urls } from './store.js';
import { $, button, icon, picture } from './ui.js';

const creation = () => store.state.creation;
const player = () => store.state.player;

/** What the player has chosen so far. Only the class can be missing. */
const view = { step: 1, name: null, avatar: null, class: null };

const chosenName = () => view.name ?? player().name;
const chosenAvatar = () => view.avatar ?? player().avatar;
const chosenClass = () => creation().classes.find(({ id }) => id === view.class);

/** All portraits, to choose one of them. The account of the player shows them as well. */
export const portraits = (avatars, chosen) => `<div class="portraits">${avatars.map((name) => button('portrait', `<img src="${picture(`avatars/${name}`)}" alt="">`, {
    value: name, 'aria-pressed': name === chosen ? 'true' : 'false', 'aria-label': t(`commander.avatars.${name}`), 'data-key': `portrait-${name}`,
})).join('')}</div>`;

/** The papers of the commander, which fill in as the player chooses. */
function papers() {
    const option = chosenClass();
    const name = view.step === 1
        ? `<label class="field"><span>${t('commander_name')}</span><input type="text" name="name" value="${escape(player().name)}" data-plan="name" minlength="3" maxlength="20" required autocomplete="off" spellcheck="false" enterkeyhint="next">
            <small>${t('name_hint')}</small></label>`
        : `<small class="rank">${t('commander.rank')}</small><h2>${escape(chosenName())}</h2>`;

    return `<form class="papers" data-form="introduce" id="sc-commander"><img src="${picture(`avatars/${chosenAvatar()}`)}" alt="">
        <div>${name}
        ${view.step === 2 ? `<p class="class">${option ? `<img src="${picture(`classes/${option.key}`)}" alt=""><b>${option.name}</b>` : t('commander.no_class')}</p>` : ''}</div></form>`;
}

const introduction = () => `<h1>${t('commander.who')}</h1><p>${t('commander.who_use')}</p>
    <h2>${t('commander.portrait')}</h2>${portraits(creation().avatars, chosenAvatar())}<p>${t('commander.portrait_use')}</p>`;

function classCard({ id, key, name, use, strengths }) {
    const isChosen = id === view.class;
    const shown = isChosen ? strengths : strengths.filter(([figure]) => figure).slice(0, 3);

    return button('class', `<img src="${picture(`classes/${key}`)}" alt=""><span class="tx"><b>${name}</b><small>${use}</small></span>
        <span class="gains">${shown.map(([figure, what]) => `<span><b>${figure || icon('check')}</b><small>${what}</small></span>`).join('')}</span>`, {
        value: id, style: 'class-card', 'aria-pressed': isChosen ? 'true' : 'false', 'data-key': `class-${id}`,
    });
}

function classes() {
    const { nextCost, gift } = creation();

    return `<h1>${t('commander.class_title')}</h1><p class="later">${icon('arrow-back-up')}<span>${t(gift ? 'commander.can_change_gift' : 'commander.can_change', { amount: number(nextCost), days: gift })}</span></p>
        <div class="class-cards">${creation().classes.map(classCard).join('')}</div>`;
}

function orders() {
    if (view.step === 1) return `<button type="submit" form="sc-commander" class="go">${t('commander.next')}${icon('chevron-right')}</button>`;
    const option = chosenClass();

    return `${button('step', `${icon('chevron-left')}<span>${t('commander.back')}</span>`, { value: 1, style: 'plate back', 'aria-label': t('commander.back') })}
        ${button('finish', t('commander.later'), { style: 'plate' })}
        ${button('finish', t(option ? 'commander.start' : 'commander.start_none'), { value: option?.id ?? '', style: 'go', disabled: !option })}`;
}

const markup = () => `<div class="creation step-${view.step}">
    <header><span class="brand"><img src="/img/interface/emblem.png" alt=""><span>STRATCOM</span></span><b>${t('commander.title')}</b><small>${t('commander.step', { step: view.step })}</small></header>
    <div class="desk-top">${papers()}<section class="picks">${view.step === 1 ? introduction() : classes()}</section></div>
    <footer>${orders()}</footer></div>`;

let drawn = null;

export function draw() {
    const root = $('#sc-base');

    if (drawn === view.step) patch(root, markup());
    else {
        drawScreen(root, view.step, markup());
        // What the player had written before going on to the class.
        if (view.step === 1 && view.name !== null) $('[name=name]', root).value = view.name;
    }
    drawn = view.step;
}

export function onInput({ value }) {
    view.name = value;
}

export const forms = {
    introduce() {
        const name = chosenName().trim();
        send(urls.introduce, { name, avatar: chosenAvatar() }, () => {
            Object.assign(view, { step: 2, name });
            draw();
        });
    },
};

export const actions = {
    portrait(name) {
        view.avatar = name;
        draw();
    },

    class(id) {
        view.class = Number(id);
        draw();
    },

    step(step) {
        view.step = Number(step);
        draw();
    },

    finish: (id) => send(urls.startGame, { class: id }, () => { location.href = urls.home; }),
};
