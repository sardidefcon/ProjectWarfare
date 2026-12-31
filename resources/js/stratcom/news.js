/** What the campaign of Captain Varga tells on every screen: what is next and what has just been done. */

import { ask, refresh } from './api.js';
import { number } from './format.js';
import { store, t, urls } from './store.js';
import { link, picture, toast } from './ui.js';

const HIDDEN_KEY = 'stratcom.story-hidden';
const knownKey = () => `stratcom.story-steps.${store.state.player.id}`;

const story = () => store.state.story;

export const isReminderHidden = () => Boolean(localStorage.getItem(HIDDEN_KEY));

export function toggleReminder() {
    if (isReminderHidden()) localStorage.removeItem(HIDDEN_KEY);
    else localStorage.setItem(HIDDEN_KEY, '1');
}

/** Whether the next objective goes with the operations. The player can take it away from there. */
export const hasReminder = () => Boolean(story()?.next) && !store.state.player.vacation && !isReminderHidden();

export const reminder = () => ({ title: story().next, subtitle: t('story.reminder', story()), image: picture('staff/varga') });

export function reminderTag() {
    const { title, subtitle, image } = reminder();

    return link(urls.campaign, `<img src="${image}" alt=""><span><b>${title}</b><small>${subtitle}</small></span>`, { style: 'tag varga' });
}

/** Counts something that the player has looked at without opening another page. */
const told = new Set();
export function seen(objective) {
    if (!story()?.next || told.has(objective)) return;

    told.add(objective);
    ask(urls.storySeen, { objective }).then(() => refresh()).catch(() => told.delete(objective));
}

const TOAST_LASTS = 3300;

let { merits } = store.state.player;
let drill = story()?.drill ?? null;

function steps() {
    if (!story()) return [];

    const known = localStorage.getItem(knownKey());
    localStorage.setItem(knownKey(), story().steps);
    // On a new device there is no need to tell all of it again.
    const count = known === null ? 0 : Math.max(0, story().steps - Number(known));

    return count ? story().last.slice(-count).filter(({ step }) => step !== 'officer').map(({ step, name, reward }) => {
        const text = step === 'end' ? name : t(step.startsWith('chapter-') ? 'story.news_chapter' : 'story.news', { name });

        return reward.length ? `${text}. ${reward.map((prize) => `+${number(prize.amount)} ${prize.name}`).join(', ')}` : text;
    }) : [];
}

function drillNews() {
    const before = drill;
    drill = story()?.drill ?? null;
    if (!before || before.saved !== null || !drill || drill.saved === null) return [];

    return [drill.saved ? `${t('story.drill_saved')}. ${t('story.drill_recall')}` : `${t('story.drill_caught')}. ${t('story.drill_no_loss')}`];
}

function wonMerits() {
    const won = store.state.player.merits - merits;
    ({ merits } = store.state.player);

    return won > 0 ? [t('merits_won', { merits: `+${number(won)}` })] : [];
}

/**
 * Tells what was done without the player asking for a reward, one thing after another.
 *
 * @param {number} delay Milliseconds for something that goes first.
 */
export function announce(delay = 0) {
    [...drillNews(), ...steps(), ...wonMerits()].forEach((message, index) => setTimeout(() => toast(message), delay + index * TOAST_LASTS));
}
