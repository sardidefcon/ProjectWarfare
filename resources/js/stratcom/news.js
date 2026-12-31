/** What the missions tell on every screen: what has just been done. */

import { ask, refresh } from './api.js';
import { store, t, urls } from './store.js';
import { toast } from './ui.js';

const knownKey = () => `stratcom.story-steps.${store.state.player.id}`;

const story = () => store.state.story;

/** Counts something that the player has looked at without opening another page. */
const told = new Set();
export function seen(objective) {
    if (!story() || story().done === story().total || told.has(objective)) return;

    told.add(objective);
    ask(urls.storySeen, { objective }).then(() => refresh()).catch(() => told.delete(objective));
}

const TOAST_LASTS = 3300;

let ready = store.state.missionsReady;
let drill = story()?.drill ?? null;

function steps() {
    if (!story()) return [];

    const known = localStorage.getItem(knownKey());
    localStorage.setItem(knownKey(), story().steps);
    // On a new device there is no need to tell all of it again. Those who asked for silence only see that a reward is waiting.
    const count = known === null || !story().guide ? 0 : Math.max(0, story().steps - Number(known));

    return count ? story().last.slice(-count).filter(({ step }) => step !== 'officer')
        .map(({ step, name }) => (step === 'end' ? name : t(step.startsWith('chapter-') ? 'story.news_chapter' : 'story.news', { name }))) : [];
}

function drillNews() {
    const before = drill;
    drill = story()?.drill ?? null;
    if (!before || before.saved !== null || !drill || drill.saved === null) return [];

    return [drill.saved ? `${t('story.drill_saved')}. ${t('story.drill_recall')}` : `${t('story.drill_caught')}. ${t('story.drill_no_loss')}`];
}

/** Missions of the day and of the week that were not done before. */
function missionNews() {
    const known = ready.map(({ id }) => id);
    ready = store.state.missionsReady;

    return ready.filter(({ id }) => !known.includes(id)).map(({ name }) => t('mission_news', { name }));
}

/**
 * Tells what was done without the player asking for a reward, one thing after another.
 *
 * @param {number} delay Milliseconds for something that goes first.
 */
export function announce(delay = 0) {
    [...drillNews(), ...steps(), ...missionNews()].forEach((message, index) => setTimeout(() => toast(message), delay + index * TOAST_LASTS));
}
