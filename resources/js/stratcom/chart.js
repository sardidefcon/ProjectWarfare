/**
 * The chart of a continent: a relief map that is dragged and enlarged, with a point on the coast
 * for each region. It is drawn on a canvas, as there are hundreds of regions and thousands of bases.
 *
 * From afar, marks that would cover each other are drawn as one with their number. The closer the
 * player looks, the more numbers and names there are.
 */

import { INSTALLATION_ICONS } from './frame.js';
import { ICONS } from './icons.js';
import { t } from './store.js';

/** Size of the paintings. The points of the coast use the same scale. */
const SIZE = { width: 4096, height: 3072 };
const SQUARE = 512;
const MAX_SCALE = 2.4;

/** Distance between regions on the screen, in pixels, from which each one shows its number. */
const CLOSE = 27;

const COLORS = { own: '#4f8f3a', ally: '#2f6fb5', neutral: '#77786c', pirate: '#8f2b20', wreck: '#a06a1c', installation: '#80622a', absent: '#ffb347', chosen: '#e8992b', dark: '#1d1f19', light: '#f0ecdd', ink: '#23271d', sea: '#17323a' };
const MARK_ICONS = { own: 'flag', ally: 'shield', pirate: 'rig', wreck: 'package', installation: 'monument' };
const MARK_SIZE = 28;

/** What is marked first, and what stands off the coast instead of on it. */
const MARK_ORDER = ['own', 'ally', 'pirate', 'wreck', 'installation'];
const AT_SEA = ['pirate', 'wreck'];

/** Least distances from the coast, in pixels, at which there may be room for a mark at sea. */
const OFFSHORE = [32, 46, 60];

/** The same towards the inland, for installations. */
const INLAND = [30, 44, 58];

/** Distance between regions on the screen, in pixels, below which installations are only dots. */
const DOTS = 18;

/** Turns away from the shortest way out to sea, in radians, in case something is in the way. */
const TURNS = [0, 0.8, -0.8];

const canvas = document.createElement('canvas');
const context = canvas.getContext('2d');
const tip = document.createElement('div');
tip.className = 'chart-tip';
tip.hidden = true;

const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
const camera = { x: SIZE.width / 2, y: SIZE.height / 2, scale: 0 };
const screen = { width: 0, height: 0, ratio: 1 };

/** Pixels at the right and bottom that a dossier covers. The chart can be moved that much further. */
const covered = { right: 0, bottom: 0 };

/** The continent on the canvas and what is marked on it. */
let sheet = null;
let shown = { bases: [], relations: new Map(), absent: new Set(), nearest: () => null, chosen: null };
let handlers = {};
let touchable = [];
let hovered = null;
let marksKey = null;
let marks = [];

/* ---------- loading ---------- */

const sheets = new Map();

/** Number that always comes out the same for the same input, between 0 and 1. */
const chance = (seed) => {
    const value = Math.sin(seed * 12.9898) * 43758.5453;
    return value - Math.floor(value);
};

function isOnLand(points, x, y) {
    let inside = false;
    points.forEach((point, index) => {
        const before = points[(index || points.length) - 1];
        if ((point.y > y) !== (before.y > y) && x < ((before.x - point.x) * (y - point.y)) / (before.y - point.y) + point.x) inside = !inside;
    });

    return inside;
}

/** Depths written in the sea and the compass, where there is room for them. */
function decorate(points) {
    const room = (x, y) => (isOnLand(points, x, y) ? 0 : Math.min(...points.map((point) => Math.hypot(point.x - x, point.y - y))));

    let compass = { x: 0, y: 0, room: 0 };
    for (let x = 330; x < SIZE.width - 300; x += 110) {
        for (let y = 330; y < SIZE.height - 300; y += 110) {
            const free = room(x, y);
            if (free > compass.room) compass = { x, y, room: free };
        }
    }

    const depths = [];
    for (let index = 0; index < 700; index++) {
        const x = chance(index) * SIZE.width;
        const y = chance(index + 0.5) * SIZE.height;
        if (Math.hypot(x - compass.x, y - compass.y) < 290 || depths.some((other) => Math.abs(other.x - x) < 125 && Math.abs(other.y - y) < 70)) continue;

        const free = room(x, y);
        if (free > 95) depths.push({ x, y, text: Math.round(free * (0.5 + chance(index + 0.25) / 4)) });
    }

    return { compass, depths };
}

