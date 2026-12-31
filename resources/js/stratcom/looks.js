/** What players win to show to others: portraits that may move, frames, titles, emblems and flags. */

import { escape } from './format.js';
import { t } from './store.js';
import { picture } from './ui.js';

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
