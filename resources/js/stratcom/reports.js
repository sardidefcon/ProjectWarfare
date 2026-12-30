/** The reports: folders with their messages, and every report with its figures in the dossier. */

import { query, refresh } from './api.js';
import { bar, mapUrl, showChosen } from './contacts.js';
import { dossier, openDossier, closeDossier, register } from './dossiers.js';
import { clock, escape, number, short } from './format.js';
import { placeName } from './frame.js';
import { send } from './orders.js';
import { drawScreen, patch } from './scene.js';
import { store, t, urls } from './store.js';
import { $, amounts, button, heading, icon, line, link, objectImage, picture, resourceRow, toast } from './ui.js';

const ATTACK = 1;
const RECON = 6;
const SALVAGE = 8;
const DEBRIS = 2;
const PLATFORM = 5;

const IMAGES = {
    recon: objectImage('espionage_probe'),
    combat: objectImage('cruiser'),
    expeditions: objectImage('pathfinder'),
    transport: objectImage('large_cargo'),
    fleets: objectImage('battle_ship'),
    letters: picture('headers/commander'),
    bases: objectImage('metal_mine'),
};

const reports = () => store.state.reports;
const find = (id) => reports().list.find((report) => report.id === Number(id));

/** What was new when the player came here. The server only says so once. */
const fresh = new Set();

const sum = (values) => values.reduce((total, value) => total + value, 0);
const count = (list) => sum(list.map(({ amount }) => amount));

/** Coordinates in a text lead to the map. */
const withLinks = (text) => escape(text).replace(/\[(\d+:\d+:\d+)\]/g, (match, coordinates) => link(mapUrl(coordinates), match, { style: 'txt' }));

/* ---------- list ---------- */

/** Places without a name already say where they are. */
const coordinatesOf = ({ name, coordinates }) => (name ? ` <span class="tagged">[${coordinates}]</span>` : '');

const influenceLine = (influence) => (influence ? line(t('influence'), number(influence), { image: picture('influence') }) : '');

const influenceFigure = (influence) => (influence ? `<span class="rs"><span><img src="${picture('influence')}" alt="${t('influence')}">${short(influence)}</span></span>` : '');

/** How a battle ended for the player. */
const outcome = ({ winner, viewer }) => (winner === 'draw' ? 'draw' : winner === viewer ? 'victory' : 'defeat');

const figure = (symbol, value, label) => `<span title="${label}">${icon(symbol)}${value}</span>`;

const summaries = {
    recon: ({ place, player, stock, influence, debris, ships, defenses }) => ({
        title: `${placeName(place)}${coordinatesOf(place)}`,
        text: escape(player),
        figures: `${resourceRow(stock)}${influenceFigure(influence)}<span class="rs">${figure('ship', ships ? short(count(ships)) : '?', t('ships'))}${figure('shield', defenses ? short(count(defenses)) : '?', t('defenses'))}${sum(debris) ? figure('package', short(sum(debris)), t('debris')) : ''}</span>`,
    }),

    battle(details) {
        const { place, viewer, attacker, defender, loot, influence, debris } = details;
        const own = viewer === 'attacker' ? attacker : defender;
        const enemy = viewer === 'attacker' ? defender : attacker;

        return {
            style: outcome(details),
            title: `${t(`battle.${outcome(details)}`)} <span class="tagged">${placeName(place)}</span>${coordinatesOf(place)}`,
            text: t('battle.against', { name: escape(enemy.name) }),
            figures: `${sum(loot) ? resourceRow(loot) : ''}${influenceFigure(influence)}<span class="rs"><span>${t('battle.losses')} <b class="${own.losses ? 'no' : ''}">${short(own.losses)}</b></span>${sum(debris) ? figure('package', short(sum(debris)), t('debris')) : ''}</span>`,
        };
    },
};

