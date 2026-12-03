<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>OBU PIDS Simulator</title>
    <style id="main-styles">
        /* Typography dan Dasar */
        body { font-family: Arial, sans-serif; background-color: #f0f0f0; margin: 0; padding: 0; }
        .font-arial-bold { font-family: Arial, sans-serif; font-weight: 700; }
        
        /* PIDS Display Area (Fixed Header) */
        #pids-container {
            position: sticky;
            top: 0;
            z-index: 1000;
            background-color: #111;
            padding: 10px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.5);
            border-bottom: 2px solid #222;
            width: 100%;
            box-sizing: border-box;
        }
        #pids-display {
            display: flex;
            align-items: center;
            width: 100%;
            background-color: #000;
            overflow: hidden;
            box-sizing: border-box;
            border: 2px solid #333;
            padding: 5px 0;
        }
        .pids-text {
            white-space: nowrap;
            line-height: 1.2; 
            letter-spacing: -0.07em; /* Fiksasi jarak karakter ke -0.07em */
        }
        #static-text { margin: 0; } /* Hilangkan margin kanan-kiri pada static text */
        #separator { color: #fff; }
        
        /* Running Text Container */
        #running-wrapper {
            flex-grow: 1;
            height: 100%;
            position: relative;
            overflow: hidden;
            display: flex;
            align-items: center;
        }
        #running-text {
            position: absolute;
            white-space: nowrap;
        }

        /* Wrapper Konten */
        .content-wrapper { padding: 20px; max-width: 1200px; margin: 0 auto; }

        /* Konfigurasi & Manajemen UI */
        .panel {
            background: #fff;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .panel h2 { margin-top: 0; font-size: 1.2rem; border-bottom: 1px solid #ccc; padding-bottom: 10px; }
        .form-group { margin-bottom: 15px; display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
        label { font-weight: bold; font-size: 0.9rem; display: flex; align-items: center; gap: 5px; }
        input[type="text"], input[type="number"], select {
            padding: 8px; border: 1px solid #ccc; border-radius: 4px;
        }
        input[type="range"], input[type="checkbox"] { cursor: pointer; }
        
        button {
            padding: 8px 15px; border: none; border-radius: 4px; cursor: pointer;
            background: #007bff; color: white; font-weight: bold;
        }
        button:hover { background: #0056b3; }
        .btn-danger { background: #dc3545; }
        .btn-danger:hover { background: #a71d2a; }
        .btn-success { background: #28a745; }
        .btn-success:hover { background: #1e7e34; }
        .btn-nav { background: #6c757d; font-size: 1.1rem; padding: 5px 15px; }
        .btn-nav:hover { background: #5a6268; }
        
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #ddd; padding: 10px; text-align: left; }
        th { background-color: #f8f9fa; }

        .stop-item { display: flex; gap: 10px; margin-bottom: 10px; align-items: center; }
        .stop-item input { flex-grow: 1; }
    </style>
</head>
<body>

    <!-- Anchor untuk Mengembalikan PIDS jika Pop-out ditutup -->
    <div id="pids-anchor"></div>

    <!-- Area Display PIDS -->
    <div id="pids-container">
        <div id="pids-display" class="font-arial-bold">
            <div id="static-text" class="pids-text"></div>
            <div id="separator" class="pids-text">|</div>
            <div id="running-wrapper">
                <div id="running-text" class="pids-text"></div>
            </div>
        </div>
    </div>

    <div class="content-wrapper">
        <!-- Panel Konfigurasi -->
        <div class="panel">
            <h2>Konfigurasi Tampilan</h2>
            <div class="form-group">
                <label>Ukuran Font (px):
                    <input type="number" id="font-size" value="48" min="20" max="300" style="width: 70px;">
                </label>
                
                <label>Kecepatan (px/s):
                    <input type="range" id="scroll-speed" min="20" max="500" step="10" value="120" style="width: 100px;">
                    <span id="scroll-speed-val" style="font-weight:bold; min-width: 40px;">120</span>
                </label>

                <label>Warna Static:
                    <input type="color" id="color-static" value="#FFD700">
                </label>
                
                <label>Warna Running:
                    <input type="color" id="color-running" value="#00FF00">
                </label>
                
                <label style="border-left: 2px solid #ddd; padding-left: 10px;">
                    <input type="checkbox" id="enable-static" checked> Aktifkan Static
                </label>
                <label>
                    <input type="checkbox" id="pos-right"> Right
                </label>
                
                <label style="border-left: 2px solid #ddd; padding-left: 10px; color: #dc3545;">
                    <input type="checkbox" id="detach-pids"> <strong>Pop-out PIDS</strong>
                </label>
            </div>
            
            <div class="form-group" style="margin-top: 20px; border-top: 1px dashed #ccc; padding-top: 15px;">
                <button type="button" class="mode-btn" data-mode="Mode Rute">Mode Rute</button>
                <button type="button" class="mode-btn" data-mode="Mode Halte">Mode Halte</button>
                <button type="button" class="mode-btn" data-mode="Custom">Custom</button>
            </div>

            <!-- Panel Input Custom Mode -->
            <div class="form-group" id="custom-input-container" style="display: none; background: #e9ecef; padding: 10px; border-radius: 4px;">
                <label>Custom Static:</label>
                <input type="text" id="custom-static-text" value="TJ 1" style="width: 120px;">
                
                <label style="margin-left: 20px;">Custom Running:</label>
                <input type="text" id="custom-text" value="SELAMAT DATANG DI TRANSJAKARTA" style="width: 300px;">
            </div>

            <!-- Panel Navigasi Halte Manual -->
            <div class="form-group" id="halte-nav-container" style="display: none; background: #e9ecef; padding: 10px; border-radius: 4px;">
                <label>Navigasi Halte:</label>
                <button type="button" class="btn-nav" id="btn-prev-stop">&larr;</button>
                <button type="button" class="btn-nav" id="btn-next-stop">&rarr;</button>
                <span id="current-stop-info" style="margin-left: 10px; font-weight: bold; color: #333;"></span>
            </div>
        </div>

        <!-- Panel Manajemen Rute -->
        <div class="panel">
            <h2>Manajemen Rute</h2>
            <form id="route-form" style="background: #f9f9f9; padding: 15px; border: 1px solid #ddd; border-radius: 4px; margin-bottom: 20px;">
                <input type="hidden" id="form-route-id">
                <div class="form-group">
                    <label>Judul Rute:</label>
                    <input type="text" id="form-title" required placeholder="Contoh: Blok M - Kota">
                    
                    <label>Static Text:</label>
                    <input type="text" id="form-static" required placeholder="Contoh: TJ 1">
                </div>
                
                <div class="form-group" style="flex-direction: column; align-items: flex-start;">
                    <label>Daftar Halte:</label>
                    <div id="stops-container" style="width: 100%;"></div>
                    <button type="button" class="btn-success" onclick="addStopField()">+ Tambah Halte</button>
                </div>
                
                <button type="submit" id="btn-save-route">Simpan Rute</button>
                <button type="button" onclick="resetForm()" style="background: #6c757d;">Batal</button>
            </form>

            <table>
                <thead>
                    <tr>
                        <th>Aktif</th>
                        <th>Judul Rute</th>
                        <th>Static Text</th>
                        <th>Jumlah Halte</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody id="routes-table-body">
                    <!-- Baris Rute Dirender via JS -->
                </tbody>
            </table>
        </div>
    </div>

    <script>
        // DOM Elements
        const pidsAnchor = document.getElementById('pids-anchor');
        const pidsContainer = document.getElementById('pids-container');
        const pidsDisplay = document.getElementById('pids-display');
        const staticTextEl = document.getElementById('static-text');
        const separatorEl = document.getElementById('separator');
        const runningTextEl = document.getElementById('running-text');
        const runningWrapper = document.getElementById('running-wrapper');
        
        const fontSizeInput = document.getElementById('font-size');
        const scrollSpeedInput = document.getElementById('scroll-speed');
        const scrollSpeedVal = document.getElementById('scroll-speed-val');
        const colorStaticInput = document.getElementById('color-static');
        const colorRunningInput = document.getElementById('color-running');
        const enableStaticCheck = document.getElementById('enable-static');
        const posRightCheck = document.getElementById('pos-right');
        
        const detachCheck = document.getElementById('detach-pids');
        
        const customInputContainer = document.getElementById('custom-input-container');
        const customStaticTextInput = document.getElementById('custom-static-text');
        const customTextInput = document.getElementById('custom-text');
        
        const halteNavContainer = document.getElementById('halte-nav-container');
        const currentStopInfo = document.getElementById('current-stop-info');
        
        // State Variabel
        let activeRouteData = null;
        let displayMode = 'Mode Rute';
        let currentStopIndex = 0;
        
        let animId = null;
        let animX = 0;
        let lastTime = 0;
        let speedPxPerSec = 120; // Default
        
        let popWindow = null; // Menyimpan referensi window Pop-out

        const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

        document.addEventListener('DOMContentLoaded', () => {
            loadConfig();
            fetchRoutes();
            attachConfigListeners();
        });

        // Konfigurasi
        function loadConfig() {
            if(localStorage.getItem('fontSize')) fontSizeInput.value = localStorage.getItem('fontSize');
            if(localStorage.getItem('scrollSpeed')) scrollSpeedInput.value = localStorage.getItem('scrollSpeed');
            if(localStorage.getItem('colorStatic')) colorStaticInput.value = localStorage.getItem('colorStatic');
            if(localStorage.getItem('colorRunning')) colorRunningInput.value = localStorage.getItem('colorRunning');
            if(localStorage.getItem('enableStatic')) enableStaticCheck.checked = localStorage.getItem('enableStatic') === 'true';
            if(localStorage.getItem('posRight')) posRightCheck.checked = localStorage.getItem('posRight') === 'true';
            if(localStorage.getItem('displayMode')) displayMode = localStorage.getItem('displayMode');
            if(localStorage.getItem('customStaticText')) customStaticTextInput.value = localStorage.getItem('customStaticText');
            if(localStorage.getItem('customText')) customTextInput.value = localStorage.getItem('customText');
            
            applyConfig();
        }

        function saveConfig() {
            localStorage.setItem('fontSize', fontSizeInput.value);
            localStorage.setItem('scrollSpeed', scrollSpeedInput.value);
            localStorage.setItem('colorStatic', colorStaticInput.value);
            localStorage.setItem('colorRunning', colorRunningInput.value);
            localStorage.setItem('enableStatic', enableStaticCheck.checked);
            localStorage.setItem('posRight', posRightCheck.checked);
            localStorage.setItem('displayMode', displayMode);
            localStorage.setItem('customStaticText', customStaticTextInput.value);
            localStorage.setItem('customText', customTextInput.value);
            
            applyConfig();
        }

        function applyConfig() {
            // Terapkan Ukuran Font
            const fontSizeVal = parseFloat(fontSizeInput.value) || 48;
            const size = fontSizeVal + 'px';
            
            const requiredHeight = (fontSizeVal * 1.2) + 20; 
            pidsDisplay.style.height = requiredHeight + 'px';

            document.querySelectorAll('.pids-text').forEach(el => {
                el.style.fontSize = size;
            });

            // Terapkan Kecepatan Animasi
            speedPxPerSec = parseInt(scrollSpeedInput.value) || 120;
            scrollSpeedVal.textContent = speedPxPerSec;

            // Terapkan Warna
            staticTextEl.style.color = colorStaticInput.value;
            runningTextEl.style.color = colorRunningInput.value;

            // Terapkan Status Static Text
            const isStaticEnabled = enableStaticCheck.checked;
            staticTextEl.style.display = isStaticEnabled ? 'block' : 'none';
            separatorEl.style.display = isStaticEnabled ? 'block' : 'none';

            // Terapkan Posisi
            if (posRightCheck.checked) {
                pidsDisplay.style.flexDirection = 'row';
            } else {
                pidsDisplay.style.flexDirection = 'row-reverse';
            }

            // Update Mode Buttons UI
            document.querySelectorAll('.mode-btn').forEach(btn => {
                btn.style.background = btn.dataset.mode === displayMode ? '#28a745' : '#007bff';
            });

            // Visibilitas Panel sesuai Mode
            halteNavContainer.style.display = (displayMode === 'Mode Halte') ? 'flex' : 'none';
            customInputContainer.style.display = (displayMode === 'Custom') ? 'flex' : 'none';

            updateDisplayContent();
        }

        function attachConfigListeners() {
            fontSizeInput.addEventListener('input', saveConfig);
            scrollSpeedInput.addEventListener('input', saveConfig);
            colorStaticInput.addEventListener('input', saveConfig);
            colorRunningInput.addEventListener('input', saveConfig);
            enableStaticCheck.addEventListener('change', saveConfig);
            posRightCheck.addEventListener('change', saveConfig);
            customStaticTextInput.addEventListener('input', saveConfig);
            customTextInput.addEventListener('input', saveConfig);

            document.querySelectorAll('.mode-btn').forEach(btn => {
                btn.addEventListener('click', (e) => {
                    displayMode = e.target.dataset.mode;
                    saveConfig();
                });
            });

            // Navigasi Halte Manual
            document.getElementById('btn-prev-stop').addEventListener('click', () => {
                if(displayMode !== 'Mode Halte' || !activeRouteData || activeRouteData.stops.length === 0) return;
                currentStopIndex = (currentStopIndex - 1 + activeRouteData.stops.length) % activeRouteData.stops.length;
                playHalteMarquee();
            });

            document.getElementById('btn-next-stop').addEventListener('click', () => {
                if(displayMode !== 'Mode Halte' || !activeRouteData || activeRouteData.stops.length === 0) return;
                currentStopIndex = (currentStopIndex + 1) % activeRouteData.stops.length;
                playHalteMarquee();
            });

            // Listener Pop-out Window
            detachCheck.addEventListener('change', handlePopOut);
        }

        // Logika Pop-out Window (Terlepas menjadi halaman terpisah)
        function handlePopOut() {
            if (detachCheck.checked) {
                // Membuka jendela pop-up baru
                popWindow = window.open('', 'PIDS_Popout', 'width=1200,height=200,menubar=no,toolbar=no,location=no,status=no');
                
                if (popWindow) {
                    const styles = document.getElementById('main-styles').outerHTML;
                    // Tulis struktur dasar HTML pada window Pop-out
                    popWindow.document.write(`
                        <html>
                        <head>
                            <title>PIDS Display Panel</title>
                            ${styles}
                            <style>
                                body { background-color: #111; display: flex; align-items: center; justify-content: center; height: 100vh; overflow: hidden; margin: 0; padding: 20px; box-sizing: border-box; }
                                #pids-container { position: relative; border-bottom: none; box-shadow: none; top: auto; z-index: 1; border-radius: 8px; }
                            </style>
                        </head>
                        <body>
                        </body>
                        </html>
                    `);
                    popWindow.document.close();
                    
                    // Pindahkan Node DOM asli (pidsContainer) dari Induk ke Pop-out (Ini tidak memutuskan referensi JS kita)
                    popWindow.document.body.appendChild(pidsContainer);
                    
                    // Dengarkan resize pada pop-out
                    popWindow.addEventListener('resize', () => startMarquee());
                    
                    // Jika Pop-out ditutup paksa oleh pengguna, kembalikan pidsContainer ke halaman Induk
                    popWindow.addEventListener('beforeunload', () => {
                        document.body.insertBefore(pidsContainer, pidsAnchor.nextSibling);
                        detachCheck.checked = false;
                        popWindow = null;
                        startMarquee(); // Reset Marquee untuk DOM Induk
                    });

                    // Restart Marquee untuk mengukur ulang lebar layar di Pop-out
                    setTimeout(() => startMarquee(), 100);
                } else {
                    alert("Pop-up diblokir oleh peramban. Tolong izinkan pop-up pada situs ini untuk menggunakan fitur Pop-out.");
                    detachCheck.checked = false;
                }
            } else {
                // Jika checkbox di-uncheck, tutup pop-out yang akan mentrigger 'beforeunload' event di atas
                if (popWindow && !popWindow.closed) {
                    popWindow.close(); 
                }
            }
        }

        // Animasi & Tampilan
        function updateDisplayContent() {
            if (displayMode === 'Custom') {
                staticTextEl.textContent = customStaticTextInput.value || " ";
                runningTextEl.textContent = customTextInput.value || " ";
                startMarquee();
            } else {
                if (activeRouteData) {
                    staticTextEl.textContent = activeRouteData.static_text;
                } else {
                    staticTextEl.textContent = "N/A";
                }

                if (displayMode === 'Mode Rute') {
                    runningTextEl.textContent = activeRouteData ? activeRouteData.title : "TIDAK ADA RUTE AKTIF";
                    startMarquee();
                } else if (displayMode === 'Mode Halte') {
                    if (activeRouteData && activeRouteData.stops.length > 0) {
                        if (currentStopIndex >= activeRouteData.stops.length) currentStopIndex = 0;
                        playHalteMarquee();
                    } else {
                        runningTextEl.textContent = "BELUM ADA HALTE";
                        currentStopInfo.textContent = "";
                        startMarquee();
                    }
                }
            }
        }

        function playHalteMarquee() {
            const stops = activeRouteData.stops;
            const isLastStop = (currentStopIndex === stops.length - 1);
            
            const prefix = isLastStop ? "Tujuan Akhir: " : "Menuju ";
            
            runningTextEl.textContent = prefix + stops[currentStopIndex].name;
            currentStopInfo.textContent = `(${currentStopIndex + 1}/${stops.length})`;
            startMarquee();
        }

        function startMarquee() {
            cancelAnimationFrame(animId);
            const containerWidth = runningWrapper.offsetWidth;
            animX = containerWidth;
            lastTime = performance.now();
            
            function animate(time) {
                const delta = (time - lastTime) / 1000;
                lastTime = time;
                
                const textWidth = runningTextEl.offsetWidth;
                animX -= speedPxPerSec * delta;
                
                if (animX < -textWidth) {
                    animX = containerWidth;
                }
                
                runningTextEl.style.transform = `translateX(${animX}px)`;
                animId = requestAnimationFrame(animate);
            }
            
            animId = requestAnimationFrame(animate);
        }

        // AJAX / Data CRUD
        async function fetchRoutes() {
            try {
                const response = await fetch('/api/routes');
                const data = await response.json();
                activeRouteData = data.active_route;
                renderTable(data.routes);
                updateDisplayContent();
            } catch (err) {
                console.error("Gagal mengambil data rute", err);
            }
        }

        function renderTable(routes) {
            const tbody = document.getElementById('routes-table-body');
            tbody.innerHTML = '';
            routes.forEach(route => {
                const tr = document.createElement('tr');
                tr.innerHTML = `
                    <td>
                        <input type="radio" name="active_route" 
                               onchange="setActiveRoute(${route.id})" 
                               ${route.is_active ? 'checked' : ''}>
                    </td>
                    <td>${route.title}</td>
                    <td>${route.static_text}</td>
                    <td>${route.stops.length}</td>
                    <td>
                        <button type="button" onclick='editRoute(${JSON.stringify(route)})'>Edit</button>
                        <button type="button" class="btn-danger" onclick="deleteRoute(${route.id})">Hapus</button>
                    </td>
                `;
                tbody.appendChild(tr);
            });
        }

        async function setActiveRoute(id) {
            await fetch(`/api/routes/${id}/set-active`, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrfToken }
            });
            fetchRoutes();
        }

        async function deleteRoute(id) {
            if(!confirm('Hapus rute ini?')) return;
            await fetch(`/api/routes/${id}`, {
                method: 'DELETE',
                headers: { 'X-CSRF-TOKEN': csrfToken }
            });
            fetchRoutes();
        }

        function addStopField(name = '') {
            const container = document.getElementById('stops-container');
            const div = document.createElement('div');
            div.className = 'stop-item';
            div.innerHTML = `
                <button type="button" onclick="moveUp(this)">↑</button>
                <button type="button" onclick="moveDown(this)">↓</button>
                <input type="text" class="stop-input" value="${name}" required placeholder="Nama Halte">
                <button type="button" class="btn-danger" onclick="this.parentElement.remove()">X</button>
            `;
            container.appendChild(div);
        }

        function moveUp(btn) {
            const item = btn.closest('.stop-item');
            const prev = item.previousElementSibling;
            if (prev) item.parentNode.insertBefore(item, prev);
        }

        function moveDown(btn) {
            const item = btn.closest('.stop-item');
            const next = item.nextElementSibling;
            if (next) item.parentNode.insertBefore(next, item);
        }

        function resetForm() {
            document.getElementById('route-form').reset();
            document.getElementById('form-route-id').value = '';
            document.getElementById('stops-container').innerHTML = '';
            document.getElementById('btn-save-route').textContent = 'Simpan Rute';
        }

        function editRoute(route) {
            resetForm();
            document.getElementById('form-route-id').value = route.id;
            document.getElementById('form-title').value = route.title;
            document.getElementById('form-static').value = route.static_text;
            document.getElementById('btn-save-route').textContent = 'Update Rute';
            
            route.stops.forEach(stop => addStopField(stop.name));
            window.scrollTo({ top: document.querySelector('.panel:nth-child(2)').offsetTop, behavior: 'smooth' });
        }

        document.getElementById('route-form').addEventListener('submit', async (e) => {
            e.preventDefault();
            const id = document.getElementById('form-route-id').value;
            const title = document.getElementById('form-title').value;
            const static_text = document.getElementById('form-static').value;
            
            const stopInputs = document.querySelectorAll('.stop-input');
            const stops = Array.from(stopInputs).map(input => input.value);
            
            const payload = { title, static_text, stops };
            const method = id ? 'PUT' : 'POST';
            const url = id ? `/api/routes/${id}` : '/api/routes';

            try {
                const response = await fetch(url, {
                    method: method,
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify(payload)
                });
                
                if (response.ok) {
                    resetForm();
                    fetchRoutes();
                } else {
                    const err = await response.json();
                    alert('Gagal menyimpan: ' + (err.message || 'Cek inputan Anda'));
                }
            } catch (err) {
                console.error(err);
            }
        });

        // Event saat window utama diresize, ukuran marquee harus di-kalkulasi ulang
        window.addEventListener('resize', () => startMarquee());
    </script>
</body>
</html>