async function read(folder, count) {
    const image = new Image();
    image.src = `${folder}/chart.webp`;
    const [answer] = await Promise.all([fetch(`${folder}/chart.json`), image.decode()]);
    if (!answer.ok) throw new Error(t('failed'));
    const { regions, coast } = await answer.json();

    const outline = new Path2D();
    coast.forEach((polygon) => {
        outline.moveTo(polygon[0], polygon[1]);
        for (let index = 2; index < polygon.length; index += 2) outline.lineTo(polygon[index], polygon[index + 1]);
        outline.closePath();
    });

    // Smaller worlds use some of the regions, spread evenly.
    const points = Array.from({ length: count }, (_, index) => {
        const [x, y, seaX, seaY, landX, landY, island] = regions[Math.floor((index * regions.length) / count)];
        const inland = Math.hypot(landX - x, landY - y) || 1;

        return { x, y, sea: { x: seaX, y: seaY }, inland: { x: (landX - x) / inland, y: (landY - y) / inland }, island: Boolean(island) };
    });
    const steps = points.map((point, index) => {
        const next = points[(index + 1) % count];
        return Math.hypot(point.x - next.x, point.y - next.y);
    }).sort((a, b) => a - b);

    return { folder, image, outline, points, step: steps[count >> 1], ...decorate(points) };
}

/** Opens the chart of a continent. Those already seen are kept. */
export async function loadChart(folder, count) {
    if (!sheets.has(folder)) {
        const reading = read(folder, count);
        sheets.set(folder, reading);
        reading.catch(() => sheets.delete(folder));
    }

    return sheets.get(folder);
}

/* ---------- camera ---------- */

/** The chart always covers its window, so on phones it is dragged instead of shrinking. */
const minScale = () => Math.max(screen.width / SIZE.width, screen.height / SIZE.height);
const limit = (value, min, max) => Math.min(max, Math.max(min, value));
const toScale = (scale) => limit(scale, minScale(), MAX_SCALE);
const spacing = () => sheet.step * camera.scale;
const left = (x) => (x - camera.x) * camera.scale + screen.width / 2;
const top = (y) => (y - camera.y) * camera.scale + screen.height / 2;
const isVisible = (x, y, margin = 40) => x > -margin && x < screen.width + margin && y > -margin && y < screen.height + margin;

function keepInside() {
    camera.scale = toScale(camera.scale);
    const halfWidth = screen.width / 2 / camera.scale;
    const halfHeight = screen.height / 2 / camera.scale;
    camera.x = limit(camera.x, halfWidth, SIZE.width - halfWidth + covered.right / camera.scale);
    camera.y = limit(camera.y, halfHeight, SIZE.height - halfHeight + covered.bottom / camera.scale);
}

let isWaiting = false;

function repaint() {
    if (isWaiting) return;
    isWaiting = true;
    requestAnimationFrame(() => {
        isWaiting = false;
        paint();
    });
}

let flight = 0;

/** Part of the window under the open dossier, if any. */
function coveredNow() {
    const paper = document.getElementById('sc-sheet').getBoundingClientRect();
    const own = canvas.getBoundingClientRect();
    if (!paper.width) return { right: 0, bottom: 0 };

    return paper.width >= own.width * 0.95
        ? { right: 0, bottom: Math.max(0, own.bottom - paper.top) } : { right: Math.max(0, own.right - paper.left), bottom: 0 };
}

function flyTo(x, y, scale, time = 520) {
    cancelAnimationFrame(flight);
    const from = { ...camera, ...covered };
    const to = { x, y, scale: toScale(scale), ...coveredNow() };
    if (reducedMotion.matches || document.hidden) {
        Object.assign(camera, { x, y, scale: to.scale });
        Object.assign(covered, { right: to.right, bottom: to.bottom });
        repaint();
        return;
    }

    const started = performance.now();
    const move = (moment) => {
        const share = limit((moment - started) / time, 0, 1);
        const eased = share < 0.5 ? 2 * share * share : 1 - ((2 - 2 * share) ** 2) / 2;
        camera.scale = from.scale * (to.scale / from.scale) ** eased;
        camera.x = from.x + (to.x - from.x) * eased;
        camera.y = from.y + (to.y - from.y) * eased;
        covered.right = from.right + (to.right - from.right) * eased;
        covered.bottom = from.bottom + (to.bottom - from.bottom) * eased;
        repaint();
        if (share < 1) flight = requestAnimationFrame(move);
    };
    flight = requestAnimationFrame(move);
}

