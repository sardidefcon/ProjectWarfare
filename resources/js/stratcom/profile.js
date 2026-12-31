/** The profile of the player, which opens from their portrait on every page: what the others see of them, to change it. */

import { dossier, drawDossier, register } from './dossiers.js';
import { card, kindName, KINDS, sample } from './looks.js';
import { wear } from './season.js';
import { store, t, urls } from './store.js';
import { button, icon, link } from './ui.js';

const player = () => store.state.player;
const nameOf = (kind, name) => t(kind === 'avatar' ? `commander.avatars.${name}` : `looks.${kind}.${name}`);

/** What can still be won, if the player is looking at it. */
const peeked = (kind) => player().wardrobe[kind].find(({ name, level }) => name === dossier.input.peek && level !== null);

function shelf(kind) {
    const { look, wardrobe } = player();
    const none = button('put-on', icon('x'), { value: `${kind}:`, 'aria-pressed': look[kind] ? 'false' : 'true', 'aria-label': t('looks.none'), title: t('looks.none'), 'data-key': `${kind}-none` });

    return `<div class="wardrobe of-${kind}">${kind === 'avatar' ? '' : none}${wardrobe[kind].map(({ name, level }) => {
        const label = nameOf(kind, name);
        const isOwned = level === null;

        return button(isOwned ? 'put-on' : 'peek', `${sample(kind, name, look.avatar)}${isOwned ? '' : `<em>${icon('lock')}${level}</em>`}`, {
            value: isOwned ? `${kind}:${name}` : name,
            style: isOwned ? '' : `ahead ${dossier.input.peek === name ? 'seen' : ''}`,
            'aria-pressed': isOwned ? String(look[kind] === name) : null,
            'aria-label': isOwned ? label : `${label}, ${t('season.level', { level })}`,
            title: label,
            'data-key': `${kind}-${name}`,
        });
    }).join('')}</div>`;
}

export const actions = {
    'put-on'(value) {
        delete dossier.input.peek;
        wear(value, drawDossier);
    },
    peek(name) {
        dossier.input.peek = name;
        drawDossier();
    },
    'profile-kind'(kind) {
        Object.assign(dossier, { value: kind, input: {} });
        drawDossier();
    },
};

register({
    profile(value) {
        const kind = KINDS.includes(value) ? value : KINDS[0];
        const next = peeked(kind);
        const { look, name } = player();
        const current = next?.name ?? look[kind];
        const tabs = KINDS.map((one) => button('profile-kind', kindName(one), { value: one, 'aria-pressed': one === kind ? 'true' : 'false' })).join('');

        return {
            body: `<div class="profile">${card({ ...look, [kind]: current }, name)}<div class="kinds">${tabs}</div>
                <p class="t"><b>${current ? nameOf(kind, current) : t('looks.none')}</b>${next ? ` · ${t('season.level', { level: next.level })}, ${t(`season.track.${next.track}`).toLowerCase()}` : ''}</p>${shelf(kind)}</div>`,
            foot: `${next ? `<p class="ok">${t('looks.where')}</p>` : ''}<div class="two">${button('menu', t('back'), { style: 'plate' })}${link(`${urls.campaign}?part=pass`, t('season.see'), { style: 'plate' })}</div>`,
        };
    },
});
