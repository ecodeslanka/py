let player, isPlaying = false, hideControlsTimeout, currentVolume = 100, isFullscreen = false, autoFullscreenTriggered = false;

function onYouTubeIframeAPIReady() {
    player = new YT.Player('videoPlayer', {
        events: { 'onReady': onPlayerReady, 'onStateChange': onPlayerStateChange }
    });
}

function onPlayerReady(event) {
    setInterval(updateProgress, 100);
    updateVolumeDisplay();
    
    // Auto-enter fullscreen on load
    setTimeout(() => {
        if (!autoFullscreenTriggered) {
            toggleFullscreen();
            autoFullscreenTriggered = true;
        }
    }, 500);
    
    // Hide YouTube UI elements
    setInterval(() => {
        try {
            const iframe = document.getElementById('videoPlayer');
            const iframeWindow = iframe.contentWindow;
            if (iframeWindow && iframeWindow.document) {
                const selectors = ['.ytp-chrome-top', '.ytp-show-cards-title', '.ytp-watermark', '.ytp-share-button', '.ytp-watch-later-button', '.ytp-title', '.ytp-gradient-top', '.ytp-pause-overlay', '.ytp-youtube-button', '.ytp-cards-teaser', '.ytp-ce-element', '.ytp-endscreen-content', '.ytp-impression-link'];
                selectors.forEach(selector => {
                    iframeWindow.document.querySelectorAll(selector).forEach(el => {
                        el.style.display = 'none';
                        el.style.visibility = 'hidden';
                        el.style.opacity = '0';
                        el.style.pointerEvents = 'none';
                    });
                });
            }
        } catch (e) {}
    }, 100);
}

function onPlayerStateChange(event) {
    isPlaying = event.data === YT.PlayerState.PLAYING;
    updatePlayPauseIcon();
}

function updatePlayPauseIcon() {
    const icon = document.getElementById('playPauseBtnIcon');
    const centerIcon = document.getElementById('playPauseIconPath');
    const path = isPlaying ? 'M6 4h4v16H6V4zm8 0h4v16h-4V4z' : 'M8 5v14l11-7z';
    icon.setAttribute('d', path);
    centerIcon.setAttribute('d', path);
}

function showCenterIcon() {
    const icon = document.getElementById('playPauseIcon');
    icon.classList.add('show');
    setTimeout(() => icon.classList.remove('show'), 500);
}

function showSkipIcon(direction) {
    const icon = document.getElementById(direction === 'forward' ? 'skipForward' : 'skipBackward');
    icon.classList.add('show');
    setTimeout(() => icon.classList.remove('show'), 500);
}

// Play/Pause controls
document.getElementById('videoOverlay').addEventListener('click', () => {
    isPlaying ? player.pauseVideo() : player.playVideo();
    showCenterIcon();
});

document.getElementById('playPauseBtn').addEventListener('click', (e) => {
    e.stopPropagation();
    isPlaying ? player.pauseVideo() : player.playVideo();
});

// Skip controls
document.getElementById('skipBackBtn').addEventListener('click', (e) => {
    e.stopPropagation();
    player.seekTo(Math.max(0, player.getCurrentTime() - 10));
    showSkipIcon('backward');
});

document.getElementById('skipForwardBtn').addEventListener('click', (e) => {
    e.stopPropagation();
    player.seekTo(player.getCurrentTime() + 10);
    showSkipIcon('forward');
});

// Seek bar
const seekBar = document.getElementById('seekBar');
function handleSeek(e) {
    e.stopPropagation();
    const rect = seekBar.getBoundingClientRect();
    const clientX = e.clientX || (e.touches && e.touches[0].clientX);
    const percent = (clientX - rect.left) / rect.width;
    player.seekTo(player.getDuration() * percent);
}
seekBar.addEventListener('click', handleSeek);
seekBar.addEventListener('touchstart', (e) => {
    e.preventDefault();
    handleSeek(e);
});

