/** Captain Varga on the radio: her welcome, which takes the whole screen, and what she says later. */

import { t } from './store.js';
import { $, $$, icon, picture } from './ui.js';

/** Milliseconds for each letter. */
const PACE = 24;
const isCalm = () => matchMedia('(prefers-reduced-motion: reduce)').matches;

let talk = null;

export const isTalking = () => talk !== null;

function silence() {
    clearInterval(talk?.timer);
    if (talk) talk.timer = null;
}

/** Leaves the rest of the page out of reach while she speaks. */
const setAside = (away) => $$('#sc-app > :not(#sc-talk, #sc-toast)').forEach((element) => { element.inert = away; });

function showAnswers() {
    const { lines, index, answers } = talk;
    const isLast = index === lines.length - 1;
    const box = $('#sc-talk .answers');

    box.innerHTML = isLast
        ? answers.map(({ text, use = '', style = 'go' }, place) => `<button type="button" class="${style}" data-answer="${place}"><b>${text}</b>${use ? `<small>${use}</small>` : ''}</button>`).join('')
        : `<button type="button" class="plate next" data-next>${t('story.continue')}</button>`;
    box.firstElementChild.focus({ preventScroll: true });
}

/** Writes the current line letter by letter. Those who read faster only have to tap. */
function speak() {
    const words = talk.lines[talk.index];
    const text = $('#sc-talk .words');
    // The whole line keeps its place from the start, so that nothing moves while it is written.
    text.innerHTML = '<span></span><span class="unsaid" aria-hidden="true"></span>';
    const [said, unsaid] = text.children;
    let count = 0;

    const write = (length) => {
        count = length;
        said.textContent = words.slice(0, count);
        unsaid.textContent = words.slice(count);
    };
    const finish = () => {
        silence();
        write(words.length);
        $('#sc-talk').classList.remove('speaking');
        $('#sc-talk .spoken').textContent = words;
        showAnswers();
    };

    talk.finish = finish;
    $('#sc-talk .answers').innerHTML = '';
    $('#sc-talk').classList.add('speaking');
    if (isCalm()) {
        finish();
        return;
    }
    write(0);
    talk.timer = setInterval(() => (count >= words.length ? finish() : write(count + 1)), PACE);
}

function goOn() {
    if (!talk) return;
    if (talk.timer) {
        talk.finish();
        return;
    }
    if (talk.index < talk.lines.length - 1) {
        talk.index += 1;
        speak();
    }
}

/** Goes to the question, or to the end if there is nothing to ask. */
function skip() {
    silence();
    talk.index = talk.lines.length - 1;
    speak();
    talk.finish();
}

function hangUp() {
    silence();
    talk = null;
    setAside(false);
    const element = $('#sc-talk');
    element.classList.add('leaving');
    const end = () => {
        if (talk) return;
        element.hidden = true;
        element.innerHTML = '';
    };
    if (isCalm()) end();
    else setTimeout(end, 350);
}

/**
 * Varga speaks, one line after another, and waits for an answer after the last one.
 *
 * @param {string[]} lines
 * @param {{text: string, use?: string, style?: string, then?: () => (void|{lines: string[], answers: object[]})}[]} answers
 *     What the player can answer. An answer can bring more words from her.
 * @param {{welcome?: boolean}} options The welcome takes the whole screen.
 */
export function say(lines, answers = [{ text: t('story.continue') }], { welcome = false } = {}) {
    if (!lines.length) return;

    silence();
    talk = { lines, answers, index: 0, timer: null };
    const element = $('#sc-talk');
    element.className = `sc ${welcome ? 'welcome' : 'radio'}`;
    element.hidden = false;
    element.innerHTML = `${welcome ? `<div class="scene-of-varga" aria-hidden="true"><img src="${picture('varga')}" alt=""><i></i><i></i></div>` : ''}
        <div class="box" role="dialog" aria-modal="true" aria-label="${t('story.guide')}">
            <div class="face"><img src="${picture('staff/varga')}" alt=""></div>
            <div class="speech"><b class="who">${t('story.guide')}<span class="waves" aria-hidden="true"><i></i><i></i><i></i><i></i></span></b>
                <p class="words" aria-hidden="true"></p><p class="spoken" role="status"></p></div>
            <div class="answers"></div>
        </div>
        ${lines.length > 1 ? `<button type="button" class="plate skip" data-skip>${t('story.skip')}${icon('chevron-right')}</button>` : ''}`;
    setAside(true);
    speak();
}

async function answer(place) {
    const { then } = talk.answers[place];
    const current = talk;
    const more = await then?.();
    // She may have said something else in the meantime.
    if (talk !== current) return;
    if (!more) {
        hangUp();
        return;
    }

    Object.assign(talk, { lines: more.lines, answers: more.answers, index: 0 });
    $('#sc-talk .skip')?.remove();
    speak();
}

export function startTalking() {
    $('#sc-talk').addEventListener('click', (event) => {
        event.stopPropagation();
        if (!talk) return;

        const target = event.target.closest('button');
        if (target?.hasAttribute('data-skip')) skip();
        else if (target?.dataset.answer) answer(Number(target.dataset.answer));
        else goOn();
    });

    // It goes before the rest of the page. Only a talk with nothing to choose can be closed without an answer.
    document.addEventListener('keydown', (event) => {
        if (!talk || event.key !== 'Escape') return;

        event.stopImmediatePropagation();
        if (talk.index < talk.lines.length - 1 || talk.timer) skip();
        else if (talk.answers.length === 1) answer(0);
    }, { capture: true });
}
