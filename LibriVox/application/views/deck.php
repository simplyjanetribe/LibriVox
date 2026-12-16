<section class="deck" aria-label="Audio player" hidden>
<audio preload="none"></audio>
<div class="playing"><a id="playingBook"></a><strong id="now" aria-live="polite"></strong><small id="position"></small></div>
<div class="transport">
<button type="button" id="previous" aria-label="Previous chapter">|◀</button>
<button type="button" id="toggle" aria-label="Play">▶</button>
<button type="button" id="nextTrack" aria-label="Next chapter">▶|</button>
</div>
<div class="timeline"><span id="elapsed">0:00</span><input id="seek" aria-label="Playback position" type="range" min="0" max="1" step="0.1" value="0"><span id="duration">–:––</span></div>
<details class="sound"><summary aria-label="Volume and playback speed">⚙</summary><div>
<label>Volume <input id="volume" type="range" min="0" max="1" step="0.01" value="1"></label>
<label>Speed <select id="speed"><option>0.75</option><option selected>1</option><option>1.25</option><option>1.5</option><option>1.75</option><option>2</option></select></label>
</div></details>
<button type="button" id="dismiss" aria-label="Close player">×</button>
</section>
