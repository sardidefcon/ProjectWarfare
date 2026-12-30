/** Entry point of the interface: draws it, reacts to the player and keeps it up to date. */

import * as account from './account.js';
import * as alliance from './alliance.js';
import { onChange, refresh } from './api.js';
import { drawBase, highlight, view, WIDE, ZONES } from './base.js';
import * as bases from './bases.js';
import * as chat from './chat.js';
import * as comrades from './comrades.js';
import { closeDossier, dossier, drawDossier, openDossier, stamp } from './dossiers.js';
import * as depot from './depot.js';
import { countdown, number } from './format.js';
import { drawBases, drawDock, drawOperations, drawStock, drawTop } from './frame.js';
import * as fleet from './fleet.js';
import * as hub from './hub.js';
import * as map from './map.js';
import * as merchant from './merchant.js';
import * as notes from './notes.js';
import { isSending, send } from './orders.js';
import * as production from './production.js';
import * as ranking from './ranking.js';
import * as reports from './reports.js';
import { fitScenes } from './scene.js';
import * as search from './search.js';
import * as server from './server.js';
import * as staff from './staff.js';
import { flash, isBasePage, now, operations, page, store, t, urls } from './store.js';
import { $, $$, button, icon, progress, toast } from './ui.js';

/** The module of the screen, if it is not the base. */
const screens = {
    fleet, map, reports, chat, comrades, alliance, merchant, ranking, staff, production, account, search, notes, server, hub, depot, bases,
}[page] ?? null;

const LIST_KEY = 'stratcom.list';
const PANEL_KEY = 'stratcom.panel-hidden';

function draw() {
    drawTop();
    drawBases();
    drawDock(view.screen);
    drawOperations();
    if (isBasePage()) drawBase();
    else screens?.draw();
    if (dossier.name) drawDossier();
}

/* ---------- screens of the base ---------- */

function showScreen(screen) {
    view.screen = screen;
    closeDossier();
    draw();
}

/** Moves between screens of the base without loading a page. */
function goToScreen(screen) {
    if (screen !== view.screen) {
        history.pushState({ screen }, '', urls[screen]);
    }
    showScreen(screen);
}

/* ---------- orders ---------- */

const approve = (name) => () => (dossier.name ? stamp(t('approved')) : toast(`${name}: ${t('approved')}`));

const objectId = (machineName) => store.state.objects[machineName].id;

/** Endpoints for each kind of queue. */
const QUEUES = {
    build: { cancel: 'cancelBuilding', halve: 'halveBuilding', complete: 'completeBuilding' },
    research: { cancel: 'cancelResearch', halve: 'halveResearch', complete: 'halveResearch' },
    units: { halve: 'halveUnit', complete: 'completeUnit' },
};

const findOperation = (key) => operations().find((operation) => operation.key === key);

async function switchBase(id) {
    if (!page) {
        // Other screens belong to a base as well, so they have to load again.
        const url = new URL(location.href);
        url.searchParams.set('cp', id);
        location.href = url;
        return;
    }

    try {
        await refresh(id);
    } catch {
        toast(t('offline'));
    }
}

/** Puts the dossier away. A list may have marked what it was about. */
function putAway() {
    closeDossier();
    screens?.draw();
}