/** Changes the scale around a point of the window, which stays where it is. */
function scaleAt(factor, x, y) {
    const fixedX = camera.x + (x - screen.width / 2) / camera.scale;
    const fixedY = camera.y + (y - screen.height / 2) / camera.scale;
    camera.scale = toScale(camera.scale * factor);
    camera.x = fixedX - (x - screen.width / 2) / camera.scale;
    camera.y = fixedY - (y - screen.height / 2) / camera.scale;
    repaint();
}

export const zoom = (factor) => flyTo(camera.x, camera.y, camera.scale * factor, 260);

/** Brings a region to the middle of the part of the chart that the dossier leaves free. */
export function goToRegion(region, { near = false } = {}) {
    const point = sheet?.points[region - 1];
    if (!point) return;

    const scale = toScale(near ? Math.max(camera.scale, 32 / sheet.step) : camera.scale);
    const { right, bottom } = coveredNow();
    flyTo(point.x + right / 2 / scale, point.y + bottom / 2 / scale, scale);
}

/** Brings the chart back to its edges once the dossier that covered them is closed. */
export function uncover() {
    if (sheet && (covered.right || covered.bottom)) flyTo(camera.x, camera.y, camera.scale, 260);
}

/* ---------- marks ---------- */

const font = (size, weight = 700, style = '') => `${style} ${weight} ${size}px "Saira Condensed", "Arial Narrow", sans-serif`;

const overlaps = (a, b) => a[2] >= b[0] && a[0] <= b[2] && a[3] >= b[1] && a[1] <= b[3];

/** Places where the mark of something may stand at the current scale, the best one first. */
function spotsOf({ region, relation }) {
    const { x, y, sea, inland } = sheet.points[region - 1];
    const { scale } = camera;
    if (relation === 'installation') {
        const course = Math.atan2(inland.y, inland.x);
        const lengths = spacing() < DOTS ? [11] : INLAND;
        return lengths.flatMap((length) => TURNS.map((turn) => ({ x: x * scale + Math.cos(course + turn) * length, y: y * scale + Math.sin(course + turn) * length })));
    }

    const away = Math.hypot(sea.x - x, sea.y - y);
    if (!AT_SEA.includes(relation) || away < 1) return [{ x: x * scale, y: y * scale }];

    const course = Math.atan2(sea.y - y, sea.x - x);
    return OFFSHORE.flatMap((least) => TURNS.map((turn) => {
        const length = Math.max(away * scale, least);
        return { x: x * scale + Math.cos(course + turn) * length, y: y * scale + Math.sin(course + turn) * length };
    }));
}

/** Everything but the bases of strangers at the current scale, gathered where it would cover each other. */
function gatherMarks() {
    const key = `${sheet.folder} ${camera.scale.toFixed(3)}`;
    if (key === marksKey) return marks;

    marksKey = key;
    marks = [];
    const bases = shown.bases.filter(({ relation }) => MARK_ICONS[relation])
        .sort((a, b) => MARK_ORDER.indexOf(a.relation) - MARK_ORDER.indexOf(b.relation) || (b.level ?? 0) - (a.level ?? 0));
    for (const base of bases) {
        const spots = spotsOf(base);
        if (base.relation === 'installation' && spacing() < DOTS) {
            marks.push({ relation: base.relation, ...spots[0], bases: [base], isDot: true });
            continue;
        }
        const nearTo = ({ x, y }) => marks.filter((mark) => !mark.isDot && Math.max(Math.abs(mark.x - x), Math.abs(mark.y - y)) < MARK_SIZE + 3);
        const { x, y } = spots.find((spot) => !nearTo(spot).length) ?? spots[0];
        const near = nearTo({ x, y });
        const host = near.find(({ relation }) => relation === base.relation);
        if (host) host.bases.push(base);
        else marks.push({ relation: base.relation, x, y, bases: [base], isDot: near.length > 0 });
    }

    nameMarks();

    return marks;
}

/** Writes the names next to the marks, on the side where they fit. */
function nameMarks() {
    const half = MARK_SIZE / 2;
    const taken = marks.filter(({ isDot }) => !isDot).map((mark) => ({ mark, box: [mark.x - half, mark.y - half, mark.x + half, mark.y + half] }));

    context.font = font(15);
    for (const mark of marks) {
        const isOwn = mark.relation === 'own';
        if (mark.isDot || (!isOwn && camera.scale < 0.7)) continue;

        const [first, ...others] = mark.bases;
        const count = mark.bases.length;
        const name = !others.length ? first.name
            : isOwn ? t('and_more', { name: first.name, count: others.length })
                : mark.relation === 'ally' ? t('allies_here', { count }) : null;
        if (!name) continue;

        const width = context.measureText(name).width + 14;
        const isFree = (box) => taken.every((other) => other.mark === mark || !overlaps(box, other.box));
        const right = [mark.x + half, mark.y - half, mark.x + half + width, mark.y + half];
        const leftBox = [mark.x - half - width, mark.y - half, mark.x - half, mark.y + half];
        const box = isFree(right) ? right : isFree(leftBox) ? leftBox : isOwn ? right : null;
        if (box) {
            mark.label = { name, width, side: box === right ? 1 : -1 };
            taken.push({ mark, box });
        }
    }
}

