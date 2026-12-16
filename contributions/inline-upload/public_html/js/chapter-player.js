(function () {
    'use strict';
    var box = document.getElementById('chapter-player');
    if (!box) return;
    var player = box.querySelector('audio');
    if (!player.canPlayType || !player.canPlayType('audio/mpeg')) return;
    var links = Array.prototype.filter.call(document.querySelectorAll('.chapter-download .play-btn'), function (a) {
        return a.getAttribute('href') && /^https?:$/.test(a.protocol);
    });
    var current = -1;
    function failed() {
        box.querySelector('p').textContent = 'Playback unavailable. Open the chapter title for the MP3.';
    }
    function play(index) {
        if (!links[index]) return;
        box.hidden = false;
        if (index !== current) {
            current = index;
            player.src = links[index].href;
        }
        var title = links[index].closest('tr').querySelector('.chapter-name');
        box.querySelector('p').textContent = title ? title.textContent : 'Chapter ' + (index + 1);
        box.querySelector('.previous').disabled = index === 0;
        box.querySelector('.next').disabled = index === links.length - 1;
        var result = player.play();
        if (result) result.catch(function (err) {
            if (err.name !== 'AbortError' && current === index) failed();
        });
    }
    links.forEach(function (link, index) {
        link.addEventListener('click', function (event) {
            if (event.button || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
            event.preventDefault();
            if (index === current && !player.paused) player.pause();
            else play(index);
        });
    });
    box.querySelector('.previous').onclick = function () { play(current - 1); };
    box.querySelector('.next').onclick = player.onended = function () { play(current + 1); };
}());
