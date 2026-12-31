/** What players win to show to others: portraits that may move, frames, titles, emblems and flags. */

import { escape } from './format.js';
import { store, t } from './store.js';
import { button, icon, picture } from './ui.js';

export const KINDS = ['avatar', 'frame', 'title', 'emblem', 'flag'];
export const kindName = (kind) => t(kind === 'avatar' ? 'commander.portrait' : `season.kinds.${kind}`);

/** Portraits with images that move, as in config/cosmetics.php. */
const ANIMATED = ['raider', 'admiral'];

/** Whoever asks for less motion sees the painting. */
function painting(avatar, isLarge) {
    const still = `<img src="${picture(`avatars/${avatar}`)}" alt="" draggable="false">`;
    if (!ANIMATED.includes(avatar)) return still;

    return `<picture><source srcset="${picture(`avatars/${avatar}`)}" media="(prefers-reduced-motion: reduce)"><img src="${picture(`avatars/${avatar}-live${isLarge ? '' : '-small'}`)}" alt="" draggable="false"></picture>`;
}

/** The portrait of a player inside their frame. */
export const mug = ({ avatar, frame }, { isLarge = false, style = '' } = {}) => `<i class="mug ${frame ? `framed ${frame}` : ''} ${style}" aria-hidden="true">${painting(avatar, isLarge)}${frame ? `<img class="frame" src="${picture(`frames/${frame}`)}" alt="">` : ''}</i>`;

export const emblem = ({ emblem: name }) => (name ? `<img class="emblem" src="${picture(`emblems/${name}`)}" alt="${t(`looks.emblem.${name}`)}" title="${t(`looks.emblem.${name}`)}">` : '');

export const titleOf = ({ title }) => (title ? t(`looks.title.${title}`) : '');

/** Whether a player is away, as everybody can see: on vacation, or inactive for a week or for four. The last one is there, but too weak for the viewer to attack. */
export const ABSENCES = { inactive: 'i', long_inactive: 'I', vacation: 'v', protected: 'n' };

/** The letter that stands for it, next to a name. */
export const absenceMark = (absence) => (absence ? `<em class="absent ${absence}" title="${t(`absence.${absence}`)}" aria-label="${t(`absence.${absence}`)}">${ABSENCES[absence]}</em>` : '');

/** How the others see a player: their portrait over their flag, with their emblem and their title. */
export const card = (look, name, subtitle = '') => `<header class="look ${look.flag ? '' : 'plain'}" data-key="look" ${look.flag ? `style="--im:url(${picture(`flags/${look.flag}`)})"` : ''}>
    ${mug(look, { isLarge: true })}<div><h1>${escape(name)}${emblem(look)}</h1>${look.title ? `<p class="titled">${titleOf(look)}</p>` : ''}${subtitle ? `<p>${subtitle}</p>` : ''}</div></header>`;

/** What each thing looks like on its own. Frames need a portrait inside. */
export const sample = (kind, name, avatar) => ({
    avatar: () => mug({ avatar: name }),
    frame: () => mug({ avatar, frame: name }),
    title: () => `<b class="plaque">${t(`looks.title.${name}`)}</b>`,
    emblem: () => `<img class="emblem" src="${picture(`emblems/${name}`)}" alt="">`,
    flag: () => `<img class="flag" src="${picture(`flags/${name}`)}" alt="">`,
}[kind]());

/** The five things that make a profile, with what the player has on. */
export const slots = () => `<div class="slots">${KINDS.map((kind) => {
    const { look } = store.state.player;
    const { [kind]: name } = look;
    const shown = kind === 'title' ? icon('trophy') : name ? sample(kind, name, look.avatar) : icon('plus');

    return button('dossier', `<span>${shown}</span>${kindName(kind)}`, { value: `profile:${kind}`, style: name ? '' : 'empty' });
}).join('')}</div>`;
