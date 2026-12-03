<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Custom Player</title>
<style>
  :root{
    --accent:#7c5cff;
    --accent2:#ff5c8a;
    --bg:#0b0b12;
    --panel:#14141f;
    --text:#f2f2f7;
    --muted:#8a8a9a;
  }
  *{box-sizing:border-box;}
  html,body{
    margin:0;padding:0;height:100%;
    background:radial-gradient(circle at 20% 20%, #1a1330 0%, #0b0b12 60%);
    font-family:'Segoe UI',system-ui,-apple-system,sans-serif;
    color:var(--text);
    display:flex;align-items:center;justify-content:center;
  }
  .stage{
    width:min(92vw,960px);
  }
  .player-card{
    background:var(--panel);
    border-radius:20px;
    padding:14px;
    box-shadow:0 20px 60px rgba(0,0,0,.55), 0 0 0 1px rgba(255,255,255,.04);
  }
  .player-wrap{
    position:relative;
    width:100%;
    aspect-ratio:16/9;
    border-radius:14px;
    overflow:hidden;
    background:#000;
    isolation:isolate;
  }
  #yt-frame-holder, #yt-frame-holder iframe{
    position:absolute;inset:0;
    width:100%;height:100%;
    border:0;
  }
  /* Mask the corner watermark YouTube may draw (bottom-right) without blocking video */
  .corner-mask{
    position:absolute;
    right:0; bottom:0;
    width:76px; height:44px;
    background:transparent;
    z-index:5;
    cursor:pointer;
  }
  /* Click-catcher over the entire video so native YT UI never receives clicks;
     our own controls handle every interaction. */
  .click-shield{
    position:absolute; inset:0;
    z-index:4;
    background:transparent;
  }
  .gradient-overlay{
    position:absolute; left:0; right:0; bottom:0;
    height:120px;
    background:linear-gradient(to top, rgba(0,0,0,.85), rgba(0,0,0,0));
    z-index:6;
    pointer-events:none;
    opacity:0;
    transition:opacity .25s ease;
  }
  .player-wrap.show-ui .gradient-overlay{opacity:1;}

  .center-play{
    position:absolute; inset:0;
    z-index:7;
    display:flex; align-items:center; justify-content:center;
    background:rgba(0,0,0,.35);
    cursor:pointer;
    transition:opacity .2s ease;
  }
  .center-play.hidden{opacity:0; pointer-events:none;}
  .center-play svg{
    width:78px;height:78px;
    filter:drop-shadow(0 6px 20px rgba(0,0,0,.5));
  }
  .center-play circle{fill:rgba(255,255,255,.12); stroke:rgba(255,255,255,.5); stroke-width:1.5;}
  .center-play path{fill:#fff;}

  .controls{
    position:absolute; left:0; right:0; bottom:0;
    z-index:8;
    padding:10px 16px 14px;
    display:flex; flex-direction:column; gap:8px;
    opacity:0; transform:translateY(6px);
    transition:opacity .25s ease, transform .25s ease;
    pointer-events:none;
  }
  .player-wrap.show-ui .controls{
    opacity:1; transform:translateY(0);
    pointer-events:auto;
  }

  .progress-row{
    display:flex; align-items:center; gap:10px;
  }
  .time{
    font-size:12px; color:var(--muted); min-width:42px; text-align:center;
    font-variant-numeric:tabular-nums;
  }
  .progress-bar{
    flex:1;
    position:relative;
    height:6px;
    background:rgba(255,255,255,.18);
    border-radius:4px;
    cursor:pointer;
  }
  .progress-buffered{
    position:absolute; left:0; top:0; bottom:0;
    background:rgba(255,255,255,.28);
    border-radius:4px;
    width:0%;
  }
  .progress-filled{
    position:absolute; left:0; top:0; bottom:0;
    background:linear-gradient(90deg,var(--accent),var(--accent2));
    border-radius:4px;
    width:0%;
  }
  .progress-handle{
    position:absolute; top:50%;
    width:14px; height:14px;
    background:#fff;
    border-radius:50%;
    transform:translate(-50%,-50%);
    left:0%;
    box-shadow:0 2px 6px rgba(0,0,0,.4);
  }

  .buttons-row{
    display:flex; align-items:center; gap:14px;
  }
  .btn{
    background:none; border:none; cursor:pointer;
    color:var(--text);
    display:flex; align-items:center; justify-content:center;
    padding:6px;
    border-radius:8px;
    transition:background .15s ease, transform .1s ease;
  }
  .btn:hover{background:rgba(255,255,255,.1);}
  .btn:active{transform:scale(.92);}
  .btn svg{width:20px;height:20px; fill:var(--text);}

  .volume-wrap{
    display:flex; align-items:center; gap:6px;
  }
  .volume-slider{
    width:70px; height:4px;
    background:rgba(255,255,255,.2);
    border-radius:3px;
    position:relative;
    cursor:pointer;
  }
  .volume-fill{
    position:absolute; left:0; top:0; bottom:0;
    background:#fff;
    border-radius:3px;
    width:100%;
  }

  .spacer{flex:1;}

  .title-bar{
    font-size:14px;
    font-weight:600;
    color:var(--text);
    letter-spacing:.2px;
  }
  .title-bar span{
    display:block;
    font-size:11px;
    font-weight:400;
    color:var(--muted);
    margin-top:2px;
  }

  .header{
    display:flex; align-items:center; justify-content:space-between;
    padding:4px 6px 12px;
  }
  .brand{
    display:flex; align-items:center; gap:8px;
    font-weight:700; letter-spacing:.5px;
    font-size:13px;
    color:var(--muted);
  }
  .brand .dot{
    width:8px;height:8px;border-radius:50%;
    background:linear-gradient(135deg,var(--accent),var(--accent2));
  }

  .speed-select{
    background:rgba(255,255,255,.08);
    color:var(--text);
    border:1px solid rgba(255,255,255,.12);
    border-radius:6px;
    font-size:12px;
    padding:4px 6px;
    cursor:pointer;
  }
</style>
</head>
<body>

<div class="stage">
  <div class="player-card">
    <div class="header">
      <div class="brand"><span class="dot"></span>MY PLAYER</div>
      <div class="title-bar" style="text-align:right;">
        Now Playing
        <span id="video-title-sub">Loading…</span>
      </div>
    </div>

    <div class="player-wrap" id="playerWrap">
      <div id="yt-frame-holder"></div>

      <!-- shields native YouTube UI from receiving clicks -->
      <div class="click-shield" id="clickShield"></div>
      <!-- masks bottom-right watermark area -->
      <div class="corner-mask" id="cornerMask"></div>

      <div class="gradient-overlay"></div>

      <div class="center-play" id="centerPlay">
        <svg viewBox="0 0 100 100">
          <circle cx="50" cy="50" r="46"></circle>
          <path d="M40 32 L70 50 L40 68 Z"></path>
        </svg>
      </div>

      <div class="controls" id="controls">
        <div class="progress-row">
          <span class="time" id="curTime">0:00</span>
          <div class="progress-bar" id="progressBar">
            <div class="progress-buffered" id="progressBuffered"></div>
            <div class="progress-filled" id="progressFilled"></div>
            <div class="progress-handle" id="progressHandle"></div>
          </div>
          <span class="time" id="durTime">0:00</span>
        </div>

        <div class="buttons-row">
          <button class="btn" id="playPauseBtn" title="Play/Pause"></button>
          <button class="btn" id="muteBtn" title="Mute/Unmute"></button>
          <div class="volume-wrap">
            <div class="volume-slider" id="volumeSlider">
              <div class="volume-fill" id="volumeFill"></div>
            </div>
          </div>

          <div class="spacer"></div>

          <select class="speed-select" id="speedSelect">
            <option value="0.5">0.5x</option>
            <option value="0.75">0.75x</option>
            <option value="1" selected>1x</option>
            <option value="1.25">1.25x</option>
            <option value="1.5">1.5x</option>
            <option value="2">2x</option>
          </select>

          <button class="btn" id="fullscreenBtn" title="Fullscreen"></button>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
const VIDEO_ID = "W2j0jJGgEvA";

/* ---------- Icons ---------- */
const ICONS = {
  play: '<svg viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>',
  pause: '<svg viewBox="0 0 24 24"><path d="M6 5h4v14H6zM14 5h4v14h-4z"/></svg>',
  volHigh: '<svg viewBox="0 0 24 24"><path d="M3 10v4h4l5 5V5L7 10H3zm13.5 2A4.5 4.5 0 0 0 14 7.97v8.05A4.5 4.5 0 0 0 16.5 12zM14 3.23v2.06A7 7 0 0 1 19 12a7 7 0 0 1-5 6.71v2.06A9 9 0 0 0 21 12a9 9 0 0 0-7-8.77z"/></svg>',
  volMute: '<svg viewBox="0 0 24 24"><path d="M16.5 12A4.5 4.5 0 0 0 14 7.97v2.21l2.45 2.45c.03-.2.05-.42.05-.63zm2.5 0a7 7 0 0 1-1.03 3.66l1.46 1.46A8.94 8.94 0 0 0 21 12a9 9 0 0 0-7-8.77v2.06A7 7 0 0 1 19 12zM4.27 3 3 4.27 7.73 9H3v6h4l5 5v-6.73l4.25 4.25A4.5 4.5 0 0 1 14 16.5v2.06c1.44-.25 2.7-1 3.6-2.09l1.7 1.7 1.27-1.27L4.27 3zM14 5v3.18l2 2V5z"/></svg>',
  expand: '<svg viewBox="0 0 24 24"><path d="M7 14H5v5h5v-2H7v-3zm-2-4h2V7h3V5H5v5zm12 7h-3v2h5v-5h-2v3zM14 5v2h3v3h2V5h-5z"/></svg>',
  collapse: '<svg viewBox="0 0 24 24"><path d="M5 16h3v3h2v-5H5v2zm3-8H5v2h5V5H8v3zm6 11h2v-3h3v-2h-5v5zm2-11V5h-2v5h5V8h-3z"/></svg>'
};

let player;
let isPlaying = false;
let isMuted = false;
let duration = 0;
let seeking = false;

function fmt(s){
  s = Math.floor(s || 0);
  const m = Math.floor(s/60);
  const sec = s % 60;
  return m + ":" + (sec < 10 ? "0" : "") + sec;
}

/* ---------- Load YT IFrame API ---------- */
const tag = document.createElement('script');
tag.src = "https://www.youtube.com/iframe_api";
document.head.appendChild(tag);

function onYouTubeIframeAPIReady(){
  player = new YT.Player('yt-frame-holder', {
    videoId: VIDEO_ID,
    playerVars: {
      controls: 0,        // hide native controls (also removes native share/logo popup UI)
      modestbranding: 1,  // reduce YouTube branding
      rel: 0,              // don't show related videos from other channels
      showinfo: 0,
      iv_load_policy: 3,  // hide annotations
      disablekb: 1,        // we handle keyboard ourselves if wanted
      fs: 0,                // hide native fullscreen button (we use our own)
      playsinline: 1,
      origin: window.location.origin
    },
    events: {
      onReady: onPlayerReady,
      onStateChange: onPlayerStateChange
    }
  });
}

function onPlayerReady(e){
  duration = player.getDuration();
  document.getElementById('durTime').textContent = fmt(duration);
  document.getElementById('video-title-sub').textContent = player.getVideoData().title || "Custom Player";
  player.setVolume(100);
  updateVolumeUI();
  requestAnimationFrame(tick);
}

function onPlayerStateChange(e){
  isPlaying = (e.data === YT.PlayerState.PLAYING);
  updatePlayPauseIcon();
  document.getElementById('centerPlay').classList.toggle('hidden', isPlaying);
  if(e.data === YT.PlayerState.CUED || e.data === YT.PlayerState.PLAYING){
    duration = player.getDuration();
    document.getElementById('durTime').textContent = fmt(duration);
  }
}

function tick(){
  if(player && player.getCurrentTime && !seeking){
    const cur = player.getCurrentTime();
    const dur = player.getDuration() || duration;
    const pct = dur ? (cur/dur)*100 : 0;
    document.getElementById('progressFilled').style.width = pct + "%";
    document.getElementById('progressHandle').style.left = pct + "%";
    document.getElementById('curTime').textContent = fmt(cur);

    if(player.getVideoLoadedFraction){
      document.getElementById('progressBuffered').style.width = (player.getVideoLoadedFraction()*100) + "%";
    }
  }
  requestAnimationFrame(tick);
}

/* ---------- Controls wiring ---------- */
const playerWrap = document.getElementById('playerWrap');
const centerPlay = document.getElementById('centerPlay');
const playPauseBtn = document.getElementById('playPauseBtn');
const muteBtn = document.getElementById('muteBtn');
const progressBar = document.getElementById('progressBar');
const progressFilled = document.getElementById('progressFilled');
const progressHandle = document.getElementById('progressHandle');
const volumeSlider = document.getElementById('volumeSlider');
const volumeFill = document.getElementById('volumeFill');
const speedSelect = document.getElementById('speedSelect');
const fullscreenBtn = document.getElementById('fullscreenBtn');
const clickShield = document.getElementById('clickShield');
const cornerMask = document.getElementById('cornerMask');

playPauseBtn.innerHTML = ICONS.play;
muteBtn.innerHTML = ICONS.volHigh;
fullscreenBtn.innerHTML = ICONS.expand;

function updatePlayPauseIcon(){
  playPauseBtn.innerHTML = isPlaying ? ICONS.pause : ICONS.play;
}
function togglePlay(){
  if(!player) return;
  if(isPlaying){ player.pauseVideo(); } else { player.playVideo(); }
}
centerPlay.addEventListener('click', togglePlay);
clickShield.addEventListener('click', togglePlay);
cornerMask.addEventListener('click', togglePlay); // clicking the masked corner just toggles play, never opens YouTube
playPauseBtn.addEventListener('click', togglePlay);

muteBtn.addEventListener('click', () => {
  if(!player) return;
  if(isMuted){
    player.unMute();
    isMuted = false;
  } else {
    player.mute();
    isMuted = true;
  }
  muteBtn.innerHTML = isMuted ? ICONS.volMute : ICONS.volHigh;
});

function updateVolumeUI(){
  const v = player.getVolume ? player.getVolume() : 100;
  volumeFill.style.width = v + "%";
}

let draggingVol = false;
function setVolumeFromEvent(e){
  const rect = volumeSlider.getBoundingClientRect();
  let pct = ((e.clientX - rect.left) / rect.width) * 100;
  pct = Math.max(0, Math.min(100, pct));
  player.setVolume(pct);
  volumeFill.style.width = pct + "%";
  if(pct === 0){ isMuted = true; muteBtn.innerHTML = ICONS.volMute; }
  else { isMuted = false; muteBtn.innerHTML = ICONS.volHigh; }
}
volumeSlider.addEventListener('mousedown', (e) => { draggingVol = true; setVolumeFromEvent(e); });
window.addEventListener('mousemove', (e) => { if(draggingVol) setVolumeFromEvent(e); });
window.addEventListener('mouseup', () => draggingVol = false);

let draggingProgress = false;
function setProgressFromEvent(e){
  const rect = progressBar.getBoundingClientRect();
  let pct = ((e.clientX - rect.left) / rect.width) * 100;
  pct = Math.max(0, Math.min(100, pct));
  progressFilled.style.width = pct + "%";
  progressHandle.style.left = pct + "%";
  const dur = player.getDuration() || duration;
  document.getElementById('curTime').textContent = fmt((pct/100) * dur);
  return pct;
}
progressBar.addEventListener('mousedown', (e) => {
  draggingProgress = true; seeking = true;
  setProgressFromEvent(e);
});
window.addEventListener('mousemove', (e) => { if(draggingProgress) setProgressFromEvent(e); });
window.addEventListener('mouseup', (e) => {
  if(draggingProgress){
    const pct = setProgressFromEvent(e);
    const dur = player.getDuration() || duration;
    player.seekTo((pct/100) * dur, true);
    draggingProgress = false;
    seeking = false;
  }
});

speedSelect.addEventListener('change', () => {
  player.setPlaybackRate(parseFloat(speedSelect.value));
});

function isFullscreen(){
  return !!(document.fullscreenElement || document.webkitFullscreenElement);
}

async function enterFullscreen(){
  try{
    if(playerWrap.requestFullscreen) await playerWrap.requestFullscreen();
    else if(playerWrap.webkitRequestFullscreen) playerWrap.webkitRequestFullscreen();
  }catch(err){ /* ignore - some mobile browsers reject silently */ }

  // Try to lock to landscape on mobile once fullscreen is active
  if(screen.orientation && screen.orientation.lock){
    try{ await screen.orientation.lock('landscape'); }catch(err){ /* not supported / not allowed - ignore */ }
  }
}

function exitFullscreen(){
  if(document.exitFullscreen) document.exitFullscreen();
  else if(document.webkitExitFullscreen) document.webkitExitFullscreen();

  if(screen.orientation && screen.orientation.unlock){
    try{ screen.orientation.unlock(); }catch(err){ /* ignore */ }
  }
}

fullscreenBtn.addEventListener('click', () => {
  if(isFullscreen()){ exitFullscreen(); }
  else { enterFullscreen(); }
});

function updateFullscreenIcon(){
  fullscreenBtn.innerHTML = isFullscreen() ? ICONS.collapse : ICONS.expand;
}

document.addEventListener('fullscreenchange', updateFullscreenIcon);
document.addEventListener('webkitfullscreenchange', updateFullscreenIcon);

/* Show/hide control bar on hover / tap, auto-hide after inactivity */
let hideTimer;
function showUI(){
  playerWrap.classList.add('show-ui');
  clearTimeout(hideTimer);
  hideTimer = setTimeout(() => {
    if(isPlaying) playerWrap.classList.remove('show-ui');
  }, 2500);
}
playerWrap.addEventListener('mousemove', showUI);
playerWrap.addEventListener('mouseenter', showUI);
playerWrap.addEventListener('click', showUI);
showUI();

document.addEventListener('keydown', (e) => {
  if(!player) return;
  if(e.code === 'Space'){ e.preventDefault(); togglePlay(); }
  if(e.code === 'ArrowRight'){ player.seekTo(player.getCurrentTime()+5, true); }
  if(e.code === 'ArrowLeft'){ player.seekTo(player.getCurrentTime()-5, true); }
});
</script>

</body>
</html>