/* ---------- painting ---------- */

const glyphs = new Map();

function drawGlyph(name, x, y, size) {
    if (!glyphs.has(name)) glyphs.set(name, [...ICONS[name].matchAll(/ d='([^']+)/g)].map(([, path]) => new Path2D(path)));

    context.save();
    context.translate(x - size / 2, y - size / 2);
    context.scale(size / 24, size / 24);
    context.strokeStyle = '#fff';
    context.lineWidth = 2;
    context.lineCap = 'round';
    context.lineJoin = 'round';
    glyphs.get(name).forEach((path) => context.stroke(path));
    context.restore();
}

function drawBox(x, y, width, height, radius, color) {
    context.beginPath();
    context.roundRect(x, y, width, height, radius);
    context.fillStyle = color;
    context.fill();
}

function write(text, x, y, style, color, halo = null) {
    context.font = style;
    context.textAlign = 'center';
    context.textBaseline = 'middle';
    if (halo) {
        context.strokeStyle = halo;
        context.lineWidth = 3.5;
        context.lineJoin = 'round';
        context.strokeText(text, x, y);
    }
    context.fillStyle = color;
    context.fillText(text, x, y);
}

function drawDot(x, y, radius, color, border = COLORS.dark) {
    context.beginPath();
    context.arc(x, y, radius, 0, 2 * Math.PI);
    context.fillStyle = color;
    context.fill();
    context.lineWidth = 1;
    context.strokeStyle = border;
    context.stroke();
}

/** Squares such as G4, which the dossiers name, and depths of the sea. */
function drawSea() {
    context.strokeStyle = '#17323a2e';
    context.lineWidth = 1;
    context.beginPath();
    for (let x = SQUARE; x < SIZE.width; x += SQUARE) {
        context.moveTo(left(x), 0);
        context.lineTo(left(x), screen.height);
    }
    for (let y = SQUARE; y < SIZE.height; y += SQUARE) {
        context.moveTo(0, top(y));
        context.lineTo(screen.width, top(y));
    }
    context.stroke();

    for (let x = 0; x < SIZE.width; x += SQUARE) {
        for (let y = 0; y < SIZE.height; y += SQUARE) {
            const [labelX, labelY] = [left(x) + 14, top(y) + 13];
            if (isVisible(labelX, labelY)) write(squareAt(x, y), labelX, labelY, font(14), '#17323ab0', '#ffffff40');
        }
    }

    const every = camera.scale < 0.45 ? 2 : 1;
    sheet.depths.forEach(({ x, y, text }, index) => {
        if (index % every === 0 && isVisible(left(x), top(y))) write(text, left(x), top(y), font(13, 500, 'italic'), '#17323a80');
    });
}

function drawCompass() {
    const { compass } = sheet;
    const radius = Math.min(230, compass.room * 0.62) * camera.scale;
    if (radius < 22 || !isVisible(left(compass.x), top(compass.y), radius * 1.3)) return;

    context.save();
    context.translate(left(compass.x), top(compass.y));
    context.globalAlpha = 0.62;
    context.strokeStyle = COLORS.sea;
    context.lineWidth = 1;
    [1, 0.9, 0.55].forEach((share) => {
        context.beginPath();
        context.arc(0, 0, radius * share, 0, 2 * Math.PI);
        context.stroke();
    });
    context.beginPath();
    for (let index = 0; index < 72; index++) {
        const angle = (index * Math.PI) / 36;
        const outer = index % 9 ? 0.95 : 1;
        context.moveTo(Math.cos(angle) * radius * 0.9, Math.sin(angle) * radius * 0.9);
        context.lineTo(Math.cos(angle) * radius * outer, Math.sin(angle) * radius * outer);
    }
    context.stroke();
    for (let index = 0; index < 8; index++) {
        const length = radius * (index % 2 ? 0.52 : 0.84);
        const width = radius * 0.085;
        [[width, COLORS.sea], [-width, '#e9efe6']].forEach(([side, color]) => {
            context.beginPath();
            context.moveTo(0, -length);
            context.lineTo(side, -width);
            context.lineTo(0, 0);
            context.closePath();
            context.fillStyle = color;
            context.fill();
            context.stroke();
        });
        context.rotate(Math.PI / 4);
    }
    write('N', 0, -radius - 11, font(18), COLORS.sea);
    context.restore();
}

