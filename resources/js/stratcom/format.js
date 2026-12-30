/** Numbers, times and texts the way the player reads them. */

const twoDigits = (value) => String(value).padStart(2, '0');

const split = (seconds) => ({
    days: Math.floor(seconds / 86400),
    hours: Math.floor((seconds % 86400) / 3600),
    minutes: Math.floor((seconds % 3600) / 60),
    seconds: seconds % 60,
});

/** Numbers and dates follow the language of the page. */
const spanish = document.documentElement.lang === 'es';

export const number = (value) => Math.round(value).toLocaleString(spanish ? 'es' : 'en-US', { useGrouping: 'always' });

const decimals = (value, digits) => (spanish ? value.toFixed(digits).replace('.', ',') : value.toFixed(digits));

/** 12,345,678 becomes 12.3M */
export function short(value) {
    const amount = Math.floor(Math.abs(value));
    const sign = value < 0 ? '-' : '';

    // Spanish has no short word for a thousand millions.
    if (amount >= 1e9) return spanish ? `${sign}${number(amount / 1e6)}M` : `${sign}${(amount / 1e9).toFixed(1)}B`;
    if (amount >= 1e6) return `${sign}${decimals(amount / 1e6, amount >= 1e7 ? 1 : 2)}M`;
    if (amount >= 1e4) return `${sign}${Math.floor(amount / 1e3)}K`;

    return sign + number(amount);
}

/** Running clock: 1:05:09 */
export function countdown(total) {
    const { days, hours, minutes, seconds } = split(Math.max(0, Math.ceil(total)));

    if (days) return `${days}d ${hours}h`;
    if (hours) return `${hours}:${twoDigits(minutes)}:${twoDigits(seconds)}`;

    return `${minutes}:${twoDigits(seconds)}`;
}

/** Duration in a sentence: 1h 5m */
export function duration(total) {
    const { days, hours, minutes, seconds } = split(Math.max(0, Math.ceil(total)));

    if (days) return `${days}d ${hours}h`;
    if (hours) return `${hours}h ${minutes}m`;
    if (minutes) return `${minutes}m ${seconds}s`;

    return `${seconds}s`;
}

/** Time that an item saves: 30m or 2h */
/** What an item of the shop does: time saved or production added. */
export const effect = ({ minutes, percent }) => (percent ? `+${percent}%` : `−${itemTime(minutes)}`);

export const itemTime = (minutes) => (minutes < 60 ? `${minutes}m` : `${minutes / 60}h`);

/** Local time of day, with the date if it is not today. */
export function clock(timestamp) {
    const date = new Date(timestamp * 1000);
    const time = date.toLocaleTimeString(spanish ? 'es' : 'en-GB', { hour: '2-digit', minute: '2-digit' });

    return date.toDateString() === new Date().toDateString()
        ? time
        : `${date.toLocaleDateString(spanish ? 'es' : 'en-GB', { day: 'numeric', month: 'short' })}, ${time}`;
}

/** Names come from players, so everything that is not our own markup goes through here. */
export const escape = (text) => String(text).replace(/[&<>"']/g, (character) => `&#${character.charCodeAt(0)};`);
