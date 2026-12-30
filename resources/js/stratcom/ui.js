/** Small pieces of markup shared by all screens. */

import { countdown, escape, number, short } from './format.js';
import { ICONS } from './icons.js';
import { now, RESOURCES, t } from './store.js';

export const $ = (selector, root = document) => root.querySelector(selector);
export const $$ = (selector, root = document) => [...root.querySelectorAll(selector)];

export const picture = (name) => `/img/interface/${name}.webp`;
export const objectImage = (machineName) => picture(`objects/${machineName}`);

export const icon = (name) => `<svg class="ic" viewBox="0 0 24 24" aria-hidden="true">${ICONS[name]}</svg>`;

const attributes = (values) => Object.entries(values)
    .filter(([, value]) => value !== false && value !== null && value !== undefined)
    .map(([name, value]) => (value === true ? name : `${name}="${escape(value)}"`))
    .join(' ');

/**
 * Button that runs an action of main.js.
 *
 * @param {string} action
 * @param {string} content Markup, already escaped
 * @param {{value?: string|number, style?: string, css?: string}} options style is for classes, css for inline styles
 */
export const button = (action, content, { value = '', style = '', css = null, ...rest } = {}) =>
    `<button type="button" class="${style}" data-action="${action}" data-value="${escape(value)}" ${attributes({ style: css, ...rest })}>${content}</button>`;

export const link = (url, content, { style = '', css = null, ...rest } = {}) =>
    `<a href="${escape(url)}" class="${style}" ${attributes({ style: css, ...rest })}>${content}</a>`;

/** Line of a dossier: optional picture, label and value. */
export const line = (label, value, { image = null, style = '' } = {}) =>
    `<div class="ln">${image ? `<img src="${image}" alt="">` : ''}<span>${label}</span><b class="${style}">${value}</b></div>`;

/** Time left until something ends. The clock in main.js keeps it running. */
export const timeLeft = (end, tag = 'span') => `<${tag} data-end="${end}">${countdown(end - now())}</${tag}>`;

export const progress = (start, end) => Math.min(100, Math.max(0, ((now() - start) / Math.max(1, end - start)) * 100));

export const photo = (image, caption) => `<div class="photo"><img src="${image}" alt=""><p>${caption}</p></div>`;

/** Level of a platform of the pirates, from one to five. */
export const pips = (level) => `<span class="pips" role="img" aria-label="${t('level_of', { level, max: 5 })}">${Array.from({ length: 5 }, (_, index) => `<i class="${index < level ? 'on' : ''}"></i>`).join('')}</span>`;

export const heading = (title, subtitle = '') => `<h1>${title}</h1>${subtitle ? `<p class="sub">${subtitle}</p>` : ''}`;

export const amounts = (values) => values
    .map((value, index) => (value > 0 ? line(t([...RESOURCES, 'electricity'][index]), number(value), { image: picture([...RESOURCES, 'electricity'][index]) }) : ''))
    .join('');

export const stepper = (name, value, max) => `<div class="step">
    ${button('less', icon('minus'), { value: name, 'aria-label': t('less') })}
    <input type="number" inputmode="numeric" min="0" max="${max}" value="${value}" data-input="${name}" aria-label="${t('quantity')}">
    ${button('more', icon('plus'), { value: name, 'aria-label': t('more') })}
</div>`;

/** Resources in a row, each with its picture. Those that are not there stay out. */
export const resourceRow = (values) => `<span class="rs">${values
    .map((value, index) => (value > 0 ? `<span><img src="${picture(RESOURCES[index])}" alt="${t(RESOURCES[index])}">${short(value)}</span>` : ''))
    .join('')}</span>`;

/** Field of a dossier. What the player types survives until the dossier is closed. */
export const field = (name, label, value, { rows = 0, hint = null, ...rest } = {}) => `<label class="field"><span>${label}</span>${rows
    ? `<textarea rows="${rows}" name="${name}" data-input="${name}" ${attributes(rest)}>${escape(value)}</textarea>`
    : `<input type="text" name="${name}" value="${escape(value)}" data-input="${name}" ${attributes(rest)}>`}${hint ? `<small>${hint}</small>` : ''}</label>`;

let toastTimer;

export function toast(message) {
    const element = $('#sc-toast');
    element.textContent = message;
    element.className = 'sc on';
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => { element.className = 'sc'; }, 3200);
}