const isChosen = ({ region, location }) => region === shown.chosen?.region && location === shown.chosen.location;

/** Way along the coast from the nearest base of the player to the chosen region, or to what is off its coast. */
function drawRoute(region) {
    const from = shown.nearest(region);
    if (!from?.distance) return;

    const count = sheet.points.length;
    const at = (number) => sheet.points[(number - 1 + count) % count];
    const step = (from.region + from.distance - 1) % count === region - 1 ? 1 : -1;
    const stops = [at(from.region), at(from.region).sea];
    for (let index = 1; index < from.distance; index++) {
        const point = at(from.region + index * step);
        if (!point.island && (from.distance < 6 || index % 2 === 0)) stops.push(point.sea);
    }
    stops.push(at(region).sea, at(region));

    context.beginPath();
    context.moveTo(left(stops[0].x), top(stops[0].y));
    stops.slice(1, -1).forEach((stop, index) => {
        const next = stops[index + 2];
        context.quadraticCurveTo(left(stop.x), top(stop.y), left((stop.x + next.x) / 2), top((stop.y + next.y) / 2));
    });
    const offshore = touchable.find(({ relation, bases }) => AT_SEA.includes(relation) && bases.some(isChosen));
    context.lineTo(offshore?.left ?? left(at(region).x), offshore?.top ?? top(at(region).y));
    context.lineCap = 'round';
    context.lineJoin = 'round';
    context.strokeStyle = '#1d1f19cc';
    context.lineWidth = 6;
    context.stroke();
    context.setLineDash([9, 8]);
    context.strokeStyle = '#ffb347';
    context.lineWidth = 3;
    context.stroke();
    context.setLineDash([]);
}

/** Points along the coast, or the numbers of the regions once there is room for them. */
function drawRegions(visibleMarks) {
    const gap = spacing();
    const every = gap >= 15 ? 5 : gap >= 9 ? 10 : 25;

    sheet.points.forEach((point, index) => {
        const region = index + 1;
        const x = left(point.x);
        const y = top(point.y);
        if (!isVisible(x, y)) return;

        const relation = shown.relations.get(region);
        const isMarked = region === shown.chosen?.region || region === hovered?.region;
        const color = isMarked ? COLORS.chosen : relation ? COLORS[relation] : COLORS.light;
        if (gap >= CLOSE) {
            drawBox(x - 14, y - 10, 28, 20, 3, COLORS.dark);
            drawBox(x - 13, y - 9, 26, 18, 2, color);
            write(region, x, y + 1, font(14), relation && !isMarked ? '#fff' : COLORS.ink);
            if (shown.absent.has(region)) {
                drawBox(x + 7, y - 16, 13, 13, 6, COLORS.dark);
                write('i', x + 13.5, y - 9, font(12), COLORS.absent);
            }
            return;
        }

        drawDot(x, y, isMarked ? 6 : relation ? limit(gap / 3, 3, 5) : limit(gap / 5, 1.5, 3.4), color);
        if (shown.absent.has(region) && gap >= 9) drawDot(x, y, 1.6, COLORS.absent, COLORS.absent);
        if (region !== 1 && region % every) return;

        const labelX = x + point.inland.x * 14;
        const labelY = y + point.inland.y * 14;
        const isCovered = visibleMarks.some(({ box }) => overlaps(box, [labelX - 12, labelY - 7, labelX + 12, labelY + 7]));
        if (!isCovered) write(region, labelX, labelY, font(14), '#fffbe9', '#1d1f19d0');
    });
}

/** Joins what is at sea or inland with its region. */
function drawMooring({ relation, bases, left: x, top: y }) {
    if (![...AT_SEA, 'installation'].includes(relation) || bases.length > 1) return;

    const point = sheet.points[bases[0].region - 1];
    context.beginPath();
    context.moveTo(left(point.x), top(point.y));
    context.lineTo(x, y);
    context.strokeStyle = '#1d1f1990';
    context.lineWidth = 1.5;
    context.stroke();
}

/** Installations have their own icons, unless there are several kinds together. */
const iconOf = (relation, bases) => (bases.every(({ type }) => type && type === bases[0].type) ? INSTALLATION_ICONS[bases[0].type] : MARK_ICONS[relation]);

