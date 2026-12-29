/** Orders for the server and fresh state from it. */

import { page, store, t, urls } from './store.js';

const listeners = [];

/** What the screen is looking at, such as a folder. It goes along with every request for the state. */
export const query = {};

/** Calls back whenever there is a new state to draw. */
export const onChange = (callback) => listeners.push(callback);

/** Asks for the current state. With a base id, the player moves to that base first. */
export async function refresh(baseId = null) {
    const url = new URL(urls.state, location.href);
    if (page) url.searchParams.set('page', page);
    Object.entries(query).forEach(([name, value]) => value && url.searchParams.set(name, value));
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
    if (answer.response?.success === false) return answer.response.message;
    if (answer.is_error) return answer.error_message;
    if (Array.isArray(answer.errorbox)) return answer.errorbox[0];
    if (answer.errors?.[0]?.message) return answer.errors[0].message;
    if (answer.errorbox?.failed) return answer.errorbox.text;
    if (typeof answer.error === 'string' && answer.error) return answer.error;
    if (answer.success === false || answer.status === 'error' || answer.status === 'failure') {
        return [answer.message, answer.error].find((message) => typeof message === 'string') ?? t('failed');
    }

    return null;
}

/** Asks the server something that changes nothing here. Fails with a message for the player. */
export async function ask(url, data = {}, { method = 'POST' } = {}) {
    let answer;
    try {
        const isQuestion = method === 'GET';
        const response = await fetch(isQuestion && Object.keys(data).length ? `${url}?${new URLSearchParams(data)}` : url, {
            method,
            headers: { Accept: 'application/json', 'X-CSRF-TOKEN': store.state.token },
            credentials: 'same-origin',
            body: isQuestion ? undefined : new URLSearchParams({ _token: store.state.token, ...data }),
        });
        answer = await response.json();
        if (!response.ok) answer.success = false;
    } catch {
        throw new Error(t('offline'));
    }

    const problem = problemIn(answer);
    if (problem) throw new Error(problem);

    return answer;
}

/** Sends an order and updates the interface. Fails with a message for the player. */
export async function order(url, data, options) {
    const answer = await ask(url, data, options);
    await refresh();

    return answer;
}
