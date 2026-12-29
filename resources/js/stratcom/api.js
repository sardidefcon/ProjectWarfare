/** Orders for the server and fresh state from it. */

import { isBasePage, store, t, urls } from './store.js';

const listeners = [];

/** Calls back whenever there is a new state to draw. */
export const onChange = (callback) => listeners.push(callback);

/** Asks for the current state. With a base id, the player moves to that base first. */
export async function refresh(baseId = null) {
    const url = new URL(urls.state, location.href);
    if (isBasePage()) url.searchParams.set('base', '1');
    if (baseId) url.searchParams.set('cp', baseId);

    const response = await fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });

    // Without a session the login page has to take over.
    if (response.redirected || response.status === 401 || response.status === 419) {
        location.reload();
        return;
    }
    if (!response.ok) throw new Error(t('failed'));

    store.state = await response.json();
    store.receivedAt = Date.now() / 1000;
    listeners.forEach((callback) => callback());
}

/** The endpoints report problems in different ways. */
function problemIn(answer) {
    if (answer.errors?.[0]?.message) return answer.errors[0].message;
    if (answer.errorbox?.failed) return answer.errorbox.text;
    if (answer.success === false || answer.status === 'error' || answer.status === 'failure') {
        return [answer.message, answer.error].find((message) => typeof message === 'string') ?? t('failed');
    }

    return null;
}

/** Sends an order and updates the interface. Fails with a message for the player. */
export async function order(url, data = {}) {
    let answer;
    try {
        const response = await fetch(url, {
            method: 'POST',
            headers: { Accept: 'application/json', 'X-CSRF-TOKEN': store.state.token },
            credentials: 'same-origin',
            body: new URLSearchParams({ _token: store.state.token, ...data }),
        });
        answer = await response.json();
        if (!response.ok) answer.success = false;
    } catch {
        throw new Error(t('offline'));
    }

    const problem = problemIn(answer);
    if (problem) throw new Error(problem);

    await refresh();
}
