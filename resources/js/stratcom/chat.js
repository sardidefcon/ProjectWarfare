/** Conversations with other players and with the alliance. */

import { ask, query, refresh } from './api.js';
import { actions as contactActions, allianceTag, bar, face, membersCount, presence, remember } from './contacts.js';
import { clock, escape } from './format.js';
import { emblem } from './looks.js';
import { isSending, send } from './orders.js';
import { patch } from './scene.js';
import { store, t, urls } from './store.js';
import { $, button, icon, toast } from './ui.js';

const LOOK_EVERY = 5000;

/** Messages of the open conversation, by id. Older ones are only here, as the state brings the latest. */
let messages = new Map();
let hasMore = false;
let conversation = null;

/** What the player answers to, if anything. */
let replyTo = null;

const contacts = () => store.state.contacts;
const partner = () => contacts().people.find(({ id }) => id === contacts().thread?.player);

const keyOf = (thread) => (thread ? `${thread.player ?? ''}:${thread.alliance ?? ''}` : null);
const target = () => (query.allianceId ? { allianceId: query.allianceId } : { playerId: query.playerId });

/** Takes in the messages of the state. */
function collect() {
    const { thread, people } = contacts();
    remember(people);

    if (keyOf(thread) !== conversation) {
        conversation = keyOf(thread);
        messages = new Map();
        hasMore = thread?.more ?? false;
        replyTo = null;
    }
    thread?.messages.forEach((message) => messages.set(message.id, message));
}

const inOrder = () => [...messages.values()].sort((a, b) => a.id - b.id);

/* ---------- drawing ---------- */

function person({ id, name, last, unread, ...commander }) {
    const isOpen = contacts().thread?.player === id;
    const text = last ? `${last.mine ? `${t('chat.you')}: ` : ''}${escape(last.text)}` : presence(commander) || t('chat.nothing_yet');

    return button('talk', `${face({ name, ...commander })}<span class="tx"><b>${escape(name)}${emblem(commander.look)}${allianceTag(commander)}</b><small>${text}</small></span>
        <span class="fig"><small>${last ? clock(last.time) : ''}</small>${unread ? `<em>${unread}</em>` : ''}</span>`, {
        value: `player:${id}`, style: 'line person g', 'aria-current': isOpen ? 'true' : null, 'data-key': `person-${id}`,
    });
}

function channel({ id, tag, name, last }) {
    return button('talk', `<i class="face">${icon('users')}</i><span class="tx"><b>[${escape(tag)}] ${escape(name)}</b><small>${last ? escape(last.text) : t('chat.alliance')}</small></span>
        <span class="fig"><small>${last ? clock(last.time) : ''}</small></span>`, {
        value: `alliance:${id}`, style: 'line person g', 'aria-current': contacts().thread?.alliance === id ? 'true' : null, 'data-key': `alliance-${id}`,
    });
}

const bubble = ({ id, mine, author, text, time, reply }) => `<div class="msg ${mine ? 'mine' : ''}" data-key="message-${id}">
    <header><b>${mine ? t('chat.you') : escape(author)}</b> <small>${clock(time)}</small>${button('reply', icon('arrow-back-up'), { value: id, 'aria-label': t('chat.reply') })}</header>
    ${reply ? `<blockquote><b>${escape(reply.author)}</b> ${escape(reply.text)}</blockquote>` : ''}<p>${escape(text)}</p></div>`;

function thread() {
    const { thread: open, alliance } = contacts();
    if (!open) return `<div class="talk none"><p class="nothing">${t('chat.choose')}</p></div>`;

    const other = partner();
    const title = open.alliance
        ? `<span class="tx"><b>[${escape(alliance.tag)}] ${escape(alliance.name)}</b><small>${membersCount(alliance.members)}</small></span>`
        : button('dossier', `${face(other)}<span class="tx"><b>${escape(other.name)}${emblem(other.look)}${allianceTag(other)}</b><small>${[presence(other), other.home].filter(Boolean).join(' · ')}</small></span>`, { value: `commander:${other.id}`, style: 'g' });
    const answered = replyTo && messages.get(replyTo);

    return `<div class="talk" data-key="${conversation}">
        <div class="with">${button('talk', icon('chevron-left'), { value: '', style: 'plate sq back', 'aria-label': t('back') })}${title}</div>
        <div class="msgs">${hasMore ? button('older', t('chat.older'), { style: 'plate' }) : ''}
            ${inOrder().map(bubble).join('') || `<p class="nothing">${t('chat.empty_thread')}</p>`}</div>
        <form class="compose" data-form="write">${answered ? `<p><span>${t('chat.replying', { name: answered.mine ? t('chat.you') : escape(answered.author) })}: ${escape(answered.text)}</span>${button('reply', icon('x'), { value: '', 'aria-label': t('cancel') })}</p>` : ''}
            <textarea name="text" rows="2" maxlength="2000" placeholder="${t('chat.placeholder')}" aria-label="${t('chat.placeholder')}" required></textarea>
            <button class="go" aria-label="${t('chat.send')}">${icon('send')}</button></form></div>`;
}