const actions = {
    close: putAway,
    menu: () => openDossier('menu'),
    bases: () => openDossier('bases'),
    resource: (index) => openDossier('resource', index),
    operations: () => openDossier('operations'),
    operation: (key) => openDossier('operation', key),

    dossier(value) {
        const [name, argument] = value.split(':');
        openDossier(name, argument);
    },

    object(machineName) {
        // Requirements can be shown on any page, but only the base knows its objects.
        if (isBasePage()) openDossier('object', machineName);
        else location.href = `${urls.industry}?open=${machineName}`;
    },

    'go-base'(id) {
        closeDossier();
        switchBase(id);
    },

    'step-base'(step) {
        const { bases } = store.state;
        const current = bases.findIndex((base) => base.current);
        closeDossier();
        switchBase(bases[(current + Number(step) + bases.length) % bases.length].id);
    },

    'toggle-list'() {
        if (WIDE.matches) {
            view.panel = !view.panel;
            localStorage.setItem(PANEL_KEY, view.panel ? '' : '1');
        } else {
            view.list = !view.list;
            localStorage.setItem(LIST_KEY, view.list ? '1' : '');
        }
        drawBase();
    },

    zoom() {
        enlarged = !enlarged;
        fitOldPage();
    },

    build: (machineName) => send(urls.build, { technologyId: objectId(machineName), mode: 1 }, approve(store.state.objects[machineName].name)),

    demolish: (machineName) => send(urls.demolish, { technologyId: objectId(machineName), mode: 3 }, () => {
        openDossier('object', machineName);
        stamp(t('approved'));
    }),

    study: (machineName) => send(urls.study, { technologyId: objectId(machineName) }, approve(store.state.objects[machineName].name)),

    make(machineName) {
        const { group, id, name } = store.state.objects[machineName];
        const url = group === 'defenses' ? urls.buildDefenses : urls.buildShips;
        const amount = dossier.input.count ?? 1;
        dossier.input = {};

        send(url, { technologyId: id, amount }, approve(name));
    },

    all(amount) {
        dossier.input.count = Number(amount);
        drawDossier();
    },

    less: (name) => changeInput(name, -1),
    more: (name) => changeInput(name, 1),

    'cancel-order'(key) {
        const { kind, id, objectId: technologyId } = findOperation(key);
        closeDossier();
        send(urls[QUEUES[kind].cancel], { technologyId, listId: id }, () => toast(t('cancelled')));
    },

    'speed-up'(key) {
        const { kind, id, halved, name } = findOperation(key);
        send(urls[QUEUES[kind][halved ? 'complete' : 'halve']], { queue_item_id: id }, approve(name));
    },

    'use-item'(value) {
        const [item, quality] = value.split('/');
        const { name } = store.state.player.items.find((one) => one.item === item && one.quality === quality);
        send(urls.useItem, { item, quality }, () => (dossier.name ? stamp(t('approved')) : toast(t('item_used', { name }))));
    },

    recall(id) {
        closeDossier();
        send(urls.recall, { fleet_mission_id: id }, () => toast(t('recalled')));
    },

    repairs(name) {
        const messages = { startRepairs: 'repairs_started', completeRepairs: 'collected', scuttle: 'scuttled' };
        send(urls[name], {}, () => {
            openDossier('object', 'space_dock');
            toast(t(messages[name]));
        });
    },

    'cancel-move'() {
        send(urls.cancelMove, {}, () => toast(t('move_cancelled')), { method: 'GET' });
    },

    'destroy-missiles'() {
        const { interplanetary_missile: attack = 0, anti_ballistic_missile: defense = 0 } = dossier.input;
        send(urls.destroyMissiles, { ipm_amount: attack, abm_amount: defense }, () => {
            openDossier('missiles');
            toast(t('destroyed'));
        });
    },
};

const forms = {
    rename(form) {
        send(urls.rename, { newPlanetName: form.elements.name.value }, () => {
            openDossier('details');
            toast(t('renamed'));
        });
    },
    abandon(form) {
        send(urls.abandon, { id: form.elements.id.value, password: form.elements.password.value }, () => {
            closeDossier();
            draw();
            toast(t('abandoned'));
        });
    },
    ...screens?.forms,
};

Object.assign(actions, screens?.actions);

function changeInput(name, step) {
    const input = $(`#sc-sheet input[data-input="${name}"]`);
    dossier.input[name] = Math.min(Number(input.max), Math.max(0, Number(input.value) + step));
    drawDossier();
}

/* ---------- what the player does ---------- */

let drag = null;
let dragged = false;