/** The level of a platform, as five lights at the bottom of its mark. */
function drawLevel(level, x, y) {
    const half = MARK_SIZE / 2;
    context.beginPath();
    context.roundRect(x - half, y + half - 9, MARK_SIZE, 9, [0, 0, 3, 3]);
    context.fillStyle = '#14150f';
    context.fill();
    for (let light = 0; light < 5; light++) {
        context.fillStyle = light < level ? '#ffb347' : '#55564b';
        context.fillRect(x - 11.5 + light * 4.8, y + half - 6.5, 3.8, 4);
    }
}

function drawMark({ relation, bases, label, isDot, left: x, top: y }) {
    if (isDot) {
        drawDot(x, y, 4.5, COLORS[relation], '#fffbe9');
        return;
    }

    const half = MARK_SIZE / 2;
    context.shadowColor = '#0009';
    context.shadowBlur = 5;
    context.shadowOffsetY = 2;
    drawBox(x - half - 1, y - half - 1, MARK_SIZE + 2, MARK_SIZE + 2, 4, COLORS.dark);
    context.shadowColor = 'transparent';
    if (label) {
        const start = label.side > 0 ? x + half : x - half - label.width;
        drawBox(start - 1, y - half - 1, label.width + 2, MARK_SIZE + 2, 4, '#1d1f19f2');
        write(label.name, start + label.width / 2, y + 1, font(15), COLORS.light);
    }
    drawBox(x - half, y - half, MARK_SIZE, MARK_SIZE, 3, COLORS[relation]);
    const { level } = bases[0];
    drawGlyph(iconOf(relation, bases), x, level ? y - 4 : y, level ? 18 : 20);
    if (level) drawLevel(level, x, y);
    const isMarked = bases.some(isChosen);
    if (isMarked || hovered?.bases === bases) {
        context.beginPath();
        context.roundRect(x - half - 3, y - half - 3, MARK_SIZE + 6, MARK_SIZE + 6, 6);
        context.strokeStyle = isMarked ? '#ffb347' : '#fff';
        context.lineWidth = 3;
        context.stroke();
    }
    if (bases.length > 1) {
        const width = bases.length > 9 ? 21 : 17;
        drawBox(x + half - width + 7, y - half - 9, width, 17, 8, COLORS.light);
        write(bases.length, x + half - width / 2 + 7, y - half, font(13), COLORS.ink);
    }
}

function paint() {
    if (!sheet || !screen.width || !canvas.isConnected) return;

    keepInside();
    const { scale } = camera;
    context.setTransform(screen.ratio, 0, 0, screen.ratio, 0, 0);
    context.imageSmoothingQuality = 'high';
    context.drawImage(sheet.image, left(0), top(0), SIZE.width * scale, SIZE.height * scale);
    drawSea();
    drawCompass();

    context.save();
    context.translate(left(0), top(0));
    context.scale(scale, scale);
    context.lineWidth = 1.6 / scale;
    context.strokeStyle = '#2b2f22c8';
    context.stroke(sheet.outline);
    context.restore();

    touchable = gatherMarks().map((mark) => {
        const x = mark.x + left(0);
        const y = mark.y + top(0);
        const { width = 0, side = 1 } = mark.label ?? {};
        const half = mark.isDot ? 6 : MARK_SIZE / 2;

        return { ...mark, left: x, top: y, box: [x - half - (side < 0 ? width : 0), y - half, x + half + (side > 0 ? width : 0), y + half] };
    }).filter((mark) => isVisible(mark.left, mark.top, 160));

    if (shown.chosen) drawRoute(shown.chosen.region);
    touchable.forEach(drawMooring);
    drawRegions(touchable);
    [...touchable].reverse().forEach(drawMark);
}

/* ---------- what the player touches ---------- */

const nearestOf = (list, distance, reach) => list.reduce((best, item) => {
    const length = distance(item);
    return length < best.length ? { item, length } : best;
}, { item: null, length: reach }).item;

const markAt = (x, y, slack = 0) => nearestOf(
    touchable.filter(({ box }) => overlaps(box, [x - slack, y - slack, x + slack, y + slack])),
    (mark) => Math.hypot(mark.left - x, mark.top - y),
    Infinity,
);

const regionAt = (x, y, reach) => {
    const point = nearestOf(sheet.points, (item) => Math.hypot(left(item.x) - x, top(item.y) - y), reach);
    return point ? sheet.points.indexOf(point) + 1 : null;
};