function row(report) {
    const { id, subject, text, from, time, details } = report;
    const { title, text: subtitle, figures = '', style = '' } = summaries[details?.kind]?.(details)
        ?? { title: escape(subject), text: escape(text.replace(/\s+/g, ' ') || from) };

    return button('report', `<img src="${IMAGES[reports().folder]}" alt="">
        <span class="tx"><b>${title}</b><small>${subtitle}</small></span>
        ${figures ? `<span class="figs">${figures}</span>` : ''}<time>${clock(time)}</time>`, {
        value: id,
        style: `line report ${style} ${fresh.has(id) ? 'new' : ''}`,
        'aria-current': dossier.name === 'report' && Number(dossier.value) === id ? 'true' : null,
        'data-key': `report-${id}`,
    });
}

function markup() {
    const { folder, unread, list, page, pages, total } = reports();
    const folders = Object.entries(unread).map(([name, waiting]) => button('folder', `<img src="${IMAGES[name]}" alt=""><span>${t(`folders.${name}`)}</span>${waiting ? `<em>${waiting}</em>` : ''}`, {
        value: name, style: 'folder', 'aria-current': name === folder ? 'true' : null,
    })).join('');
    const turn = (step, symbol, label) => button('turn', icon(symbol), { value: page + step, style: 'plate sq', 'aria-label': t(label), disabled: page + step < 1 || page + step > pages });

    return `<div class="desk">${bar('reports')}
        <nav class="side folders" aria-label="${t('reports')}">${folders}</nav>
        <div class="lines">
            <div class="head"><h2>${t(`folders.${folder}`)} <small>${number(total)}</small></h2>
                ${pages > 1 ? `${turn(-1, 'chevron-left', 'newer')}<span>${page} / ${pages}</span>${turn(1, 'chevron-right', 'older')}` : ''}
                ${total ? button('dossier', `${icon('trash')}<span>${t('empty_folder')}</span>`, { value: 'empty-folder', style: 'plate', 'aria-label': t('empty_folder') }) : ''}</div>
            ${list.map(row).join('') || `<p class="nothing">${t('folder_empty')}</p>`}</div></div>`;
}

let drawn = null;

export function draw() {
    const { folder, page, list } = reports();
    const key = `${folder}-${page}`;
    list.filter((report) => report.new).forEach(({ id }) => fresh.add(id));

    if (drawn === key) patch($('#sc-base'), markup());
    else drawScreen($('#sc-base'), key, markup());
    drawn = key;
}

/* ---------- a report ---------- */

const objectLines = (list) => list.map(({ object, name, amount }) => line(name, number(amount), { image: objectImage(object) })).join('');

function fleetUrl({ coordinates, type }, mission) {
    const [galaxy, system, position] = coordinates.split(':');

    return `${urls.fleet}?${new URLSearchParams({ galaxy, system, position, type, mission })}`;
}

const mapLink = ({ coordinates }) => link(mapUrl(coordinates), `${icon('map-pin')}${t('map')}`, { style: 'plate' });

function recon({ id, time, details }) {
    const { place, player, stock, influence, energy, debris, ships, defenses, buildings, research, counterChance } = details;
    const section = (title, list) => `<h2>${title}${list?.length ? ` <small>${number(count(list))}</small>` : ''}</h2>${list === null ? `<p class="t">${t('recon.not_seen')}</p>` : objectLines(list) || `<p class="t">${t('recon.nothing')}</p>`}`;

    return {
        body: `${heading(placeName(place), `${place.coordinates} · ${escape(player)}`)}${line(clock(time), t('recon.counter', { percent: counterChance }))}
            <h2>${t('recon.storage')}</h2>${amounts([...stock, energy])}${influenceLine(influence)}
            ${sum(debris) ? `<h2>${t('debris')}</h2>${amounts(debris)}` : ''}
            ${section(t('ships'), ships)}${section(t('defenses'), defenses)}${place.type === PLATFORM ? '' : `${section(t('recon.buildings'), buildings)}${section(t('research'), research)}`}`,
        foot: `${link(fleetUrl(place, ATTACK), `${icon('swords')}${t('recon.attack')}`, { style: 'go red' })}
            <div class="two">${button('spy-again', `${icon('eye')}${t('recon.again')}`, { value: id, style: 'plate' })}${mapLink(place)}</div>`,
    };
}