function updateProgress() {
    if (!player || !player.getCurrentTime) return;
    const currentTime = player.getCurrentTime();
    const duration = player.getDuration();
    document.getElementById('progressBar').style.width = ((currentTime / duration) * 100) + '%';
    document.getElementById('bufferBar').style.width = (player.getVideoLoadedFraction() * 100) + '%';
    document.getElementById('timeDisplay').textContent = formatTime(currentTime) + ' / ' + formatTime(duration);
}

function formatTime(seconds) {
    const mins = Math.floor(seconds / 60);
    const secs = Math.floor(seconds % 60);
    return mins + ':' + (secs < 10 ? '0' : '') + secs;
}

// Volume control
document.getElementById('volumeBtn').addEventListener('click', (e) => {
    e.stopPropagation();
    if (player.isMuted()) {
        player.unMute();
        player.setVolume(currentVolume);
    } else {
        currentVolume = player.getVolume();
        player.mute();
    }
    updateVolumeDisplay();
});

const volumeSlider = document.getElementById('volumeSlider');
function handleVolumeChange(e) {
    e.stopPropagation();
    const rect = volumeSlider.getBoundingClientRect();
    const clientX = e.clientX || (e.touches && e.touches[0].clientX);
    const volume = Math.round(Math.max(0, Math.min(1, (clientX - rect.left) / rect.width)) * 100);
    player.setVolume(volume);
    player.unMute();
    currentVolume = volume;
    updateVolumeDisplay();
}
volumeSlider.addEventListener('click', handleVolumeChange);
volumeSlider.addEventListener('touchstart', (e) => {
    e.preventDefault();
    handleVolumeChange(e);
});

function updateVolumeDisplay() {
    if (!player || !player.getVolume) return;
    const volume = player.isMuted() ? 0 : player.getVolume();
    document.getElementById('volumeProgress').style.width = volume + '%';
    const icon = document.getElementById('volumeIcon');
    if (volume === 0) {
        icon.setAttribute('d', 'M16.5 12c0-1.77-1.02-3.29-2.5-4.03v2.21l2.45 2.45c.03-.2.05-.41.05-.63zm2.5 0c0 .94-.2 1.82-.54 2.64l1.51 1.51C20.63 14.91 21 13.5 21 12c0-4.28-2.99-7.86-7-8.77v2.06c2.89.86 5 3.54 5 6.71zM4.27 3L3 4.27 7.73 9H3v6h4l5 5v-6.73l4.25 4.25c-.67.52-1.42.93-2.25 1.18v2.06c1.38-.31 2.63-.95 3.69-1.81L19.73 21 21 19.73l-9-9L4.27 3zM12 4L9.91 6.09 12 8.18V4z');
    } else if (volume < 50) {
        icon.setAttribute('d', 'M7 9v6h4l5 5V4l-5 5H7z');
    } else {
        icon.setAttribute('d', 'M3 9v6h4l5 5V4L7 9H3zm13.5 3c0-1.77-1.02-3.29-2.5-4.03v8.05c1.48-.73 2.5-2.25 2.5-4.02z');
    }
}

// Speed control
document.getElementById('speedBtn').addEventListener('click', (e) => {
    e.stopPropagation();
    document.getElementById('speedMenu').classList.toggle('show');
});

document.querySelectorAll('.settings-item').forEach(item => {
    item.addEventListener('click', (e) => {
        e.stopPropagation();
        const speed = parseFloat(e.target.dataset.speed);
        player.setPlaybackRate(speed);
        document.querySelectorAll('.settings-item').forEach(i => i.classList.remove('active'));
        e.target.classList.add('active');
        document.getElementById('speedBtn').querySelector('span').textContent = speed === 1 ? '1x' : speed + 'x';
        document.getElementById('speedMenu').classList.remove('show');
    });
});

