/** Orders that go to the server one at a time. */

import { order, refresh } from './api.js';
import { $, toast } from './ui.js';

let sending = false;

export const isSending = () => sending;

/** Sends an order once, even if the player taps twice. */
export async function send(url, data, done, options) {
    if (sending) return;

    sending = true;
    $('#sc-app').classList.add('sending');
    try {
        const answer = await order(url, data, options);
        done?.(answer);
    } catch (error) {
        toast(error.message);
        await refresh().catch(() => {});
    } finally {
        sending = false;
        $('#sc-app').classList.remove('sending');
    }
}
