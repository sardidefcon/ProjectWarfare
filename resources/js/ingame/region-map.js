/**
 * Illustrated map of the region above the list of locations. The server decides what each
 * location looks like (see RegionMapService); this file draws it and handles the scrolling.
 *
 * The landscape is two halves side by side, one visible at a time.
 */
var regionMap = (function ($) {
  // Flag of each relation: its colour and a symbol, so that it doesn't depend on colour alone.
  const FLAGS = {
    own: ['#4f8f3a', '<path d="M18 5l1.9 3.9 4.3.6-3.1 3 .7 4.3L18 14.8l-3.8 2 .7-4.3-3.1-3 4.3-.6z" fill="#fff"/>'],
    ally: ['#2f6fb5', '<path d="M18 5l5.5 2v4c0 3.2-2.3 5.2-5.5 6.5-3.2-1.3-5.5-3.3-5.5-6.5V7z" fill="#fff"/>'],
    neutral: ['#777b72', '<circle cx="18" cy="11" r="4.5" fill="none" stroke="#fff" stroke-width="2.5"/>']
  };
  const BEACON = '<svg class="regionBeacon" viewBox="0 0 20 20" aria-hidden="true"><circle cx="10" cy="10" r="8" fill="none" stroke="#f0c75e" stroke-width="2"/><circle cx="10" cy="10" r="3.5" fill="#f0c75e"/></svg>';

  let region = null;
  let shownRegion = null;
  let drag = null;
  let moved = false;

  function flag(relation) {
    const [colour, symbol] = FLAGS[relation];
    return `<svg class="regionFlag" viewBox="0 0 34 36" aria-hidden="true"><path d="M4 2v34" stroke="#e8e2cc" stroke-width="2.5"/><path d="M5 3h26l-4 8 4 8H5z" fill="${colour}" stroke="#0d0f0a"/>${symbol}</svg>`;
  }

  function escape(text) {
    return $('<div>').text(text).html().replace(/"/g, '&quot;');
  }

  function rowOf(location) {
    return region.galaxyContent.find(row => row.position === location.position);
  }

  function baseOf(row) {
    return row.planets.find(planet => planet.planetType === 1);
  }

  function viewport() {
    return document.getElementById('regionMapView');
  }

  function showHalf(half, instant) {
    const view = viewport();
    const calm = instant || window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    view.scrollTo({left: half * view.clientWidth, behavior: calm ? 'auto' : 'smooth'});
  }

  function updateArrows() {
    const view = viewport();
    $('#regionMapWest').prop('hidden', view.scrollLeft < 8);
    $('#regionMapEast').prop('hidden', view.scrollLeft > view.scrollWidth - view.clientWidth - 8);
  }

  // Details of a location with the same missions as in the list, so that it can be used from the map.
  function openCard(plot) {
    const location = region.map.locations.find(candidate => candidate.position === Number(plot.dataset.position));
    const row = rowOf(location);
    const base = baseOf(row);
    let links = '';

    if (location.relation) {
      links = getPlanetOrMoonTooltipLinks(base, row, region);
    } else {
      const mission = (row.availableMissions || []).find(available => available.missionType === 7);
      if (mission) {
        links = mission.link === '#' ? `<li>${mission.description}</li>` : `<li><a href="${mission.link}">${mission.description}</a></li>`;
      }
    }

    $('#regionMapDetails').html(`
        <h3>${escape(base ? base.planetName : location.stageName)}</h3>
        <p>[${row.galaxy}:${row.system}:${row.position}]${location.relation ? `<br>${escape(location.owner)} · ${escape(location.relationName)}<br>${escape(location.stageName)}` : ''}</p>
        <ul>${links}</ul>`);

    // On the side away from the base, so that it stays in sight.
    const view = viewport();
    const centre = plot.offsetLeft + plot.offsetWidth / 2 - view.scrollLeft;
    $('#regionMapCard').toggleClass('left', centre > view.clientWidth / 2).prop('hidden', false);
    $('.regionPlot').removeClass('selected');
    plot.classList.add('selected');
  }

  function closeCard() {
    $('#regionMapCard').prop('hidden', true);
    $('.regionPlot').removeClass('selected');
  }

  function render(systemData) {
    const map = systemData.map;
    const coordinates = systemData.galaxy + ':' + systemData.system;
    let artwork = map.landscape.map((src, half) => `<img class="regionLandscape" src="${src}" alt="" style="left:${half * 50}%">`).join('');
    let plots = '';
    let home = null;

    region = systemData;
    closeCard();

    for (const location of map.locations) {
      const base = baseOf(rowOf(location));
      const name = base ? base.planetName : location.stageName;
      // Own bases show the name of the base, the others that of their player.
      const label = location.relation && location.relation !== 'own' ? location.owner : name;
      const isCurrent = base && base.planetId === systemData.currentPlanetId;

      if (isCurrent || (home === null && location.relation === 'own')) {
        home = location;
      }

      // Bases further down are closer, so they cover the ones behind.
      const depth = Math.round(location.area.top);
      for (const piece of location.pieces) {
        artwork += `<img src="${piece.src}" alt="" style="left:${piece.left}%;top:${piece.top}%;width:${piece.width}%;z-index:${depth}">`;
      }

      const description = [location.position, name, location.relation ? location.owner : '', location.relationName, location.relation ? location.stageName : ''].filter(Boolean).join(', ');
      plots += `
        <button type="button" class="regionPlot" data-position="${location.position}" aria-label="${escape(description)}" style="left:${location.area.left}%;top:${location.area.top}%;width:${location.area.width}%;height:${location.area.height}%"></button>
        <div class="regionLabel${isCurrent ? ' current' : ''}" style="left:${location.label.left}%;top:${location.label.top}%" aria-hidden="true">
            ${location.relation ? flag(location.relation) : base ? '' : BEACON}<span>${escape(label)}</span>
        </div>`;
    }

    $('#regionMapCanvas').html(artwork + plots);

    // Open a new region on the half with the player's base; keep the place when it only refreshes.
    if (coordinates !== shownRegion) {
      shownRegion = coordinates;
      showHalf(home && home.area.left >= 50 ? 1 : 0, true);
    }
    updateArrows();
  }

  function init() {
    const view = viewport();
    $('#regionMapWest').on('click', () => { closeCard(); showHalf(0); });
    $('#regionMapEast').on('click', () => { closeCard(); showHalf(1); });
    view.addEventListener('scroll', updateArrows, {passive: true});

    $('#regionMapCanvas').on('click', function (event) {
      const plot = event.target.closest('.regionPlot');
      if (moved) {
        return;
      }
      if (plot) {
        openCard(plot);
      } else {
        closeCard();
      }
    });
    $('#regionMapClose').on('click', closeCard);
    $('#regionMap').on('keydown', event => {
      if (event.key === 'Escape') {
        closeCard();
      }
    });

    // Moving through the map with Tab shows the half of the focused location.
    $('#regionMapCanvas').on('focusin', '.regionPlot', function () {
      if (this.matches(':focus-visible')) {
        showHalf(this.offsetLeft >= view.clientWidth ? 1 : 0, true);
      }
    });

    // Touch screens scroll on their own; the mouse needs help to drag.
    view.addEventListener('pointerdown', event => {
      moved = false;
      if (event.pointerType === 'mouse' && event.button === 0) {
        drag = {x: event.clientX, scroll: view.scrollLeft};
        event.preventDefault();
      }
    });
    window.addEventListener('pointermove', event => {
      if (!drag) {
        return;
      }
      if (!moved && Math.abs(event.clientX - drag.x) > 5) {
        moved = true;
        closeCard();
        view.classList.add('dragging');
      }
      if (moved) {
        view.scrollLeft = drag.scroll - (event.clientX - drag.x);
      }
    });
    const drop = event => {
      if (drag && moved) {
        const distance = event.clientX - drag.x;
        const from = drag.scroll > view.clientWidth / 2 ? 1 : 0;
        // A short drag goes back to the same half.
        showHalf(Math.abs(distance) > view.clientWidth * 0.12 ? (distance < 0 ? 1 : 0) : from);
      }
      drag = null;
      // The click that ends a drag comes right after this and must not open a base.
      setTimeout(() => moved = false);
      view.classList.remove('dragging');
    };
    window.addEventListener('pointerup', drop);
    window.addEventListener('pointercancel', drop);
  }

  return {init: init, render: render};
})(jQuery);
