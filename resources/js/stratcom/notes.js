/** Notes that only the player can read. */

import { closeDossier, register } from './dossiers.js';
import { clock, escape } from './format.js';
import { send } from './orders.js';
import { drawScreen, patch } from './scene.js';
import { store, t, urls } from './store.js';
import { $, button, heading, icon, picture, toast } from './ui.js';

const PRIORITIES = [1, 2, 3];

const notes = () => store.state.notes;
const noteOf = (id) => notes().find((note) => note.id === Number(id));

const copy = (note) => ({ id: note?.id ?? 0, subject: note?.subject ?? '', text: note?.text ?? '', priority: note?.priority ?? 2 });

/** The note on paper, with what the player has written. */
let draft = copy(store.state.notes?.[0]);

const isChanged = () => ['subject', 'text', 'priority'].some((name) => draft[name] !== copy(noteOf(draft.id))[name]);

function row({ id, subject, text, priority, time }) {
    return button('note', `<i class="priority p${priority}" title="${t(`priorities.${priority}`)}"></i><span class="tx"><b>${escape(subject)}</b><small>${escape(text.split('\n')[0]) || '–'}</small></span><time>${clock(time)}</time>`, {
        value: id, style: 'seller entry', 'aria-pressed': id === draft.id ? 'true' : 'false', 'data-key': `note-${id}`,
    });
}

function markup() {
    return `<div class="fleet trade notes"><div class="bar" style="--im:url(${picture('headers/officers')})"><h1>${t('notes')}</h1><p>${t('notes_use')}</p>
            ${button('note', `${icon('plus')}${t('new_note')}`, { value: 0, style: 'plate' })}</div>
        <div class="yard"><div class="sellers">${notes().map(row).join('') || `<p class="nothing">${t('no_notes')}</p>`}</div></div>
        <section class="paper" aria-label="${t('notes')}"><div class="doc one"><form id="sc-note" data-form="note" data-key="form-${draft.id}">
                <label class="field"><span>${t('note_subject')}</span><input type="text" name="subject" value="${escape(draft.subject)}" maxlength="32" data-plan="subject" required></label>
                <div class="seg" role="group" aria-label="${t('priority')}">${PRIORITIES.map((priority) => button('priority', t(`priorities.${priority}`), { value: priority, style: 'plate', 'aria-pressed': priority === draft.priority ? 'true' : 'false' })).join('')}</div>
                <label class="field"><span>${t('note_text')}</span><textarea name="text" rows="12" maxlength="5000" data-plan="text">${escape(draft.text)}</textarea></label></form></div>
            <div class="sign">${draft.id ? button('dossier', `${icon('trash')}${t('delete_note')}`, { value: `delete-note:${draft.id}`, style: 'plate' }) : '<p></p>'}
                <button type="submit" form="sc-note" class="go">${t('save')}</button></div></section></div>`;
}

let drawn = false;

export function draw() {
    if (drawn) patch($('#sc-base'), markup());
    else drawScreen($('#sc-base'), 'notes', markup());
    drawn = true;
}

function show(note) {
    draft = copy(note);
    draw();
}

const save = (done) => send(urls.saveNote, draft, ({ id }) => {
    draft = copy(noteOf(id));
    toast(t('note_saved'));
    done?.();
    draw();
});

export const actions = {
    /** What was written is kept before another note takes its place. */
    note(id) {
        const next = () => {
            show(noteOf(id));
            const paper = $('.notes .doc');
            if (paper.getBoundingClientRect().top > innerHeight * 0.6) paper.scrollIntoView({ behavior: 'smooth', block: 'start' });
        };
        if (isChanged() && draft.subject.trim()) save(next);
        else next();
    },

    priority(priority) {
        draft.priority = Number(priority);
        draw();
    },

    'delete-note': (id) => send(urls.deleteNote, { id }, () => {
        closeDossier();
        show(notes()[0]);
        toast(t('note_deleted'));
    }),
};

export const forms = { note: () => save() };

export function onInput(field) {
    draft[field.dataset.plan] = field.value;
}

register({
    'delete-note'(id) {
        const note = noteOf(id);

        return note && {
            body: `${heading(t('delete_note'))}<p class="t">${t('delete_note_question', { subject: escape(note.subject) })}</p>`,
            foot: `${button('delete-note', t('delete_note'), { value: id, style: 'go red' })}${button('close', t('back'), { style: 'plate' })}`,
        };
    },
});

window.addEventListener('beforeunload', (event) => {
    if ($('.notes') && isChanged()) event.preventDefault();
});