document.addEventListener('click', (event) => {
    const target = event.target.closest('#sc-app [data-action], #sc-app [data-screen], #sc-app [data-dossier]');

    if (dragged) {
        dragged = false;
        event.preventDefault();
        return;
    }
    if (event.target.id === 'sc-scrim') {
        putAway();
        return;
    }
    if (!target || target.id === 'sc-base') return;

    const { action, value, screen, dossier: name } = target.dataset;
    if (action) {
        actions[action](value);
        return;
    }

    // Links work on their own on other pages and when they are opened in a new tab.
    if (!isBasePage() || event.ctrlKey || event.metaKey || event.shiftKey) return;

    event.preventDefault();
    if (name) openDossier(name);
    else goToScreen(screen);
});

document.addEventListener('submit', (event) => {
    const { form } = event.target.dataset;
    if (forms[form]) {
        event.preventDefault();
        forms[form](event.target);
    }
});

document.addEventListener('input', (event) => {
    if (event.target.dataset.plan) {
        screens.onInput(event.target);
        return;
    }

    const { input: name } = event.target.dataset;
    if (!name) return;

    if (!['number', 'range'].includes(event.target.type)) {
        dossier.input[name] = event.target.type === 'checkbox' ? event.target.checked : event.target.value;
        return;
    }

    // Moving the slider only updates the numbers, so that it does not lose the finger.
    const value = Math.min(Number(event.target.max), Math.max(0, Math.floor(Number(event.target.value) || 0)));
    dossier.input[name] = value;
    if (event.target.type === 'range') {
        $('#sc-sheet .sign .go').textContent = t('build_count', { count: number(value) });
        $('#sc-sheet .step input').value = value;
    }
});

document.addEventListener('change', (event) => {
    if (event.target.dataset.plan) screens.onInput(event.target, true);
    if (event.target.matches('#sc-sheet input[type=number], #sc-sheet input[type=range]')) drawDossier();
});

document.addEventListener('keydown', (event) => {
    if (event.target.matches('input, textarea, select') || event.ctrlKey || event.metaKey || event.altKey) return;

    if (event.key === 'Escape') {
        if (dossier.name) putAway();
        else if (isBasePage() && !ZONES.includes(view.screen)) goToScreen('industry');
    }
});

window.addEventListener('popstate', () => {
    if (isBasePage()) showScreen(history.state?.screen ?? $('#sc-base').dataset.screen);
});

/* Scenes are dragged with the mouse. Fingers scroll them on their own. */
$('#sc-view').addEventListener('pointerdown', (event) => {
    dragged = false;
    const pan = event.target.closest('.pan');
    if (pan && event.pointerType === 'mouse' && event.button === 0) {
        drag = { pan, x: event.clientX, y: event.clientY, left: pan.scrollLeft, top: pan.scrollTop };
    }
});

window.addEventListener('pointermove', (event) => {
    if (!drag) return;

    const x = event.clientX - drag.x;
    const y = event.clientY - drag.y;
    if (Math.abs(x) + Math.abs(y) > 6) {
        dragged = true;
        drag.pan.classList.add('drag');
    }
    if (dragged) {
        drag.pan.scrollLeft = drag.left - x;
        drag.pan.scrollTop = drag.top - y;
    }
});

window.addEventListener('pointerup', () => {
    drag?.pan.classList.remove('drag');
    drag = null;
    setTimeout(() => { dragged = false; });
});

$('#sc-view').addEventListener('wheel', (event) => {
    const pan = event.target.closest('.pan');
    if (pan && !event.shiftKey && pan.scrollHeight <= pan.clientHeight + 2) pan.scrollLeft += event.deltaY;
}, { passive: true });

$('#sc-view').addEventListener('pointerover', (event) => {
    if (event.pointerType === 'mouse' && isBasePage()) highlight(event.target.closest('.spot')?.dataset.value);
});

/* On phones the dossier is pulled down to close it. */
const sheet = $('#sc-sheet');
let grabbedAt = null;

