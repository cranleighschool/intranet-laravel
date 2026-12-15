/**
 * Records a click on an intranet tile without getting in the way of the link itself:
 * the href stays the real destination (so copy-link and open-in-new-tab work), and the
 * beacon is delivered even as the browser navigates away.
 */
function recordClick(event) {
    const tile = event.target.closest('[data-click-url]');

    if (!tile || (event.type === 'auxclick' && event.button !== 1)) {
        return;
    }

    const body = new FormData();
    body.append('audience', tile.dataset.audience ?? '');

    navigator.sendBeacon(tile.dataset.clickUrl, body);
}

document.addEventListener('click', recordClick);
document.addEventListener('auxclick', recordClick);
