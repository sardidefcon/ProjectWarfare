/** The last state the server sent and what can be derived from it while time passes. */

const read = (id) => JSON.parse(document.getElementById(id).textContent);
const { text, menu, urls, flash } = read('sc-interface');

export { menu, urls, flash };

export const store = { state: read('sc-state'), receivedAt: Date.now() / 1000 };

/** Which screens this page draws, such as 'base' or 'fleet', or none if it still has its old design. */
export const page = document.getElementById('sc-base')?.dataset.page ?? null;

export const isBasePage = () => page === 'base';

/** Server time, so that a wrong clock on the device does not matter. */
export const now = () => store.state.now + Date.now() / 1000 - store.receivedAt;

/** Text of the interface with its :placeholders filled in. */
export function t(key, values = {}) {
    const found = key.split('.').reduce((group, part) => group?.[part], text) ?? key;

    return found.replace(/:([a-z]+)/g, (match, name) => (name in values ? values[name] : match));
}

export const RESOURCES = ['materials', 'components', 'fuel'];

/** What is in storage right now. Production stops when the storage is full. */
export function stock(index) {
    const { stock: amounts, perHour, storage } = store.state.resources;
    const amount = amounts[index];

    if (amount >= storage[index]) return amount;

    const produced = (perHour[index] / 3600) * (Date.now() / 1000 - store.receivedAt);

    return Math.max(0, Math.min(storage[index], amount + produced));
}

/**
 * What is missing to pay a price, and how long it takes to produce it.
 * The fourth value of a price is electricity, which is not spent but has to be there.
 */
export function shortage(price, object = null) {
    const { perHour, storage, energy } = store.state.resources;
    const available = object?.totalEnergy ? energy.produced : energy.free;

    if (price[3] > 0 && price[3] > available) {
        return { reason: 'electricity', amount: price[3], wait: Infinity };
    }

    let worst = null;
    for (const [index, name] of RESOURCES.entries()) {
        const missing = Math.ceil(price[index] - stock(index));
        if (missing <= 0) continue;

        const wait = perHour[index] > 0 ? (missing / perHour[index]) * 3600 : Infinity;
        if (!worst || wait > worst.wait) {
            worst = { reason: 'resource', resource: name, amount: missing, wait };
        }
        if (price[index] > storage[index]) {
            return { reason: 'storage', resource: name, amount: missing, wait: Infinity };
        }
    }

    return worst;
}

/** How many units can be paid for right now, within the limit of the unit. */
export function affordable(object) {
    const { free } = store.state.resources.energy;
    const amounts = object.price
        .map((price, index) => (price > 0 ? Math.floor((index === 3 ? free : stock(index)) / price) : Infinity));

    return Math.max(0, Math.min(...amounts, object.limit ?? Infinity));
}

/** Everything in progress, the most urgent first. */
export function operations() {
    const { queues, fleets, base } = store.state;
    const list = [
        ...fleets.map((fleet) => ({ kind: 'fleet', key: `fleet-${fleet.id}`, ...fleet })),
        ...queues.build.map((item) => ({ kind: 'build', key: `build-${item.id}`, ...item, base: base.name })),
        ...queues.research.map((item) => ({ kind: 'research', key: `research-${item.id}`, ...item })),
        ...queues.units.map((item) => ({ kind: 'units', key: `units-${item.id}`, ...item, base: base.name })),
    ];

    return list.sort((a, b) => (b.status === 'hostile') - (a.status === 'hostile')
        || (a.end ?? Infinity) - (b.end ?? Infinity) || a.id - b.id);
}
