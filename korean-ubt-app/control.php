<?php require_once 'config.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Device Settings - UBT Exam</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        html, body {
            width: 100%;
            height: 100%;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Arial', 'Helvetica', sans-serif;
            background: #00bfff;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
            overflow-x: hidden;
        }

        .video-background {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: 0;
            background: #000;
        }

        .video-background video {
            width: 100%;
            height: 100%;
            border: none;
            display: block;
            object-fit: cover;
        }

        .brightness-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 1;
            transition: background 0.2s ease;
            pointer-events: none;
        }

        .settings-container {
            background: white;
            border-radius: 0;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
            width: 100%;
            max-width: 420px;
            padding: 40px 35px;
            position: relative;
            z-index: 100;
        }

        /* Headphone Icon - Top Right */
        .headphone-icon {
            position: absolute;
            top: 30px;
            right: 30px;
            width: 65px;
            height: 65px;
            background: white;
            border: 5px solid #dc143c;
            border-radius: 5px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 32px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
            z-index: 10;
            flex-shrink: 0;
        }

        /* Logo Section */
        .logo-section {
            text-align: center;
            margin-bottom: 35px;
        }

        .logo {
            width: 130px;
            height: 130px;
            background: #00bfff;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 40px;
            font-weight: bold;
            margin-bottom: 20px;
            box-shadow: 0 4px 15px rgba(0, 191, 255, 0.3);
        }

        .logo-text {
            font-size: 50px;
            line-height: 1;
        }

        /* Form Section with Red Border */
        .settings-section {
            border: 5px solid #dc143c;
            padding: 25px 20px;
            background: white;
            position: relative;
        }

        .section-title {
            text-align: center;
            font-size: 16px;
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 20px;
            text-transform: uppercase;
        }

        /* Control Item */
        .control-item {
            margin-bottom: 25px;
        }

        .control-label {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 10px;
            font-size: 14px;
            font-weight: 600;
            color: #2c3e50;
        }

        .control-value {
            color: #00bfff;
            font-weight: 700;
            font-size: 15px;
        }

        .slider-wrapper {
            display: flex;
            align-items: center;
            gap: 10px;
            width: 100%;
        }

        .slider-icon {
            font-size: 18px;
            min-width: 25px;
            text-align: center;
            flex-shrink: 0;
        }

        input[type="range"] {
            flex: 1;
            height: 8px;
            border-radius: 3px;
            background: linear-gradient(to right, #00bfff, #1e90ff);
            outline: none;
            -webkit-appearance: slider-horizontal;
            appearance: slider-horizontal;
            cursor: pointer;
            -webkit-touch-callout: none;
            -webkit-user-select: none;
            user-select: none;
        }

        input[type="range"]::-webkit-slider-thumb {
            -webkit-appearance: slider-thumb;
            appearance: slider-thumb;
            width: 20px;
            height: 20px;
            border-radius: 50%;
            background: #00bfff;
            cursor: pointer;
            box-shadow: 0 2px 8px rgba(0, 191, 255, 0.4);
            transition: all 0.2s;
            border: none;
        }

        input[type="range"]::-webkit-slider-thumb:active {
            background: #1e90ff;
            box-shadow: 0 3px 12px rgba(0, 191, 255, 0.6);
        }

        input[type="range"]::-moz-range-thumb {
            width: 20px;
            height: 20px;
            border-radius: 50%;
            background: #00bfff;
            cursor: pointer;
            border: none;
            box-shadow: 0 2px 8px rgba(0, 191, 255, 0.4);
            transition: all 0.2s;
        }

        input[type="range"]::-moz-range-thumb:active {
            background: #1e90ff;
            box-shadow: 0 3px 12px rgba(0, 191, 255, 0.6);
        }

        input[type="range"]::-moz-range-track {
            background: transparent;
            border: none;
        }

        /* Proceed Button */
        .proceed-button {
            width: 100%;
            padding: 13px;
            background: #00bfff;
            color: white;
            border: none;
            border-radius: 3px;
            font-size: 17px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            font-family: 'Arial', sans-serif;
            margin-top: 15px;
            -webkit-touch-callout: none;
            -webkit-user-select: none;
            user-select: none;
        }

        .proceed-button:active {
            background: #1e90ff;
        }

        .proceed-button:disabled {
            background: #bdc3c7;
            cursor: not-allowed;
        }

        /* Version Info */
        .version-info {
            text-align: center;
            margin-top: 20px;
            padding-top: 15px;
        }

        .version-text {
            font-size: 11px;
            color: #95a5a6;
            margin: 2px 0;
        }

        /* Footer */
        .footer {
            text-align: center;
            margin-top: 25px;
        }

        .footer-text {
            font-size: 11px;
            color: #7f8c8d;
            margin: 3px 0;
            word-break: break-word;
        }

        .footer-link {
            color: #00bfff;
            text-decoration: none;
        }

        .footer-link:active {
            text-decoration: underline;
        }

        .instruction-text {
            background: #e3f2fd;
            color: #1565c0;
            padding: 10px;
            border-radius: 3px;
            margin-bottom: 15px;
            font-size: 12px;
            text-align: center;
            border: 1px solid #90caf9;
        }

        .status-text {
            background: #fff3cd;
            color: #856404;
            padding: 8px;
            border-radius: 3px;
            margin-bottom: 12px;
            font-size: 11px;
            text-align: center;
            border: 1px solid #ffeaa7;
        }

        /* Mobile Responsive */
        @media (max-width: 600px) {
            body {
                padding: 15px;
            }

            .settings-container {
                padding: 30px 25px;
                max-width: 100%;
                border-radius: 0;
            }

            .headphone-icon {
                width: 55px;
                height: 55px;
                font-size: 26px;
                top: 20px;
                right: 20px;
            }

            .logo {
                width: 110px;
                height: 110px;
                font-size: 35px;
            }

            .logo-section {
                margin-bottom: 25px;
            }

            .settings-section {
                padding: 20px 15px;
                border: 4px solid #dc143c;
            }

            .section-title {
                font-size: 14px;
                margin-bottom: 18px;
            }

            .control-item {
                margin-bottom: 20px;
            }

            .control-label {
                font-size: 13px;
                margin-bottom: 8px;
            }

            .control-value {
                font-size: 14px;
            }

            .slider-wrapper {
                gap: 8px;
            }

            .slider-icon {
                font-size: 16px;
                min-width: 22px;
            }

            input[type="range"] {
                height: 6px;
            }

            input[type="range"]::-webkit-slider-thumb {
                width: 18px;
                height: 18px;
            }

            input[type="range"]::-moz-range-thumb {
                width: 18px;
                height: 18px;
            }

            .proceed-button {
                padding: 12px;
                font-size: 15px;
                margin-top: 12px;
            }

            .version-info {
                margin-top: 18px;
                padding-top: 12px;
            }

            .version-text {
                font-size: 10px;
            }

            .footer {
                margin-top: 20px;
            }

            .footer-text {
                font-size: 10px;
            }

            .instruction-text {
                font-size: 11px;
                padding: 8px;
                margin-bottom: 12px;
            }

            .status-text {
                font-size: 10px;
                padding: 6px;
                margin-bottom: 10px;
            }
        }

        @media (max-width: 400px) {
            .settings-container {
                padding: 25px 20px;
            }

            .headphone-icon {
                width: 50px;
                height: 50px;
                font-size: 22px;
                top: 15px;
                right: 15px;
            }

            .logo {
                width: 100px;
                height: 100px;
                font-size: 30px;
            }

            .logo-section {
                margin-bottom: 20px;
            }

            .settings-section {
                padding: 18px 12px;
            }

            .control-item {
                margin-bottom: 18px;
            }

            .control-label {
                font-size: 12px;
            }

            .slider-icon {
                font-size: 14px;
                min-width: 20px;
            }

            .proceed-button {
                padding: 11px;
                font-size: 14px;
            }
        }
    </style>
</head>
<body>
    <!-- Video Background -->
    <div class="video-background">
        <video id="bgVideo" autoplay loop muted playsinline>
            <source src="https://www.youtube.com/watch?v=6llQB4p9NT4" type="video/mp4">
        </video>
    </div>

    <!-- Brightness Overlay -->
    <div class="brightness-overlay" id="brightnessOverlay"></div>

    <!-- Settings Container -->
    <div class="settings-container">
        <!-- Headphone Icon -->
        <div class="headphone-icon">🎧</div>

        <!-- Logo Section -->
        <div class="logo-section">
            <div class="logo">
                <div class="logo-text">⚙️</div>
            </div>
        </div>

        <!-- Instruction Text -->
        <div class="instruction-text">
            Adjust brightness and volume according to your surroundings
        </div>

        <!-- Status Text -->
        <div class="status-text">
            Volume and Brightness will apply to your device settings
        </div>

        <!-- Settings Section with Red Border -->
        <div class="settings-section">
            <div class="section-title">Device Settings</div>

            <!-- Volume Control -->
            <div class="control-item">
                <div class="control-label">
                    <span>🔊 Volume</span>
                    <span class="control-value"><span id="volumeValue">50</span>%</span>
                </div>
                <div class="slider-wrapper">
                    <span class="slider-icon">🔇</span>
                    <input type="range" id="volumeSlider" min="0" max="100" value="50">
                    <span class="slider-icon">🔊</span>
                </div>
            </div>

            <!-- Brightness Control -->
            <div class="control-item">
                <div class="control-label">
                    <span>☀️ Brightness</span>
                    <span class="control-value"><span id="brightnessValue">50</span>%</span>
                </div>
                <div class="slider-wrapper">
                    <span class="slider-icon">🌑</span>
                    <input type="range" id="brightnessSlider" min="0" max="100" value="50">
                    <span class="slider-icon">☀️</span>
                </div>
            </div>

            <!-- Proceed Button -->
            <button type="button" class="proceed-button" onclick="proceedToExam()">Proceed to Exam</button>
        </div>

        <!-- Version Info -->
        <div class="version-info">
            <div class="version-text">Version. 1.0.0</div>
            <div class="version-text">Copyright©2025 ECODES</div>
        </div>

        <!-- Footer -->
        <div class="footer">
            <?php echo brand_footer_lines(false); ?>
        </div>
    </div>

    <script>
        const volumeSlider = document.getElementById('volumeSlider');
        const brightnessSlider = document.getElementById('brightnessSlider');
        const volumeValue = document.getElementById('volumeValue');
        const brightnessValue = document.getElementById('brightnessValue');
        const brightnessOverlay = document.getElementById('brightnessOverlay');
        const bgVideo = document.getElementById('bgVideo');

        // Volume Control - Apply to device and video
        volumeSlider.addEventListener('input', (e) => {
            const volume = e.target.value;
            volumeValue.textContent = volume;
            
            // Apply volume to video element (0 to 1)
            bgVideo.volume = volume / 100;
            
            // Try to adjust device volume
            if (navigator.mediaSession) {
                navigator.mediaSession.setActionHandler('play', () => bgVideo.play());
                navigator.mediaSession.setActionHandler('pause', () => bgVideo.pause());
            }
        });

        volumeSlider.addEventListener('touchstart', () => {
            volumeSlider.style.height = '12px';
        });

        volumeSlider.addEventListener('touchend', () => {
            volumeSlider.style.height = '8px';
        });

        // Brightness Control - Apply to device and overlay
        brightnessSlider.addEventListener('input', (e) => {
            const brightness = e.target.value;
            brightnessValue.textContent = brightness;
            
            // Apply brightness to overlay
            const darkness = (100 - brightness) / 100;
            brightnessOverlay.style.background = `rgba(0, 0, 0, ${0.5 * (darkness + 0.5)})`;
            
            // Try to adjust device brightness using screen.orientation API
            try {
                if (screen && screen.brightness !== undefined) {
                    screen.brightness = brightness / 100;
                }
            } catch (err) {
                console.log('Device brightness adjustment not available on this device');
            }
        });

        brightnessSlider.addEventListener('touchstart', () => {
            brightnessSlider.style.height = '12px';
        });

        brightnessSlider.addEventListener('touchend', () => {
            brightnessSlider.style.height = '8px';
        });

        // Initialize video with sound
        bgVideo.addEventListener('loadedmetadata', () => {
            bgVideo.muted = false;
            bgVideo.volume = 0.5;
        });

        // Initialize brightness
        brightnessSlider.dispatchEvent(new Event('input'));

        // Request permission for device features
        async function requestDevicePermissions() {
            try {
                // Request screen brightness permission (for supported devices)
                if ('permissions' in navigator) {
                    const permission = await navigator.permissions.query({ name: 'screen-brightness' });
                    console.log('Screen brightness permission:', permission.state);
                }
                
                // Unmute video on user interaction
                bgVideo.muted = false;
                bgVideo.play().catch(e => console.log('Video play error:', e));
            } catch (err) {
                console.log('Permissions:', err);
            }
        }

        // Request permissions on first user interaction
        document.addEventListener('click', requestDevicePermissions, { once: true });
        document.addEventListener('touchstart', requestDevicePermissions, { once: true });

        // Proceed Button
        function proceedToExam() {
            const volume = volumeSlider.value;
            const brightness = brightnessSlider.value;
            
            // Store settings
            sessionStorage.setItem('volume', volume);
            sessionStorage.setItem('brightness', brightness);
            
            // Apply settings to document
            document.body.style.filter = `brightness(${1 + (brightness - 50) / 100})`;
            
            // For demo - remove or redirect to exam_login.php
            alert('Settings Applied!\nVolume: ' + volume + '%\nBrightness: ' + brightness + '%\n\nNote: Device brightness control depends on your device capabilities.');
            // window.location.href = 'exam_login.php';
        }

        // Prevent zoom on double tap
        let lastTouchEnd = 0;
        document.addEventListener('touchend', (e) => {
            const now = Date.now();
            if (now - lastTouchEnd <= 300) {
                e.preventDefault();
            }
            lastTouchEnd = now;
        }, false);
    </script>
</body>
</html>