function side(title, { name, place, bonuses, losses, units, class: className }) {
    const rows = units.map(({ object, name: unit, amount, left }) => `<tr><th><img src="${objectImage(object)}" alt="">${unit}</th><td>${number(amount)}</td><td class="${left < amount ? 'no' : ''}">${left < amount ? `-${number(amount - left)}` : 0}</td><td><b>${number(left)}</b></td></tr>`).join('');

    return `<section><h2>${title}: ${escape(name)}</h2>
        <p class="facts">${place ? `${placeName(place)}${coordinatesOf(place)}` : ''}${className ? ` · ${escape(className)}` : ''}<br>${t('battle.bonuses', { attack: bonuses[0], shield: bonuses[1], hull: bonuses[2] })}</p>
        ${rows ? `<table><thead><tr><th></th><td>${t('battle.before')}</td><td>${t('battle.lost')}</td><td>${t('battle.after')}</td></tr></thead><tbody>${rows}</tbody></table>` : `<p class="t">${t('battle.no_units')}</p>`}
        ${line(t('battle.value_lost'), number(losses), { style: losses ? 'no' : '' })}</section>`;
}

function rounds(list) {
    if (!list.length) return '';

    const cells = (key) => (round) => ['attacker', 'defender'].map((who) => `<td>${short(round[who][key])}</td>`).join('');
    const body = list.map((round, index) => `<tr><th>${index + 1}</th>${['hits', 'strength', 'left'].map((key) => cells(key)(round)).join('')}</tr>`).join('');

    return `<h2>${t('battle.rounds')}</h2><div class="wide-table"><table class="rounds"><thead>
        <tr><th rowspan="2">#</th>${['hits', 'strength', 'left'].map((key) => `<td colspan="2">${t(`battle.${key}`)}</td>`).join('')}</tr>
        <tr>${Array(3).fill(`<td>${t('battle.att')}</td><td>${t('battle.def')}</td>`).join('')}</tr></thead><tbody>${body}</tbody></table></div>`;
}

function battle({ id, time, details }) {
    const { place, viewer, winner, attacker, defender, loot, influence, lootPercentage, debris, debrisLeft, salvageShips, repaired, wreck, outpostChance, outpostCreated, fled, fledFuel, sabotage } = details;
    const result = outcome(details);
    const notes = [
        fled && t('battle.fled', { fuel: number(fledFuel) }),
        sabotage && t('battle.sabotage'),
        outpostCreated ? t('battle.outpost_created') : outpostChance && t('battle.outpost_chance', { percent: outpostChance }),
    ].filter(Boolean);

    return {
        body: `<p class="verdict ${result}">${t(`battle.${result}`)}</p>${heading(placeName(place), `${place.coordinates} · ${clock(time)}`)}
            ${notes.map((note) => `<p class="t">${note}</p>`).join('')}
            ${sum(loot) ? `<h2>${t(viewer === 'attacker' ? 'battle.loot' : 'battle.loot_taken', { percent: lootPercentage })}</h2>${amounts(loot)}` : ''}${influenceLine(influence)}
            ${sum(debris) ? `<h2>${t('debris')}</h2>${amounts(debris)}${sum(debrisLeft) < sum(debris) ? line(t('battle.debris_left'), number(sum(debrisLeft))) : ''}` : ''}
            <div class="sides">${side(t('battle.attacker'), attacker)}${side(t('battle.defender'), defender)}</div>
            ${repaired.length ? `<h2>${t('battle.repaired')}</h2>${objectLines(repaired)}` : ''}
            ${wreck.length ? `<h2>${t('battle.wreck')}</h2>${objectLines(wreck)}` : ''}${rounds(details.rounds)}`,
        foot: `${salvageShips ? button('salvage', `${icon('package')}${t('battle.salvage', { count: number(salvageShips) })}`, { value: id, style: 'go' }) : ''}
            <div class="two">${viewer === 'attacker' && winner !== 'defender' && !(place.type === PLATFORM && winner === 'attacker') ? link(fleetUrl(place, ATTACK), `${icon('swords')}${t('battle.again')}`, { style: 'plate' }) : ''}${mapLink(place)}</div>`,
    };
}

