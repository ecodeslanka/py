<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Secure Document Viewer</title>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            -webkit-user-select: none;
            -moz-user-select: none;
            -ms-user-select: none;
            user-select: none;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            background: #1a1a1a;
            color: #fff;
            overflow: hidden;
            height: 100vh;
        }

        /* Security overlay to prevent screenshots */
        #security-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.01);
            pointer-events: none;
            z-index: 9998;
        }

        /* Watermark */
        #watermark {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-45deg);
            font-size: 3rem;
            color: rgba(255, 255, 255, 0.05);
            pointer-events: none;
            z-index: 9999;
            white-space: nowrap;
            font-weight: bold;
        }

        #header {
            background: #2d2d2d;
            padding: 1rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 2px solid #404040;
            flex-wrap: wrap;
            gap: 0.5rem;
        }

        #title {
            font-size: 1.2rem;
            font-weight: 600;
            color: #4CAF50;
        }

        #controls {
            display: flex;
            gap: 0.5rem;
            align-items: center;
            flex-wrap: wrap;
        }

        button {
            background: #4CAF50;
            color: white;
            border: none;
            padding: 0.6rem 1rem;
            border-radius: 5px;
            cursor: pointer;
            font-size: 0.9rem;
            transition: background 0.3s;
            touch-action: manipulation;
        }

        button:hover {
            background: #45a049;
        }

        button:disabled {
            background: #666;
            cursor: not-allowed;
        }

        #zoom-display {
            background: #404040;
            padding: 0.6rem 1rem;
            border-radius: 5px;
            font-size: 0.9rem;
            min-width: 70px;
            text-align: center;
        }

        #viewer-container {
            height: calc(100vh - 80px);
            overflow: auto;
            background: #252525;
            display: flex;
            justify-content: center;
            align-items: flex-start;
            padding: 2rem;
            position: relative;
        }

        #pdf-canvas {
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.5);
            background: white;
            display: block;
            max-width: 100%;
            height: auto;
        }

        #upload-area {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            text-align: center;
            background: #2d2d2d;
            padding: 3rem;
            border-radius: 10px;
            border: 2px dashed #4CAF50;
        }

        #upload-area h2 {
            margin-bottom: 1rem;
            color: #4CAF50;
        }

        #file-input {
            display: none;
        }

        #upload-btn {
            background: #4CAF50;
            color: white;
            padding: 1rem 2rem;
            border-radius: 5px;
            cursor: pointer;
            display: inline-block;
            font-size: 1rem;
            transition: background 0.3s;
        }

        #upload-btn:hover {
            background: #45a049;
        }

        #page-info {
            background: #404040;
            padding: 0.6rem 1rem;
            border-radius: 5px;
            font-size: 0.9rem;
        }

        .hidden {
            display: none !important;
        }

        #loading {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: rgba(0, 0, 0, 0.9);
            padding: 2rem;
            border-radius: 10px;
            z-index: 10000;
        }

        .spinner {
            border: 4px solid #404040;
            border-top: 4px solid #4CAF50;
            border-radius: 50%;
            width: 50px;
            height: 50px;
            animation: spin 1s linear infinite;
            margin: 0 auto 1rem;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        @media (max-width: 768px) {
            #header {
                padding: 0.8rem;
            }

            #title {
                font-size: 1rem;
                width: 100%;
                text-align: center;
            }

            #controls {
                width: 100%;
                justify-content: center;
            }

            button {
                padding: 0.5rem 0.8rem;
                font-size: 0.8rem;
            }

            #viewer-container {
                padding: 1rem;
                height: calc(100vh - 120px);
            }

            #watermark {
                font-size: 2rem;
            }

            #upload-area {
                padding: 2rem 1rem;
                width: 90%;
            }
        }

        @media print {
            body {
                display: none !important;
            }
        }
    </style>