function markup() {
    const { people, alliance, thread: open } = contacts();

    return `<div class="desk chat ${open ? 'open' : ''}">${bar('chat')}
        <div class="side">${alliance ? channel(alliance) : ''}${people.map(person).join('')}
            ${people.length || alliance ? '' : `<p class="nothing">${t('chat.nobody')}</p>`}</div>
        ${thread()}</div>`;
}

export function draw() {
    collect();
    const old = $('.msgs');
    const isNew = !old || old.parentElement.dataset.key !== conversation;
    const wasAtEnd = isNew || old.scrollHeight - old.scrollTop - old.clientHeight < 60;

    patch($('#sc-base'), markup());

    const list = $('.msgs');
    if (list && wasAtEnd) list.scrollTop = list.scrollHeight;
}

/* ---------- what the player does ---------- */

async function open(kind, id) {
    query.playerId = kind === 'player' ? id : null;
    query.allianceId = kind === 'alliance' ? id : null;
    try {
        await refresh();
    } catch {
        toast(t('offline'));
    }
}

const address = (kind, id) => (id ? `${urls.chat}?${kind}Id=${id}` : urls.chat);

/** Looks for something new while a conversation is open. */
async function look() {
    if (document.hidden || isSending() || !contacts().thread) return;

    const current = conversation;
    try {
        const { messages: latest } = await ask(urls.thread, target(), { method: 'GET' });
        // The rest of the screen changes as well, such as the order of the conversations.
        if (conversation === current && latest.some(({ id }) => !messages.has(id))) await refresh();
    } catch {
        // The next look may work again.
    }
}

export const actions = {
    ...contactActions,

    talk(value) {
        const [kind, id] = value.split(':');
        history.pushState(null, '', address(kind, id));
        open(kind, id);
    },

    reply(id) {
        replyTo = Number(id) || null;
        draw();
        $('.compose textarea').focus();
    },

    async older() {
        const list = $('.msgs');
        const height = list.scrollHeight;
        try {
            const answer = await ask(urls.thread, { ...target(), before: inOrder()[0].id }, { method: 'GET' });
            answer.messages.forEach((message) => messages.set(message.id, message));
            hasMore = answer.more;
            draw();
            list.scrollTop = list.scrollHeight - height;
        } catch (error) {
            toast(error.message);
        }
    },
};

export const forms = {
    write(form) {
        const { text } = form.elements;
        if (!text.value.trim()) return;

        send(urls.write, { ...target(), text: text.value, ...(replyTo ? { replyTo } : {}) }, () => {
            text.value = '';
            replyTo = null;
            draw();
            $('.msgs').scrollTop = $('.msgs').scrollHeight;
        });
    },
};

function readAddress() {
    const { searchParams } = new URL(location.href);

    return ['player', 'alliance'].map((kind) => [kind, searchParams.get(`${kind}Id`)]).find(([, id]) => id) ?? [null, null];
}

export function start() {
    const { thread: current } = contacts();
    query.playerId = current?.player;
    query.allianceId = current?.alliance;

    window.addEventListener('popstate', () => open(...readAddress()));
    setInterval(look, LOOK_EVERY);

    // Enter sends with a keyboard. On touch screens it starts a new line, as there is a button next to it.
    $('#sc-base').addEventListener('keydown', (event) => {
        if (event.key === 'Enter' && !event.shiftKey && !event.isComposing && event.target.matches('.compose textarea') && window.matchMedia('(pointer: fine)').matches) {
            event.preventDefault();
            event.target.form.requestSubmit();
        }
    });
}