/** Enlarges a group until its bases come apart. */
function openGroup(bases) {
    const points = bases.map(({ region }) => sheet.points[region - 1]);
    const [xs, ys] = [points.map(({ x }) => x), points.map(({ y }) => y)];
    const [minX, maxX, minY, maxY] = [Math.min(...xs), Math.max(...xs), Math.min(...ys), Math.max(...ys)];
    const fitting = Math.min((screen.width * 0.6) / (maxX - minX + 60), (screen.height * 0.5) / (maxY - minY + 60));
    flyTo((minX + maxX) / 2, (minY + maxY) / 2, Math.max(camera.scale * 1.7, fitting));
}

function tap(x, y) {
    const mark = markAt(x, y, 6);
    if (mark) {
        const isTogether = mark.bases.every(({ region }) => region === mark.bases[0].region);
        if (mark.bases.length === 1) handlers.base(mark.bases[0]);
        else if (isTogether) handlers.region(mark.bases[0].region);
        else if (camera.scale < MAX_SCALE * 0.97) openGroup(mark.bases);
        else handlers.region(regionAt(x, y, Infinity));
        return;
    }

    const isLegible = spacing() >= 13;
    const region = regionAt(x, y, isLegible ? 24 : 60);
    if (!region) handlers.nothing();
    else if (isLegible) handlers.region(region);
    else {
        const point = sheet.points[region - 1];
        flyTo(point.x, point.y, Math.max(camera.scale * 1.8, 38 / sheet.step));
    }
}

function hover(x, y) {
    const mark = markAt(x, y);
    const region = mark ? null : regionAt(x, y, 16);
    const isNew = mark ? hovered?.bases !== mark.bases : hovered?.region !== region;
    canvas.classList.toggle('on', Boolean(mark || region));
    if (isNew) {
        hovered = mark ? { bases: mark.bases } : region ? { region } : null;
        tip.hidden = !hovered;
        if (hovered) tip.innerHTML = handlers.describe(hovered);
        repaint();
    }
    if (hovered) {
        tip.style.left = `${Math.min(x + 16, screen.width - tip.offsetWidth - 8)}px`;
        tip.style.top = `${Math.min(y + 16, screen.height - tip.offsetHeight - 8)}px`;
    }
}

function leave() {
    tip.hidden = true;
    if (hovered) {
        hovered = null;
        repaint();
    }
}

const fingers = new Map();
let travelled = 0;
let speed = { x: 0, y: 0 };
let lastMove = 0;

const placeOf = ({ clientX, clientY }) => {
    const box = canvas.getBoundingClientRect();
    return { x: clientX - box.left, y: clientY - box.top };
};

const pinch = () => {
    const [a, b] = [...fingers.values()];
    return { length: Math.max(1, Math.hypot(a.x - b.x, a.y - b.y)), x: (a.x + b.x) / 2, y: (a.y + b.y) / 2 };
};

function shift(dx, dy) {
    camera.x -= dx / camera.scale;
    camera.y -= dy / camera.scale;
    keepInside();
    repaint();
}

/** The chart keeps moving for a moment after a quick drag. */
function glide() {
    let previous = performance.now();
    const move = (moment) => {
        const time = Math.max(0, moment - previous);
        previous = moment;
        shift(speed.x * time, speed.y * time);
        const slower = 0.94 ** (time / 16);
        speed = { x: speed.x * slower, y: speed.y * slower };
        if (Math.hypot(speed.x, speed.y) > 0.02) flight = requestAnimationFrame(move);
    };
    flight = requestAnimationFrame(move);
}

canvas.addEventListener('pointerdown', (event) => {
    if (!sheet || (event.pointerType === 'mouse' && event.button !== 0)) return;

    cancelAnimationFrame(flight);
    leave();
    canvas.setPointerCapture(event.pointerId);
    if (!fingers.size) {
        travelled = 0;
        speed = { x: 0, y: 0 };
    }
    fingers.set(event.pointerId, placeOf(event));
    if (fingers.size > 1) travelled = Infinity;
});

canvas.addEventListener('pointermove', (event) => {
    if (!sheet) return;

    const place = placeOf(event);
    const before = fingers.get(event.pointerId);
    if (!before) {
        if (event.pointerType === 'mouse') hover(place.x, place.y);
        return;
    }

    if (fingers.size > 1) {
        const old = pinch();
        fingers.set(event.pointerId, place);
        const current = pinch();
        shift(current.x - old.x, current.y - old.y);
        scaleAt(current.length / old.length, current.x, current.y);
        return;
    }

    const [dx, dy] = [place.x - before.x, place.y - before.y];
    travelled += Math.hypot(dx, dy);
    fingers.set(event.pointerId, place);
    if (travelled < 7) return;

    const time = Math.max(1, event.timeStamp - lastMove);
    lastMove = event.timeStamp;
    speed = { x: (speed.x + dx / time) / 2, y: (speed.y + dy / time) / 2 };
    canvas.classList.add('drag');
    shift(dx, dy);
});