</head>
<body>
    <!-- Security Overlay -->
    <div id="security-overlay"></div>
    <div id="watermark">CONFIDENTIAL DOCUMENT</div>

    <!-- Loading Indicator -->
    <div id="loading" class="hidden">
        <div class="spinner"></div>
        <div>Loading document...</div>
    </div>

    <!-- Header -->
    <div id="header">
        <div id="title">🔒 Secure Document Viewer</div>
        <div id="controls" class="hidden">
            <button id="prev-page" onclick="prevPage()">◀ Prev</button>
            <span id="page-info">Page 1 of 1</span>
            <button id="next-page" onclick="nextPage()">Next ▶</button>
            <button onclick="zoomOut()">🔍−</button>
            <span id="zoom-display">100%</span>
            <button onclick="zoomIn()">🔍+</button>
            <button onclick="resetZoom()">Reset</button>
        </div>
    </div>

    <!-- Viewer Container -->
    <div id="viewer-container">
        <div id="upload-area">
            <h2>📄 Upload Secure Document</h2>
            <p style="margin-bottom: 1.5rem; color: #aaa;">Select a PDF file to view securely</p>
            <label for="file-input" id="upload-btn">Choose PDF File</label>
            <input type="file" id="file-input" accept=".pdf" onchange="loadPDF(event)">
        </div>
        <canvas id="pdf-canvas" class="hidden"></canvas>
    </div>

    <script>
        // Configure PDF.js worker
        pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';

        let pdfDoc = null;
        let pageNum = 1;
        let pageRendering = false;
        let pageNumPending = null;
        let scale = 1.5;
        const canvas = document.getElementById('pdf-canvas');
        const ctx = canvas.getContext('2d');

        // Auto-load PDF on page load
        const PDF_URL = 'https://thumulaliyanage.online/exam_pdf/77.pdf';
        
        window.addEventListener('load', () => {
            loadPDFFromURL(PDF_URL);
        });

        // Security measures
        document.addEventListener('contextmenu', e => e.preventDefault());
        document.addEventListener('keydown', e => {
            // Prevent screenshot shortcuts
            if (e.key === 'PrintScreen' || 
                (e.ctrlKey && e.shiftKey && e.key === 'S') ||
                (e.metaKey && e.shiftKey && (e.key === '3' || e.key === '4' || e.key === '5')) ||
                (e.ctrlKey && e.key === 'p') ||
                (e.metaKey && e.key === 'p')) {
                e.preventDefault();
                alert('⚠️ Screenshots and printing are disabled for security reasons');
                return false;
            }
        });

        // Prevent drag and drop
        canvas.addEventListener('dragstart', e => e.preventDefault());

        // Add timestamp to watermark
        function updateWatermark() {
            const watermark = document.getElementById('watermark');
            const now = new Date();
            watermark.textContent = `CONFIDENTIAL • ${now.toLocaleDateString()} ${now.toLocaleTimeString()}`;
        }
        setInterval(updateWatermark, 1000);
        updateWatermark();

        async function loadPDFFromURL(url) {
            showLoading();
            
            try {
                const response = await fetch(url);
                
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                
                const arrayBuffer = await response.arrayBuffer();
                const typedarray = new Uint8Array(arrayBuffer);
                
                pdfDoc = await pdfjsLib.getDocument(typedarray).promise;
                document.getElementById('upload-area').classList.add('hidden');
                document.getElementById('controls').classList.remove('hidden');
                canvas.classList.remove('hidden');
                
                pageNum = 1;
                renderPage(pageNum);
            } catch (error) {
                console.error('Error loading PDF:', error);
                alert('Could not load PDF from URL. Error: ' + error.message + '\nPlease upload the file manually.');
                hideLoading();
            }
        }

        function showLoading() {
            document.getElementById('loading').classList.remove('hidden');
        }

        function hideLoading() {
            document.getElementById('loading').classList.add('hidden');
        }

        async function loadPDF(event) {
            const file = event.target.files[0];
            if (!file || file.type !== 'application/pdf') {
                alert('Please select a valid PDF file');
                return;
            }

            showLoading();
            const fileReader = new FileReader();
            
            fileReader.onload = async function() {
                const typedarray = new Uint8Array(this.result);
                
                try {
                    pdfDoc = await pdfjsLib.getDocument(typedarray).promise;
                    document.getElementById('upload-area').classList.add('hidden');
                    document.getElementById('controls').classList.remove('hidden');
                    canvas.classList.remove('hidden');
                    
                    pageNum = 1;
                    renderPage(pageNum);
                } catch (error) {
                    alert('Error loading PDF: ' + error.message);
                    hideLoading();
                }
            };
            
            fileReader.readAsArrayBuffer(file);
        }

        function renderPage(num) {
            pageRendering = true;
            
            pdfDoc.getPage(num).then(page => {
                const viewport = page.getViewport({scale: scale});
                canvas.height = viewport.height;
                canvas.width = viewport.width;

                const renderContext = {
                    canvasContext: ctx,
                    viewport: viewport
                };

                const renderTask = page.render(renderContext);
                
                renderTask.promise.then(() => {
                    pageRendering = false;
                    hideLoading();
                    
                    if (pageNumPending !== null) {
                        renderPage(pageNumPending);
                        pageNumPending = null;
                    }
                    
                    // Update page info
                    document.getElementById('page-info').textContent = 
                        `Page ${num} of ${pdfDoc.numPages}`;
                    
                    // Update navigation buttons
                    document.getElementById('prev-page').disabled = (num <= 1);
                    document.getElementById('next-page').disabled = (num >= pdfDoc.numPages);
                });
            });
        }

        function queueRenderPage(num) {
            if (pageRendering) {
                pageNumPending = num;
            } else {
                renderPage(num);
            }
        }

        function prevPage() {
            if (pageNum <= 1) return;
            pageNum--;
            queueRenderPage(pageNum);
        }

        function nextPage() {
            if (pageNum >= pdfDoc.numPages) return;
            pageNum++;
            queueRenderPage(pageNum);
        }

        function zoomIn() {
            scale += 0.25;
            if (scale > 3) scale = 3;
            document.getElementById('zoom-display').textContent = Math.round(scale * 100) + '%';
            queueRenderPage(pageNum);
        }

        function zoomOut() {
            scale -= 0.25;
            if (scale < 0.5) scale = 0.5;
            document.getElementById('zoom-display').textContent = Math.round(scale * 100) + '%';
            queueRenderPage(pageNum);
        }

        function resetZoom() {
            scale = 1.5;
            document.getElementById('zoom-display').textContent = '100%';
            queueRenderPage(pageNum);
        }

        // Touch zoom support for mobile
        let touchStartDistance = 0;
        let initialScale = scale;

        canvas.addEventListener('touchstart', e => {
            if (e.touches.length === 2) {
                e.preventDefault();
                touchStartDistance = Math.hypot(
                    e.touches[0].pageX - e.touches[1].pageX,
                    e.touches[0].pageY - e.touches[1].pageY
                );
                initialScale = scale;
            }
        }, {passive: false});

        canvas.addEventListener('touchmove', e => {
            if (e.touches.length === 2) {
                e.preventDefault();
                const touchDistance = Math.hypot(
                    e.touches[0].pageX - e.touches[1].pageX,
                    e.touches[0].pageY - e.touches[1].pageY
                );
                const scaleChange = touchDistance / touchStartDistance;
                scale = initialScale * scaleChange;
                scale = Math.max(0.5, Math.min(3, scale));
                document.getElementById('zoom-display').textContent = Math.round(scale * 100) + '%';
                queueRenderPage(pageNum);
            }
        }, {passive: false});
    </script>
</body>
</html>