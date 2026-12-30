<x-admin::layouts>
    <x-slot:title>
        Attendance & Location Tracking
    </x-slot>

    <div class="flex items-center justify-between gap-4 max-sm:flex-wrap">
        <p class="text-xl font-bold text-gray-800 dark:text-white">
            Attendance & Location Tracking
        </p>
    </div>

    <div class="mt-3.5">

        <link rel="stylesheet"
              href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
        
        <style>
            /* Force map to be visible */
            #location-map {
                height: 400px !important;
                width: 100% !important;
                min-height: 400px !important;
                max-height: 400px !important;
                border-radius: 12px;
                background-color: #e0e0e0;
                position: relative;
                z-index: 1;
                display: block !important;
                visibility: visible !important;
                overflow: hidden;
            }

            .leaflet-container {
                height: 100% !important;
                width: 100% !important;
                background: #e0e0e0;
                z-index: 1;
            }
            
            .tracking-active {
                animation: pulse 1.5s infinite;
            }
            
            @keyframes pulse {
                0% { opacity: 1; }
                50% { opacity: 0.7; }
                100% { opacity: 1; }
            }
            
            .map-fallback {
                display: flex;
                align-items: center;
                justify-content: center;
                height: 400px;
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                color: white;
                flex-direction: column;
                border-radius: 12px;
                position: absolute;
                top: 0;
                left: 0;
                right: 0;
                z-index: 10;
            }
            
            .primary-button {
                background-color: #3b82f6;
                color: white;
                padding: 8px 24px;
                border-radius: 8px;
                font-weight: 600;
                transition: background-color 0.3s;
            }

            .primary-button:hover {
                background-color: #2563eb;
            }

            .working-hours-positive {
                color: #10b981;
            }

            .live-counter {
                font-family: monospace;
                font-size: 2rem;
                font-weight: bold;
            }
            
            .blink {
                animation: blink-animation 1s steps(5, start) infinite;
            }
            
            @keyframes blink-animation {
                to {
                    visibility: hidden;
                }
            }
        </style>

        <div id="attendance-dashboard">

            <!-- STATUS CARD -->
            <div class="box-shadow rounded bg-white p-6 dark:bg-gray-900">

                <h2 class="mb-4 text-xl font-bold text-gray-800 dark:text-white">
                    Today's Attendance
                </h2>

                <div id="status-text"
                     class="mb-4 text-gray-600 dark:text-gray-400">
                    Loading...
                </div>

                <div id="stats-grid"
                     class="mb-4 grid grid-cols-2 gap-4 rounded-lg bg-gray-100 p-4 dark:bg-gray-800"
                     style="display:none;">

                    <div class="text-center">
                        <div class="text-sm text-gray-600 dark:text-gray-400">
                            Working Hours
                        </div>

                        <div id="working-hours"
                             class="live-counter text-2xl font-bold text-gray-800 dark:text-white">
                            0.00 hrs
                        </div>
                    </div>

                    <div class="text-center">
                        <div class="text-sm text-gray-600 dark:text-gray-400">
                            Break Time
                        </div>

                        <div id="break-minutes"
                             class="text-2xl font-bold text-gray-800 dark:text-white">
                            0 mins
                        </div>
                    </div>
                </div>

                <div id="action-buttons"
                     class="flex justify-center gap-2"></div>

                <div id="warning-alert"
                     class="mt-4 hidden rounded-lg bg-yellow-100 p-3 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-200">
                </div>
            </div>

            <!-- MAP CARD -->
            <div class="box-shadow mt-3.5 rounded bg-white p-4 dark:bg-gray-900" style="position: relative; min-height: 450px;">

                <h3 class="mb-4 text-base font-semibold text-gray-800 dark:text-white">
                    Current Location
                    <span id="tracking-status" class="ml-2 text-xs text-gray-500"></span>
                </h3>

                <div id="map-container" style="position: relative; min-height: 400px;">
                    <div id="location-map" style="height: 400px; width: 100%; border-radius: 12px; background-color: #e0e0e0;"></div>
                    <div id="map-fallback" class="map-fallback" style="display: none;">
                        <div style="font-size: 48px;">🗺️</div>
                        <div class="mt-2 font-semibold">Loading map...</div>
                        <div class="mt-1 text-sm">Please wait while map loads</div>
                    </div>
                </div>
                
                <div class="mt-3 flex gap-2 justify-center flex-wrap">
                    <button onclick="refreshLocation()" 
                            class="rounded-lg bg-blue-600 px-4 py-2 text-sm text-white hover:bg-blue-700 transition-colors">
                        📍 Refresh Location
                    </button>
                    <button onclick="forceMapRedraw()" 
                            class="rounded-lg bg-green-600 px-4 py-2 text-sm text-white hover:bg-green-700 transition-colors">
                        🔄 Force Redraw Map
                    </button>
                </div>
                
                <div id="map-debug-info" class="mt-2 text-xs text-gray-500 text-center"></div>
            </div>

            <!-- HISTORY -->
            <div class="box-shadow mt-3.5 rounded bg-white p-4 dark:bg-gray-900"
                 id="history-card"
                 style="display:none;">

                <h3 class="mb-4 text-base font-semibold text-gray-800 dark:text-white">
                    Recent Location History
                </h3>

                <div id="location-timeline"
                     class="max-h-96 overflow-y-auto space-y-2"></div>
            </div>

        </div>
    </div>

    @pushOnce('scripts')

        <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
        
        <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

        <meta name="csrf-token" content="{{ csrf_token() }}">

        <script>

            let trackingInterval = null;
            let currentMap = null;
            let currentMarker = null;
            let currentStatus = null;
            let mapRedrawCount = 0;
            
            // Live counter variables
            let liveWorkingSeconds = 0;
            let liveBreakSeconds = 0;
            let liveCounterInterval = null;
            let sessionStartTime = null;
            let currentBreakStartTime = null;
            let totalBreakSeconds = 0;
            let isOnBreak = false;

            $(document).ready(function () {
                console.log('Document ready, initializing...');
                showDebugInfo('Page loaded, attempting to load map...');
                
                // Show fallback message
                $('#map-fallback').show();
                
                // Initialize map
                setTimeout(() => {
                    initMapWithRetry();
                }, 100);
                
                // Load initial status
                loadStatus();
                
                // Refresh status every 30 seconds for location updates only
                setInterval(loadStatus, 30000);
                
                // Force map redraw on window resize
                $(window).on('resize', function() {
                    if (currentMap) {
                        setTimeout(() => {
                            currentMap.invalidateSize();
                        }, 200);
                    }
                });
            });

            function showDebugInfo(message) {
                console.log(message);
                $('#map-debug-info').html(message);
                setTimeout(() => {
                    if ($('#map-debug-info').html() === message) {
                        $('#map-debug-info').fadeOut(3000, function() {
                            $(this).html('').show();
                        });
                    }
                }, 5000);
            }

            function forceMapRedraw() {
                mapRedrawCount++;
                showDebugInfo(`Force redrawing map (attempt ${mapRedrawCount})...`);
                
                if (currentMap) {
                    setTimeout(() => {
                        currentMap.invalidateSize(true);
                        showDebugInfo('Map redraw forced');
                        $('#map-fallback').fadeOut();
                    }, 100);
                } else {
                    showDebugInfo('Map not initialized, reinitializing...');
                    initMapWithRetry();
                }
            }

            function initMapWithRetry() {
                try {
                    initMap();
                } catch (error) {
                    console.error('Map init failed:', error);
                    setTimeout(initMapWithRetry, 1500);
                }
            }

            function initMap() {
                console.log('Initializing map...');
                
                const mapElement = document.getElementById('location-map');
                if (!mapElement) {
                    console.error('Map element not found');
                    return false;
                }
                
                if (typeof L === 'undefined') {
                    console.error('Leaflet not loaded');
                    return false;
                }
                
                if (currentMap !== null) {
                    currentMap.remove();
                    currentMap = null;
                }
                
                mapElement.innerHTML = '';
                mapElement.style.display = 'block';
                mapElement.style.height = '400px';
                mapElement.style.width = '100%';
                
                const defaultCenter = [28.6139, 77.2090];
                
                try {
                    currentMap = L.map('location-map', {
                        center: defaultCenter,
                        zoom: 13,
                        zoomControl: true
                    });
                    
                    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                        attribution: '&copy; OpenStreetMap contributors',
                        maxZoom: 19
                    }).addTo(currentMap);
                    
                    currentMarker = L.marker(defaultCenter).addTo(currentMap)
                        .bindPopup('📍 Current Location<br>Waiting for location...');
                    
                    console.log('Map initialized successfully');
                    
                    setTimeout(() => {
                        if (currentMap) {
                            currentMap.invalidateSize();
                        }
                    }, 100);
                    
                    $('#map-fallback').fadeOut();
                    return true;
                } catch (error) {
                    console.error('Error creating map:', error);
                    return false;
                }
            }

            function updateMap(lat, lng) {
                if (!currentMap || !lat || !lng) return;
                
                lat = parseFloat(lat);
                lng = parseFloat(lng);
                
                if (isNaN(lat) || isNaN(lng)) return;
                
                try {
                    if (currentMarker) {
                        currentMarker.setLatLng([lat, lng]);
                        currentMarker.bindPopup(`
                            <b>📍 Current Location</b><br>
                            Lat: ${lat.toFixed(6)}<br>
                            Lng: ${lng.toFixed(6)}<br>
                            Time: ${new Date().toLocaleTimeString()}
                        `).openPopup();
                    }
                    
                    currentMap.setView([lat, lng], 15);
                    setTimeout(() => currentMap.invalidateSize(), 100);
                } catch (error) {
                    console.error('Error updating map:', error);
                }
            }

            function refreshLocation() {
                getCurrentLocation(function(loc) {
                    if (loc && loc.latitude && loc.longitude) {
                        updateMap(loc.latitude, loc.longitude);
                        showToast('📍 Location refreshed', 'success');
                    }
                });
            }

            function showToast(message, type = 'info') {
                const toast = $(`
                    <div class="fixed bottom-4 right-4 z-50 rounded-lg px-4 py-2 text-white shadow-lg" 
                         style="background-color: ${type === 'success' ? '#10b981' : type === 'error' ? '#ef4444' : '#3b82f6'}">
                        ${message}
                    </div>
                `);
                $('body').append(toast);
                setTimeout(() => toast.fadeOut(300, () => toast.remove()), 3000);
            }

            // ============ LIVE WORKING HOURS COUNTER ============
            
            function startLiveCounter(startTime, initialBreakSeconds = 0, onBreak = false) {
                // Stop any existing counter
                if (liveCounterInterval) {
                    clearInterval(liveCounterInterval);
                    liveCounterInterval = null;
                }
                
                sessionStartTime = new Date(startTime);
                totalBreakSeconds = initialBreakSeconds;
                isOnBreak = onBreak;
                
                // Update every second
                liveCounterInterval = setInterval(updateLiveWorkingHours, 1000);
                updateLiveWorkingHours(); // Immediate update
                
                console.log('Live counter started', { sessionStartTime, totalBreakSeconds, isOnBreak });
            }

             function updateLiveWorkingHours() {
                if (!sessionStartTime) return;
                
                const now = new Date();
                
                // Calculate total elapsed seconds since start
                let totalElapsedSeconds = Math.floor((now - sessionStartTime) / 1000);
                if (totalElapsedSeconds < 0) totalElapsedSeconds = 0;
                
                // Calculate current break seconds (including current break if active)
                let currentBreakSeconds = totalBreakSeconds;
                if (isOnBreak && currentBreakStartTime) {
                    const currentBreakDuration = Math.floor((now - currentBreakStartTime) / 1000);
                    if (currentBreakDuration > 0) {
                        currentBreakSeconds += currentBreakDuration;
                    }
                }
                
                // Calculate worked seconds (never negative)
                let workedSeconds = Math.max(0, totalElapsedSeconds - currentBreakSeconds);
                let workedHours = workedSeconds / 3600;
                
                // Update working hours display
                $('#working-hours').text(workedHours.toFixed(2) + ' hrs');
                
                // Update break minutes display (never negative)
                let breakMinutes = Math.floor(Math.max(0, currentBreakSeconds) / 60);
                $('#break-minutes').text(breakMinutes + ' mins');
                
                // Add visual indicator when on break
                if (isOnBreak) {
                    $('#break-minutes').addClass('blink');
                } else {
                    $('#break-minutes').removeClass('blink');
                }
            }
            
            // function updateLiveWorkingHours() {
            //     if (!sessionStartTime) return;
                
            //     const now = new Date();
            //     let totalWorkSeconds = Math.floor((now - sessionStartTime) / 1000);
                
            //     // Subtract break time
            //     let effectiveBreakSeconds = totalBreakSeconds;
                
            //     // If currently on break, add the current break duration
            //     if (isOnBreak && currentBreakStartTime) {
            //         const currentBreakDuration = Math.floor((now - currentBreakStartTime) / 1000);
            //         effectiveBreakSeconds += currentBreakDuration;
            //     }
                
            //     let workedSeconds = Math.max(0, totalWorkSeconds - effectiveBreakSeconds);
            //     let workedHours = workedSeconds / 3600;
                
            //     // Update display
            //     $('#working-hours').text(workedHours.toFixed(2) + ' hrs');
                
            //     // Update break minutes display
            //     let breakMinutes = Math.floor(effectiveBreakSeconds / 60);
            //     $('#break-minutes').text(breakMinutes + ' mins');
            // }
            
            function addBreakTime(breakSeconds) {
                totalBreakSeconds += breakSeconds;
                console.log(`Added ${breakSeconds} seconds to break time. Total: ${totalBreakSeconds}`);
                updateLiveWorkingHours();
            }
            
            function startBreak() {
                if (!isOnBreak) {
                    currentBreakStartTime = new Date();
                    isOnBreak = true;
                    console.log('Break started at:', currentBreakStartTime);
                    updateLiveWorkingHours();
                }
            }
            
            function endBreak() {
                if (isOnBreak && currentBreakStartTime) {
                    const breakDuration = Math.floor((new Date() - currentBreakStartTime) / 1000);
                    totalBreakSeconds += breakDuration;
                    isOnBreak = false;
                    currentBreakStartTime = null;
                    console.log(`Break ended. Duration: ${breakDuration} seconds. Total break: ${totalBreakSeconds}`);
                    updateLiveWorkingHours();
                }
            }
            
            function stopLiveCounter() {
                if (liveCounterInterval) {
                    clearInterval(liveCounterInterval);
                    liveCounterInterval = null;
                }
                console.log('Live counter stopped');
            }
            
            function getTotalWorkingHoursFromLiveCounter() {
                if (!sessionStartTime) return 0;
                
                const now = new Date();
                let totalWorkSeconds = Math.floor((now - sessionStartTime) / 1000);
                let workedSeconds = Math.max(0, totalWorkSeconds - totalBreakSeconds);
                return workedSeconds / 3600;
            }

            // ============ ATTENDANCE FUNCTIONS ============

            function loadStatus() {
                console.log('Loading status...');
                
                $.ajax({
                    url: '/admin/attendance/status',
                    method: 'GET',
                    timeout: 10000,
                    success: function (data) {
                        console.log('Status loaded:', data);
                        currentStatus = data;
                        
                        if (data.has_started) {
                            $('#stats-grid').show();
                            
                            if (data.status === 'active') {
                                $('#status-text').html('✅ <strong>Currently Working</strong> 🟢');
                                $('#tracking-status').html('🟢 Live Tracking Active');
                                
                                // Start or restart live counter with server data
                                if (data.start_time) {
                                    // Calculate break seconds from server
                                    const serverBreakSeconds = (data.total_break_minutes || 0) * 60;
                                    
                                    startLiveCounter(data.start_time, serverBreakSeconds, false);
                                    
                                    // Clear any pending break state
                                    isOnBreak = false;
                                    currentBreakStartTime = null;
                                }
                                
                                if (!trackingInterval) {
                                    startTracking();
                                }
                            } else if (data.status === 'paused') {
                                $('#status-text').html('⏸ <strong>On Break</strong> ⏸');
                                $('#tracking-status').html('⏸ Tracking Paused');
                                
                                // Start counter with break state
                                if (data.start_time) {
                                    const serverBreakSeconds = (data.total_break_minutes || 0) * 60;
                                    startLiveCounter(data.start_time, serverBreakSeconds, true);
                                }
                                
                                stopTracking();
                            } else if (data.status === 'completed') {
                                $('#status-text').html('✅ <strong>Day Completed</strong> 📅');
                                $('#tracking-status').html('📅 Day Completed');
                                stopLiveCounter();
                                stopTracking();
                            }

                            // Update break minutes display from server (for accuracy)
                            let breakMinutes = Math.max(0, parseInt(data.total_break_minutes) || 0);
                            $('#break-minutes').text(breakMinutes + ' mins');

                            if (data.fake_gps_detected) {
                                $('#warning-alert').html('⚠️ Fake GPS detected!').show();
                            } else {
                                $('#warning-alert').hide();
                            }

                            // Update map from database
                            if (data.current_location && data.current_location.latitude && data.current_location.longitude) {
                                updateMap(data.current_location.latitude, data.current_location.longitude);
                            } else if (data.recent_locations && data.recent_locations.length > 0) {
                                const latestLocation = data.recent_locations[0];
                                if (latestLocation) {
                                    updateMap(latestLocation.latitude, latestLocation.longitude);
                                }
                            }

                            // Display location history
                            if (data.recent_locations && data.recent_locations.length) {
                                const $timeline = $('#location-timeline').empty();
                                
                                data.recent_locations.forEach(function (loc) {
                                    const date = new Date(loc.tracked_at);
                                    const timeStr = date.toLocaleTimeString();
                                    const dateStr = date.toLocaleDateString();
                                    
                                    $timeline.append(`
                                        <div class="border-b border-gray-200 py-3 dark:border-gray-700 hover:bg-gray-50 cursor-pointer" 
                                             onclick="viewLocationOnMap(${loc.latitude}, ${loc.longitude})">
                                            <div class="flex items-start gap-3">
                                                <div class="flex-shrink-0">
                                                    <div class="text-sm font-semibold text-gray-600">${timeStr}</div>
                                                    <div class="text-xs text-gray-400">${dateStr}</div>
                                                </div>
                                                <div class="flex-grow">
                                                    <div class="text-sm text-gray-800">📍 ${loc.address || 'Location Tracked'}</div>
                                                    <div class="text-xs text-gray-500 mt-1">
                                                        Lat: ${parseFloat(loc.latitude).toFixed(6)} | Lng: ${parseFloat(loc.longitude).toFixed(6)}
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    `);
                                });
                                
                                $('#history-card').show();
                            }

                            updateButtons(data.status);
                        } else {
                            $('#stats-grid').hide();
                            $('#history-card').hide();
                            $('#status-text').html('📅 <strong>Ready to start your day</strong>');
                            $('#tracking-status').html('⚪ Not Started');
                            $('#action-buttons').html(`
                                <button class="rounded-lg bg-green-600 px-6 py-2 font-semibold text-white hover:bg-green-700"
                                        onclick="startDay()">
                                    ▶ Start Day
                                </button>
                            `);
                        }
                    },
                    error: function(xhr, status, error) {
                        console.error('Error loading status:', error);
                        $('#status-text').html('⚠️ Error loading status. Please refresh the page.');
                    }
                });
            }

            function viewLocationOnMap(lat, lng) {
                if (currentMap) {
                    updateMap(lat, lng);
                    showToast('📍 Location shown on map', 'success');
                }
            }

            function updateButtons(status) {
                const $buttons = $('#action-buttons').empty();

                if (status === 'active') {
                    $buttons.append(`
                        <button class="rounded-lg px-6 py-2 font-semibold text-white" style="background:#ff9800" onclick="pauseBreak()">
                            ⏸ Take Break
                        </button>
                        <button class="rounded-lg bg-red-600 px-6 py-2 font-semibold text-white hover:bg-red-700" onclick="endDay()">
                            ⏹ End Day
                        </button>
                    `);
                } else if (status === 'paused') {
                    $buttons.append(`
                        <button class="rounded-lg bg-blue-600 px-6 py-2 font-semibold text-white hover:bg-blue-700" onclick="resumeBreak()">
                            ▶ Resume Work
                        </button>
                        <button class="rounded-lg bg-red-600 px-6 py-2 font-semibold text-white hover:bg-red-700" onclick="endDay()">
                            ⏹ End Day
                        </button>
                    `);
                }
            }

            function getCurrentLocation(callback) {
                if (!navigator.geolocation) {
                    showToast('Geolocation not supported', 'error');
                    callback(null);
                    return;
                }

                $('#tracking-status').html('🟡 Getting location...');
                
                navigator.geolocation.getCurrentPosition(
                    function (pos) {
                        const location = {
                            latitude: pos.coords.latitude,
                            longitude: pos.coords.longitude,
                            accuracy: pos.coords.accuracy,
                            timestamp: new Date().toISOString()
                        };
                        $('#tracking-status').html('🟢 Location Available');
                        callback(location);
                    },
                    function (error) {
                        let errorMsg = 'Location error';
                        if (error.code === error.PERMISSION_DENIED) errorMsg = 'Location permission denied';
                        else if (error.code === error.TIMEOUT) errorMsg = 'Location timeout';
                        showToast(errorMsg, 'error');
                        $('#tracking-status').html('❌ Location Error');
                        callback(null);
                    },
                    { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
                );
            }

            function startDay() {
                getCurrentLocation(function (loc) {
                    if (!loc) {
                        showToast('Cannot get location', 'error');
                        return;
                    }

                    updateMap(loc.latitude, loc.longitude);

                    $.ajax({
                        url: '/admin/attendance/start-day',
                        method: 'POST',
                        data: loc,
                        timeout: 10000,
                        headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                        success: function (response) {
                            showToast('Day started!', 'success');
                            loadStatus();
                            startTracking();
                        },
                        error: function() {
                            showToast('Error starting day', 'error');
                        }
                    });
                });
            }

            function trackLocation() {
                getCurrentLocation(function (loc) {
                    if (!loc) return;
                    
                    updateMap(loc.latitude, loc.longitude);
                    
                    // Also send current live working hours to server
                    const currentHours = getTotalWorkingHoursFromLiveCounter();
                    
                    $.ajax({
                        url: '/admin/attendance/track',
                        method: 'POST',
                        data: {
                            ...loc,
                            working_hours: currentHours
                        },
                        timeout: 10000,
                        headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                        success: function(response) {
                            console.log('Location tracked, working hours:', currentHours);
                        },
                        error: function(xhr) {
                            console.error('Track error:', xhr);
                        }
                    });
                });
            }

            function startTracking() {
                stopTracking();
                setTimeout(trackLocation, 1000);
                trackingInterval = setInterval(trackLocation, 60000);
                console.log('Tracking started');
            }

            function stopTracking() {
                if (trackingInterval) {
                    clearInterval(trackingInterval);
                    trackingInterval = null;
                }
                console.log('Tracking stopped');
            }

            function pauseBreak() {
                // Start break in live counter
                startBreak();
                
                $.ajax({
                    url: '/admin/attendance/pause',
                    method: 'POST',
                    timeout: 10000,
                    headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                    success: function () {
                        showToast('Break started', 'success');
                        stopTracking();
                        loadStatus();
                    },
                    error: function() {
                        showToast('Error taking break', 'error');
                    }
                });
            }

            function resumeBreak() {
                // End break in live counter
                endBreak();
                
                getCurrentLocation(function (loc) {
                    $.ajax({
                        url: '/admin/attendance/resume',
                        method: 'POST',
                        data: loc || {},
                        timeout: 10000,
                        headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                        success: function () {
                            if (loc) updateMap(loc.latitude, loc.longitude);
                            showToast('Resumed work', 'success');
                            loadStatus();
                            startTracking();
                        },
                        error: function() {
                            showToast('Error resuming work', 'error');
                        }
                    });
                });
            }

            function endDay() {
                if (!confirm('End your work day?')) return;
                
                // Calculate final working hours from live counter
                const finalHours = getTotalWorkingHoursFromLiveCounter();
                
                getCurrentLocation(function (loc) {
                    $.ajax({
                        url: '/admin/attendance/end-day',
                        method: 'POST',
                        data: { ...(loc || {}), working_hours: finalHours },
                        timeout: 10000,
                        headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                        success: function (res) {
                            showToast(`Day ended! Hours: ${finalHours.toFixed(2)}`, 'success');
                            stopLiveCounter();
                            stopTracking();
                            setTimeout(() => location.reload(), 2000);
                        },
                        error: function() {
                            showToast('Error ending day', 'error');
                        }
                    });
                });
            }

            // Expose functions globally
            window.refreshLocation = refreshLocation;
            window.forceMapRedraw = forceMapRedraw;
            window.startDay = startDay;
            window.pauseBreak = pauseBreak;
            window.resumeBreak = resumeBreak;
            window.endDay = endDay;
            window.viewLocationOnMap = viewLocationOnMap;

        </script>

    @endPushOnce

</x-admin::layouts>