/** Messages in words. Some of them expect an answer. */
function letter({ key, from, subject, text, time }) {
    const answer = {
        buddy_request_received: [urls.buddies, 'users', 'answer_request'],
        alliance_application_received: [`${urls.alliance}?tab=applications`, 'users', 'see_applications'],
        alliance_broadcast: [urls.chat, 'message', 'chat.title'],
    }[key];

    return {
        body: `${heading(escape(subject), `${escape(from)} · ${clock(time)}`)}<p class="t lines-kept">${withLinks(text)}</p>`,
        foot: answer ? link(answer[0], `${icon(answer[1])}${t(answer[2])}`, { style: 'go' }) : '',
    };
}

/** Moves between reports without going back to the list. */
function steps(id) {
    const { list } = reports();
    const index = list.findIndex((report) => report.id === id);
    const step = (to, symbol, label) => button('report', icon(symbol), { value: list[to]?.id ?? '', style: 'plate', 'aria-label': t(label), disabled: !list[to] });

    return `<div class="three">${step(index - 1, 'chevron-left', 'newer')}${button('delete-report', `${icon('trash')}${t('delete_report')}`, { value: id, style: 'plate' })}${step(index + 1, 'chevron-right', 'older')}</div>`;
}

register({
    report(id) {
        const report = find(id);
        if (!report) return null;

        const { body, foot } = ({ recon, battle }[report.details?.kind] ?? letter)(report);

        return { body: `<div class="${report.details?.kind ?? 'letter'}-report">${body}</div>`, foot: `${foot}${steps(report.id)}` };
    },

    'empty-folder': () => ({
        body: `${heading(t('empty_folder'), t(`folders.${reports().folder}`))}<p class="t">${t('empty_folder_question', { count: number(reports().total) })}</p>`,
        foot: `${button('empty-folder', t('empty_folder'), { style: 'go red' })}${button('close', t('back'), { style: 'plate' })}`,
    }),
});

/* ---------- what the player does ---------- */

function show(id) {
    openDossier('report', id);
    draw();
}

async function look(folder, page) {
    Object.assign(query, { folder, p: page });
    history.replaceState(null, '', `${urls.reports}?${new URLSearchParams({ folder, ...(page > 1 ? { p: page } : {}) })}`);
    try {
        await refresh();
        if (dossier.name === 'report') closeDossier();
        showChosen('.folder[aria-current]');
    } catch {
        toast(t('offline'));
    }
}

/** Sends a fleet that needs no more decisions to the place of a report. */
function quickFleet(id, mission, shipCount, message, type = null) {
    const { place } = find(id).details;
    const [galaxy, system, position] = place.coordinates.split(':');
    send(urls.sendQuickFleet, { galaxy, system, position, type: type ?? place.type, mission, shipCount }, () => toast(t(message)));
}

export const actions = {
    report: show,
    folder: (name) => look(name, 1),
    turn: (page) => look(reports().folder, Number(page)),
    'spy-again': (id) => quickFleet(id, RECON, 1, 'drones_sent'),
    salvage: (id) => quickFleet(id, SALVAGE, find(id).details.salvageShips, 'fleet_sent', DEBRIS),

    'delete-report'(id) {
        const { list } = reports();
        const index = list.findIndex((report) => report.id === Number(id));
        const next = list[index + 1] ?? list[index - 1];

        send(urls.deleteReports, { message: id }, () => {
            if (next && find(next.id)) show(next.id);
            else closeDossier();
            toast(t('report_deleted'));
        });
    },

    'empty-folder': () => send(urls.deleteReports, { folder: reports().folder }, () => {
        closeDossier();
        toast(t('folder_emptied'));
    }),
};

export function start() {
    const { folder, page } = reports();
    Object.assign(query, { folder, p: page });
    showChosen('.folder[aria-current]');
}