const lift = (event) => {
    if (!fingers.delete(event.pointerId) || fingers.size) return;

    canvas.classList.remove('drag');
    if (event.type === 'pointerup' && travelled < 7) {
        const { x, y } = placeOf(event);
        tap(x, y);
    } else if (Number.isFinite(travelled) && event.timeStamp - lastMove < 60 && Math.hypot(speed.x, speed.y) > 0.15 && !reducedMotion.matches) {
        glide();
    }
};
canvas.addEventListener('pointerup', lift);
canvas.addEventListener('pointercancel', lift);
canvas.addEventListener('pointerleave', leave);

canvas.addEventListener('wheel', (event) => {
    event.preventDefault();
    if (!sheet) return;

    cancelAnimationFrame(flight);
    leave();
    const { x, y } = placeOf(event);
    const amount = limit(event.deltaY * (event.deltaMode ? 30 : 1), -120, 120);
    scaleAt(Math.exp(-amount * (event.ctrlKey ? 0.01 : 0.0022)), x, y);
}, { passive: false });

canvas.addEventListener('keydown', (event) => {
    const directions = { ArrowLeft: [90, 0], ArrowRight: [-90, 0], ArrowUp: [0, 90], ArrowDown: [0, -90] };
    if (!sheet || event.ctrlKey || event.metaKey || event.altKey) return;
    if (directions[event.key]) shift(...directions[event.key]);
    else if (event.key === '+') zoom(1.4);
    else if (event.key === '-') zoom(1 / 1.4);
    else return;

    event.preventDefault();
});

/* ---------- for the screen ---------- */

export const squareAt = (x, y) => `${String.fromCharCode(65 + Math.floor(x / SQUARE))}${Math.floor(y / SQUARE) + 1}`;

/** What the chart knows about a region: its square and whether it is an island. */
export const aboutRegion = (region) => {
    const { x, y, island } = sheet.points[region - 1];
    return { square: squareAt(x, y), island };
};

/** Shows a continent. A new one opens on the given region, or whole if there is none. */
export function showChart(chart, focus) {
    if (sheet === chart) return;

    cancelAnimationFrame(flight);
    leave();
    sheet = chart;
    marksKey = null;
    camera.scale = 0;
    Object.assign(covered, coveredNow());
    resize();
    const start = toScale(screen.width < 760 ? 0.5 : 0);
    const point = focus && start > minScale() * 1.01 ? sheet.points[focus - 1] : { x: SIZE.width / 2, y: SIZE.height / 2 };
    Object.assign(camera, { x: point.x, y: point.y, scale: start });
    repaint();
}

/**
 * Marks bases on the chart, what there is off the coast, and the installations.
 *
 * @param {{bases: Array, nearest: function(number), chosen: ?{region: number, location: ?number}}} what
 */
export function markChart(what) {
    const relations = new Map();
    what.bases.filter(({ relation }) => ['own', 'ally', 'neutral'].includes(relation)).forEach(({ region, relation }) => {
        const known = relations.get(region);
        if (relation === 'own' || !known || (relation === 'ally' && known === 'neutral')) relations.set(region, relation);
    });
    // Regions where somebody has been away for long enough to be looted without much danger.
    const absent = new Set(what.bases.filter(({ absence }) => ['inactive', 'long_inactive'].includes(absence)).map(({ region }) => region));
    shown = { ...what, relations, absent };
    marksKey = null;
    repaint();
}

function resize() {
    const { clientWidth, clientHeight } = canvas;
    if (!clientWidth || !clientHeight) return;

    Object.assign(screen, { width: clientWidth, height: clientHeight, ratio: Math.min(2, window.devicePixelRatio || 1) });
    canvas.width = Math.round(clientWidth * screen.ratio);
    canvas.height = Math.round(clientHeight * screen.ratio);
    paint();
}

new ResizeObserver(resize).observe(canvas);
document.fonts.addEventListener('loadingdone', () => {
    marksKey = null;
    repaint();
});

/** Puts the canvas into the page. It is always the same one, so that the player keeps the place. */
export function mountChart(host, callbacks) {
    handlers = callbacks;
    canvas.tabIndex = 0;
    canvas.setAttribute('role', 'application');
    canvas.setAttribute('aria-label', t('chart'));
    host.append(canvas, tip);
    resize();
}
