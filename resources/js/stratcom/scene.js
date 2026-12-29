/** Drawing of the screens: painted scenes that can be dragged, and updates that keep the player's place. */

import { $$ } from './ui.js';

/** Size of the paintings of a base. Others give their proportions in data-ratio. */
export const BASE_SCENE = { width: 2000, height: 857 };

/** A scene always covers its window: it fills the larger side and is dragged along the other. */
export function fitScenes(root) {
    $$('.scene', root).forEach((scene) => {
        const { clientWidth, clientHeight } = scene.parentElement;
        const ratio = Number(scene.dataset.ratio ?? BASE_SCENE.width / BASE_SCENE.height);
        const height = Math.max(clientHeight, clientWidth / ratio);
        scene.style.height = `${height}px`;
        scene.style.width = `${height * ratio}px`;
    });
}

/** Moves a scene so that a point, in shares of its width, is in the middle. */
export function centerScene(pan, share) {
    const scene = pan.firstElementChild;
    pan.scrollLeft = scene.offsetWidth * share - pan.clientWidth / 2;
    pan.scrollTop = (scene.offsetHeight - pan.clientHeight) * 0.75;
}

const drawn = new WeakMap();

/** Draws a screen. The place the player scrolled to survives as long as the key stays the same. */
export function drawScreen(root, key, markup) {
    const scrollers = () => $$('.pan, .room, .lines', root);
    const positions = key === drawn.get(root) ? scrollers().map((old) => [old.scrollLeft, old.scrollTop]) : [];

    root.innerHTML = markup;
    fitScenes(root);

    scrollers().forEach((current, index) => {
        if (positions[index]) {
            [current.scrollLeft, current.scrollTop] = positions[index];
        } else if (current.dataset.focus) {
            centerScene(current, Number(current.dataset.focus));
        }
    });
    drawn.set(root, key);
}

/**
 * Updates an element to new markup by changing only what is different. Unlike a new drawing it
 * does not interrupt the player in the middle of typing, scrolling or tapping.
 */
export function patch(element, markup) {
    const template = element.cloneNode(false);
    template.innerHTML = markup;
    patchChildren(element, template);
}

function patchChildren(from, to) {
    const next = [...to.childNodes];
    const previous = [...from.childNodes];

    next.forEach((node, index) => {
        if (previous[index]) patchNode(previous[index], node);
        else from.append(node);
    });
    previous.slice(next.length).forEach((node) => node.remove());
}

function patchNode(from, to) {
    if (from.nodeName !== to.nodeName || from.dataset?.key !== to.dataset?.key) {
        from.replaceWith(to);
        return;
    }
    if (from.nodeType !== Node.ELEMENT_NODE) {
        if (from.data !== to.data) from.data = to.data;
        return;
    }

    for (const { name } of [...from.attributes]) {
        if (!to.hasAttribute(name)) from.removeAttribute(name);
    }
    for (const { name, value } of to.attributes) {
        if (from.getAttribute(name) !== value) from.setAttribute(name, value);
    }
    // Texts that are being written belong to the player.
    if (from.matches('textarea')) return;
    if (from.matches('input') && from !== document.activeElement) {
        if (from.value !== to.value) from.value = to.value;
        from.checked = to.checked;
    }
    patchChildren(from, to);
}