sheet.addEventListener('pointerdown', (event) => {
    if (event.target.matches('.grab')) {
        grabbedAt = event.clientY;
        event.target.setPointerCapture(event.pointerId);
    }
});
sheet.addEventListener('pointermove', (event) => {
    if (grabbedAt !== null) sheet.style.transform = `translateY(${Math.max(0, event.clientY - grabbedAt)}px)`;
});
['pointerup', 'pointercancel'].forEach((type) => sheet.addEventListener(type, (event) => {
    if (grabbedAt === null) return;

    const pulled = event.clientY - grabbedAt;
    grabbedAt = null;
    sheet.style.transform = '';
    if (pulled > 70) putAway();
}));

/* ---------- time ---------- */

const REFRESH_EVERY = 60;
let lastRefresh = now();

/** Fetches the state unless the player is typing or an order is on its way. */
function update() {
    lastRefresh = now();
    if (!isSending()) refresh().catch(() => {});
}

setInterval(() => {
    drawStock();

    let localTimeIsUp = false;
    $$('[data-end]').forEach((element) => {
        const left = element.dataset.end - now();
        element.textContent = countdown(left);
        localTimeIsUp ||= 'local' in element.dataset && left <= 0;
    });
    $$('[data-until]').forEach((element) => {
        element.style.setProperty('--p', `${progress(element.dataset.start, element.dataset.until)}%`);
    });
    if (localTimeIsUp) drawDossier();

    // Something finished: the server knows the outcome. One second of grace, as it counts in whole seconds.
    const finished = operations().some(({ end }) => end !== null && end + 1 <= now());
    const age = now() - lastRefresh;
    if (!document.hidden && ((finished && age > 3) || age > REFRESH_EVERY)) update();
}, 1000);

document.addEventListener('visibilitychange', () => {
    if (!document.hidden && now() - lastRefresh > 5) update();
});
window.addEventListener('stratcom:refresh', update);

/* ---------- pages with the old design ---------- */

const OLD_PAGE_WIDTH = 690;
let enlarged = false;

/**
 * They have a fixed width: narrow screens shrink them to fit, wide ones make them easier to read.
 * When they had to shrink, a button switches to their real size.
 */
function fitOldPage() {
    const page = $('#sc-legacy');
    if (!page) return;

    const fit = Math.min(1.25, $('#sc-view').clientWidth / OLD_PAGE_WIDTH);
    page.style.setProperty('--fit', enlarged ? Math.max(1, fit) : fit);

    const zoom = $('#sc-zoom');
    zoom.hidden = fit >= 1;
    zoom.innerHTML = button('zoom', icon(enlarged ? 'minus' : 'search'), { style: 'plate sq', 'aria-label': t(enlarged ? 'reduce' : 'enlarge') });
}

/* ---------- start ---------- */

onChange(() => {
    screens?.update?.();
    // A redraw would interrupt what the player is typing.
    if (document.activeElement?.matches('#sc-sheet :is(input[type=text], textarea)')) {
        drawTop();
        drawBases();
        drawOperations();
    } else {
        draw();
    }
});

if (isBasePage()) {
    view.screen = $('#sc-base').dataset.screen;
    view.list = Boolean(localStorage.getItem(LIST_KEY));
    view.panel = !localStorage.getItem(PANEL_KEY);
    WIDE.addEventListener('change', drawBase);
}
draw();
screens?.start?.();

new ResizeObserver(() => {
    fitScenes($('#sc-view'));
    fitOldPage();
}).observe($('#sc-view'));

if (flash) toast(flash);

if (isBasePage()) {
    // Links from other pages can ask for a dossier, by name or by the id of its object.
    const query = new URLSearchParams(location.search);
    const wanted = query.get('open') ?? (query.has('openSpaceDock') ? 'space_dock' : null)
        ?? Object.entries(store.state.objects).find(([, { id }]) => String(id) === query.get('openTech'))?.[0];
    if (wanted && store.state.objects[wanted]) openDossier('object', wanted);
    if (location.search) history.replaceState(null, '', location.pathname);
}