// Fullscreen control
function toggleFullscreen() {
    const wrapper = document.getElementById('playerWrapper');
    const container = document.getElementById('videoContainer');
    const fullscreenIcon = document.getElementById('fullscreenIcon');
    
    if (!isFullscreen) {
        if (wrapper.requestFullscreen) wrapper.requestFullscreen();
        else if (wrapper.webkitRequestFullscreen) wrapper.webkitRequestFullscreen();
        else if (wrapper.mozRequestFullScreen) wrapper.mozRequestFullScreen();
        else if (wrapper.msRequestFullscreen) wrapper.msRequestFullscreen();
        else if (container.webkitEnterFullscreen) container.webkitEnterFullscreen();
        else {
            wrapper.classList.add('fullscreen');
            document.body.style.overflow = 'hidden';
        }
        
        if (screen.orientation && screen.orientation.lock) {
            screen.orientation.lock('landscape').catch(() => {});
        }
        
        isFullscreen = true;
        fullscreenIcon.setAttribute('d', 'M5 16h3v3h2v-5H5v2zm3-8H5v2h5V5H8v3zm6 11h2v-3h3v-2h-5v5zm2-11V5h-2v5h5V8h-3z');
    } else {
        if (document.exitFullscreen) document.exitFullscreen();
        else if (document.webkitExitFullscreen) document.webkitExitFullscreen();
        else if (document.mozCancelFullScreen) document.mozCancelFullScreen();
        else if (document.msExitFullscreen) document.msExitFullscreen();
        else if (document.webkitCancelFullScreen) document.webkitCancelFullScreen();
        else {
            wrapper.classList.remove('fullscreen');
            document.body.style.overflow = '';
        }
        
        if (screen.orientation && screen.orientation.unlock) {
            screen.orientation.unlock();
        }
        
        isFullscreen = false;
        fullscreenIcon.setAttribute('d', 'M7 14H5v5h5v-2H7v-3zm-2-4h2V7h3V5H5v5zm12 7h-3v2h5v-5h-2v3zM14 5v2h3v3h2V5h-5z');
    }
}

document.getElementById('fullscreenBtn').addEventListener('click', (e) => {
    e.stopPropagation();
    toggleFullscreen();
});

// Listen for fullscreen changes
['fullscreenchange', 'webkitfullscreenchange', 'mozfullscreenchange', 'msfullscreenchange'].forEach(event => {
    document.addEventListener(event, () => {
        isFullscreen = !!(document.fullscreenElement || document.webkitFullscreenElement || document.mozFullScreenElement || document.msFullscreenElement);
    });
});

// Auto-hide controls
function resetHideTimer() {
    clearTimeout(hideControlsTimeout);
    const controls = document.getElementById('controls');
    const topOverlay = document.getElementById('topOverlay');
    controls.classList.remove('hidden');
    topOverlay.classList.remove('hidden');
    
    if (isPlaying) {
        hideControlsTimeout = setTimeout(() => {
            controls.classList.add('hidden');
            topOverlay.classList.add('hidden');
        }, 3000);
    }
}

const videoContainer = document.querySelector('.video-container');
['mousemove', 'touchstart', 'touchmove'].forEach(event => {
    videoContainer.addEventListener(event, resetHideTimer);
});

// Keyboard shortcuts
document.addEventListener('keydown', (e) => {
    if (e.code === 'Space') {
        e.preventDefault();
        isPlaying ? player.pauseVideo() : player.playVideo();
    } else if (e.code === 'ArrowLeft') {
        player.seekTo(Math.max(0, player.getCurrentTime() - 5));
    } else if (e.code === 'ArrowRight') {
        player.seekTo(player.getCurrentTime() + 5);
    } else if (e.code === 'KeyF') {
        toggleFullscreen();
    }
});

// Close speed menu on outside click
document.addEventListener('click', (e) => {
    if (!e.target.closest('#speedBtn') && !e.target.closest('#speedMenu')) {
        document.getElementById('speedMenu').classList.remove('show');
    }
});

// Prevent pull-to-refresh
document.body.addEventListener('touchmove', (e) => {
    if (isFullscreen) e.preventDefault();
}, { passive: false });

// Handle orientation change
window.addEventListener('orientationchange', () => {
    setTimeout(() => {
        if (isFullscreen) resetHideTimer();
    }, 100);
});