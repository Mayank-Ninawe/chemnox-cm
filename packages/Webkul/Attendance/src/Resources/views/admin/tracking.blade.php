<x-admin::layouts>
    <x-slot:title>
        Live Employee Tracking
    </x-slot>

    <!-- Page Header -->
    <div class="flex items-center justify-between gap-4 max-sm:flex-wrap">
        <p class="text-xl font-bold text-gray-800 dark:text-white">
            Live Employee Tracking
        </p>

        <div class="flex items-center gap-x-2.5">
            <a 
                href="{{ route('admin.attendance.export') }}" 
                class="primary-button"
            >
                Export Report
            </a>
        </div>
    </div>

    <!-- Main Content -->
    <div class="mt-3.5">
        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
        
        <style>
            /* Fix for route panel z-index */
            .route-panel {
                position: fixed;
                right: 0;
                top: 0;
                z-index: 99999 !important; /* Very high z-index to appear above everything */
                height: 100vh;
                width: 400px;
                background: white;
                box-shadow: -2px 0 8px rgba(0, 0, 0, 0.15);
                transition: transform 0.3s ease;
                transform: translateX(100%);
            }
            
            .dark .route-panel {
                background: rgb(31, 41, 55);
            }
            
            .route-panel.show {
                transform: translateX(0);
            }
            
            .route-panel-overlay {
                position: fixed;
                top: 0;
                left: 0;
                right: 0;
                bottom: 0;
                background: rgba(0, 0, 0, 0.5);
                z-index: 99998 !important;
                display: none;
            }
            
            .route-panel-overlay.show {
                display: block;
            }
            
            /* Ensure panel header stays on top */
            .route-panel-header {
                position: sticky;
                top: 0;
                background: inherit;
                z-index: 10;
                border-bottom: 1px solid #e5e7eb;
            }
            
            .dark .route-panel-header {
                border-bottom-color: #374151;
            }
            
            .route-panel-content {
                height: calc(100vh - 70px);
                overflow-y: auto;
            }
            
            /* Close button styling */
            .route-panel-close {
                cursor: pointer;
                font-size: 28px;
                font-weight: bold;
                background: none;
                border: none;
                color: #6b7280;
                transition: color 0.2s;
                width: 40px;
                height: 40px;
                display: flex;
                align-items: center;
                justify-content: center;
                border-radius: 8px;
            }
            
            .route-panel-close:hover {
                color: #ef4444;
                background-color: #f3f4f6;
            }
            
            .dark .route-panel-close:hover {
                background-color: #374151;
            }
            
            .custom-marker {
                background: transparent;
                border: none;
            }
            
            .employee-card {
                transition: all 0.3s ease;
            }
            
            .employee-card:hover {
                transform: translateY(-2px);
            }
            
            .pulse {
                animation: pulse-animation 2s infinite;
            }
            
            @keyframes pulse-animation {
                0% { box-shadow: 0 0 0 0 rgba(34, 197, 94, 0.7); }
                70% { box-shadow: 0 0 0 10px rgba(34, 197, 94, 0); }
                100% { box-shadow: 0 0 0 0 rgba(34, 197, 94, 0); }
            }
            
            .pulse-red {
                animation: pulse-red-animation 2s infinite;
            }
            
            @keyframes pulse-red-animation {
                0% { box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.7); }
                70% { box-shadow: 0 0 0 10px rgba(239, 68, 68, 0); }
                100% { box-shadow: 0 0 0 0 rgba(239, 68, 68, 0); }
            }
            
            /* Fix for map marker z-index */
            .leaflet-marker-pane {
                z-index: 500 !important;
            }
            
            .leaflet-popup-pane {
                z-index: 600 !important;
            }
        </style>
        
        <!-- Stats Cards -->
        <div class="grid grid-cols-1 gap-2.5 md:grid-cols-3" id="stats"></div>
        
        <!-- Employee List -->
        <div class="box-shadow mt-3.5 rounded bg-white p-4 dark:bg-gray-900">
            <div class="mb-4 flex items-center justify-between">
                <p class="text-base font-semibold text-gray-800 dark:text-white">
                    Field Employees
                </p>
                <button onclick="refreshData()" class="rounded-lg bg-blue-600 px-3 py-1 text-sm text-white hover:bg-blue-700">
                    🔄 Refresh
                </button>
            </div>
            <div class="employee-grid" id="employee-list"></div>
        </div>
        
        <!-- Map Section -->
        <div class="box-shadow mt-3.5 rounded bg-white p-4 dark:bg-gray-900">
            <p class="mb-4 text-base font-semibold text-gray-800 dark:text-white">
                Live Location Map
            </p>
            <div id="admin-map" style="height: 500px; border-radius: 12px; background-color: #f0f0f0;"></div>
        </div>
        
        <!-- Alerts Panel -->
        <div class="box-shadow mt-3.5 rounded bg-white p-4 dark:bg-gray-900">
            <p class="mb-4 text-base font-semibold text-gray-800 dark:text-white">
                Fake GPS Alerts
            </p>
            <div id="alerts-list" class="max-h-64 overflow-y-auto"></div>
        </div>
    </div>

    <!-- Route Panel Overlay -->
    <div id="route-panel-overlay" class="route-panel-overlay" onclick="closeRoutePanel()"></div>
    
    <!-- Route Panel Modal -->
    <div id="route-panel" class="route-panel">
        <div class="route-panel-header p-4">
            <div class="flex items-center justify-between">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white" id="route-name"></h3>
                <button class="route-panel-close" onclick="closeRoutePanel()">×</button>
            </div>
        </div>
        <div class="route-panel-content p-4">
            <div class="mb-4 flex gap-2">
                <input type="date" id="route-date" class="flex-1 rounded-lg border p-2 dark:bg-gray-700 dark:border-gray-600">
                <button class="rounded-lg bg-blue-600 px-4 py-2 text-white hover:bg-blue-700" onclick="loadRoute()">Load Route</button>
            </div>
            <div id="route-details"></div>
            <div id="route-timeline" class="mt-4"></div>
        </div>
    </div>

    @pushOnce('scripts')
        <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
        <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
        <meta name="csrf-token" content="{{ csrf_token() }}">
        
        <script>
            let adminMap = null;
            let markers = [];
            let currentUserId = null;
            let refreshInterval = null;
            let markerLayer = null;
            
            $(document).ready(function() {
                console.log('Admin tracking page loaded');
                
                // Initialize map with retry
                setTimeout(() => {
                    initAdminMap();
                }, 500);
                
                // Load initial data
                loadEmployees();
                loadAlerts();
                
                // Auto refresh every 30 seconds
                refreshInterval = setInterval(() => {
                    loadEmployees();
                    loadAlerts();
                }, 30000);
            });
            
            function initAdminMap() {
                const container = document.getElementById('admin-map');
                if (!container) {
                    console.error('Map container not found');
                    return;
                }
                
                if (typeof L === 'undefined') {
                    console.error('Leaflet not loaded');
                    setTimeout(initAdminMap, 1000);
                    return;
                }
                
                if (adminMap) {
                    adminMap.remove();
                }
                
                // Center map on India
                adminMap = L.map('admin-map').setView([20.5937, 78.9629], 5);
                
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
                    maxZoom: 19
                }).addTo(adminMap);
                
                console.log('Admin map initialized successfully');
                
                // Force map refresh
                setTimeout(() => {
                    if (adminMap) {
                        adminMap.invalidateSize();
                    }
                }, 200);
            }
            
            function refreshData() {
                loadEmployees();
                loadAlerts();
                showToast('Data refreshed', 'success');
            }
            
            function loadEmployees() {
                $.ajax({
                    url: '/admin/attendance/employees',
                    method: 'GET',
                    timeout: 10000,
                    success: function(employees) {
                        console.log('Employees loaded:', employees.length);
                        updateStats(employees);
                        renderEmployeeList(employees);
                        updateMapMarkers(employees);
                    },
                    error: function(xhr) {
                        console.error('Failed to load employees:', xhr);
                        showToast('Failed to load employees', 'error');
                    }
                });
            }
            
            function loadAlerts() {
                $.ajax({
                    url: '/admin/attendance/fake-alerts',
                    method: 'GET',
                    timeout: 10000,
                    success: function(alerts) {
                        console.log('Alerts loaded:', alerts.length);
                        renderAlerts(alerts);
                    },
                    error: function(xhr) {
                        console.error('Failed to load alerts:', xhr);
                    }
                });
            }
            
            function updateStats(employees) {
                const total = employees.length;
                const active = employees.filter(e => e.status === 'active').length;
                const fakeCount = employees.filter(e => e.fake_gps_detected).length;
                
                $('#stats').html(`
                    <div class="box-shadow rounded bg-white p-4 text-center dark:bg-gray-900 transition hover:shadow-lg">
                        <div class="text-3xl font-bold text-blue-600">${total}</div>
                        <div class="text-sm text-gray-600 dark:text-gray-400">Total Employees</div>
                    </div>
                    <div class="box-shadow rounded bg-white p-4 text-center dark:bg-gray-900 transition hover:shadow-lg">
                        <div class="text-3xl font-bold text-green-600">${active}</div>
                        <div class="text-sm text-gray-600 dark:text-gray-400">Active Now</div>
                    </div>
                    <div class="box-shadow rounded bg-white p-4 text-center dark:bg-gray-900 transition hover:shadow-lg">
                        <div class="text-3xl font-bold text-red-600">${fakeCount}</div>
                        <div class="text-sm text-gray-600 dark:text-gray-400">Fake GPS Alerts</div>
                    </div>
                `);
            }
            
            function renderEmployeeList(employees) {
                const $grid = $('#employee-list');
                $grid.empty();
                $grid.addClass('grid grid-cols-1 gap-3 md:grid-cols-2 lg:grid-cols-3');
                
                if (!employees.length) {
                    $grid.html('<div class="col-span-full text-center text-gray-500">No employees found</div>');
                    return;
                }
                
                employees.forEach(function(emp) {
                    const statusClass = emp.status === 'active' ? 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200' :
                                    emp.status === 'paused' ? 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-200' :
                                    emp.status === 'completed' ? 'bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200' :
                                    'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300';
                    
                    const statusText = emp.status === 'active' ? '🟢 Working' :
                                     emp.status === 'paused' ? '⏸ On Break' :
                                     emp.status === 'completed' ? '✅ Completed' : '⚪ Not Started';
                    
                    const workingHours = parseFloat(emp.working_hours) || 0;
                    
                    const card = $(`
                        <div class="employee-card box-shadow cursor-pointer rounded-lg bg-white p-4 transition hover:shadow-lg dark:bg-gray-900 ${emp.fake_gps_detected ? 'border-l-4 border-red-500' : 'border-l-4 border-transparent'}" 
                             onclick="selectEmployee(${emp.id}, '${escapeHtml(emp.name)}')">
                            <div class="flex items-center justify-between">
                                <h3 class="font-semibold text-gray-800 dark:text-white">${escapeHtml(emp.name)}</h3>
                                <span class="rounded-full px-2 py-1 text-xs font-medium ${statusClass}">${statusText}</span>
                            </div>
                            <div class="mt-2 text-sm text-gray-600 dark:text-gray-400">
                                📊 Hours: ${workingHours.toFixed(2)}h
                                ${emp.fake_gps_detected ? '<span class="ml-2 text-red-500">⚠️ Fake GPS</span>' : ''}
                            </div>
                            ${emp.current_location ? `
                                <div class="mt-2 text-xs text-gray-500">
                                    📍 Last seen: ${new Date(emp.current_location.tracked_at).toLocaleTimeString()}
                                </div>
                                <div class="text-xs text-gray-400">
                                    Lat: ${parseFloat(emp.current_location.lat).toFixed(4)}, Lng: ${parseFloat(emp.current_location.lng).toFixed(4)}
                                </div>
                            ` : '<div class="mt-2 text-xs text-gray-400">📍 No location data</div>'}
                        </div>
                    `);
                    
                    $grid.append(card);
                });
            }
            
            function updateMapMarkers(employees) {
                if (!adminMap) {
                    console.warn('Map not initialized');
                    return;
                }
                
                // Clear existing markers
                markers.forEach(m => {
                    if (adminMap) adminMap.removeLayer(m);
                });
                markers = [];
                
                const bounds = [];
                
                employees.forEach(function(emp) {
                    if (emp.current_location && emp.current_location.lat && emp.current_location.lng) {
                        const lat = parseFloat(emp.current_location.lat);
                        const lng = parseFloat(emp.current_location.lng);
                        const position = [lat, lng];
                        const isFake = emp.fake_gps_detected || emp.current_location.is_fake;
                        const isActive = emp.status === 'active';
                        
                        // Create custom marker
                        const markerHtml = `
                            <div class="relative">
                                <div class="h-4 w-4 rounded-full ${isFake ? 'bg-red-500' : (isActive ? 'bg-green-500' : 'bg-gray-500')} border-2 border-white shadow-lg ${isActive ? 'pulse' : ''} ${isFake ? 'pulse-red' : ''}"></div>
                            </div>
                        `;
                        
                        const marker = L.marker(position, {
                            icon: L.divIcon({
                                html: markerHtml,
                                iconSize: [16, 16],
                                className: 'custom-marker',
                                popupAnchor: [0, -8]
                            })
                        });
                        
                        // Popup content
                        const popupContent = `
                            <div class="p-2 min-w-[200px]">
                                <strong class="text-lg">${escapeHtml(emp.name)}</strong><br>
                                <hr class="my-2">
                                <div>📊 Status: <span class="font-semibold">${emp.status}</span></div>
                                <div>⏱ Hours: ${(parseFloat(emp.working_hours) || 0).toFixed(2)}h</div>
                                ${isFake ? '<div class="text-red-500 font-semibold mt-1">⚠️ Fake GPS Detected</div>' : ''}
                                <hr class="my-2">
                                <div class="text-xs text-gray-500">
                                    📍 Location: ${lat.toFixed(6)}, ${lng.toFixed(6)}<br>
                                    🕐 Time: ${new Date(emp.current_location.tracked_at).toLocaleString()}
                                </div>
                                <button onclick="selectEmployee(${emp.id}, '${escapeHtml(emp.name)}')" 
                                        class="mt-2 w-full rounded bg-blue-600 px-2 py-1 text-xs text-white hover:bg-blue-700">
                                    View Details
                                </button>
                            </div>
                        `;
                        
                        marker.bindPopup(popupContent);
                        marker.on('click', function() {
                            selectEmployee(emp.id, emp.name);
                        });
                        
                        marker.addTo(adminMap);
                        markers.push(marker);
                        bounds.push(position);
                    }
                });
                
                // Fit bounds if there are markers
                if (bounds.length > 0 && adminMap) {
                    const boundsGroup = L.latLngBounds(bounds);
                    adminMap.fitBounds(boundsGroup, { padding: [50, 50] });
                }
                
                console.log(`Updated ${markers.length} markers on map`);
            }
            
            function renderAlerts(alerts) {
                const $alerts = $('#alerts-list');
                $alerts.empty();
                
                if (!alerts || !alerts.length) {
                    $alerts.html('<div class="text-center text-gray-500 py-4">✅ No fake GPS alerts detected</div>');
                    return;
                }
                
                alerts.forEach(function(alert) {
                    const alertClass = alert.resolved ? 'opacity-50' : 'border-l-4 border-red-500';
                    const date = new Date(alert.tracked_at || alert.created_at);
                    
                    $alerts.append(`
                        <div class="${alertClass} border-b border-gray-200 py-3 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-800 transition">
                            <div class="flex items-start gap-3">
                                <div class="text-2xl">⚠️</div>
                                <div class="flex-1">
                                    <strong class="text-gray-800 dark:text-white">${escapeHtml(alert.user?.name || alert.employee_name || 'Unknown')}</strong>
                                    <div class="text-sm text-red-600 dark:text-red-400">${alert.fake_detection_reason || 'Fake GPS detected'}</div>
                                    <div class="text-xs text-gray-500">${date.toLocaleString()}</div>
                                    ${alert.location ? `<div class="text-xs text-gray-400 mt-1">📍 ${alert.location}</div>` : ''}
                                </div>
                                ${!alert.resolved ? '<button onclick="resolveAlert(' + alert.id + ')" class="text-xs text-green-600 hover:text-green-700">Mark Resolved</button>' : ''}
                            </div>
                        </div>
                    `);
                });
            }
            
            function selectEmployee(userId, userName) {
                currentUserId = userId;
                $('#route-name').text(userName + ' - Route History');
                $('#route-date').val(new Date().toISOString().split('T')[0]);
                
                // Show panel and overlay
                $('#route-panel').addClass('show');
                $('#route-panel-overlay').addClass('show');
                
                // Center map on employee's current location
                $.ajax({
                    url: `/admin/attendance/employees/${userId}/live`,
                    timeout: 10000,
                    success: function(data) {
                        if (data && data.latitude && data.longitude && adminMap) {
                            adminMap.setView([data.latitude, data.longitude], 14);
                            showToast(`Centered on ${userName}'s location`, 'success');
                        }
                    },
                    error: function() {
                        console.log('Could not fetch live location');
                    }
                });
                
                loadRoute();
            }
            
            function loadRoute() {
                const date = $('#route-date').val();
                if (!currentUserId) return;
                
                $.ajax({
                    url: `/admin/attendance/employees/${currentUserId}/route?date=${date}`,
                    timeout: 10000,
                    success: function(data) {
                        // Update route details
                        if (data.attendance) {
                            const startTime = data.attendance.start_time ? new Date(data.attendance.start_time).toLocaleTimeString() : 'Not started';
                            const endTime = data.attendance.end_time ? new Date(data.attendance.end_time).toLocaleTimeString() : 'Not ended';
                            const totalHours = parseFloat(data.attendance.total_hours || 0).toFixed(2);
                            const breakMinutes = parseInt(data.attendance.break_minutes || 0);
                            
                            $('#route-details').html(`
                                <div class="rounded-lg bg-gray-100 p-3 dark:bg-gray-700 mb-4">
                                    <div class="space-y-2">
                                        <div class="flex justify-between">
                                            <span class="text-sm text-gray-600 dark:text-gray-400">Start Time:</span>
                                            <span class="text-sm font-semibold">${startTime}</span>
                                        </div>
                                        <div class="flex justify-between">
                                            <span class="text-sm text-gray-600 dark:text-gray-400">End Time:</span>
                                            <span class="text-sm font-semibold">${endTime}</span>
                                        </div>
                                        <div class="flex justify-between">
                                            <span class="text-sm text-gray-600 dark:text-gray-400">Total Hours:</span>
                                            <span class="text-sm font-semibold text-green-600">${totalHours}h</span>
                                        </div>
                                        <div class="flex justify-between">
                                            <span class="text-sm text-gray-600 dark:text-gray-400">Break Time:</span>
                                            <span class="text-sm font-semibold text-orange-600">${breakMinutes} mins</span>
                                        </div>
                                    </div>
                                </div>
                            `);
                        } else {
                            $('#route-details').html(`
                                <div class="rounded-lg bg-yellow-100 p-3 text-yellow-800 mb-4">
                                    No attendance record for this date
                                </div>
                            `);
                        }
                        
                        // Update timeline
                        const $timeline = $('#route-timeline');
                        $timeline.empty();
                        
                        if (data.locations && data.locations.length) {
                            data.locations.forEach(function(loc) {
                                const trackTime = new Date(loc.tracked_at);
                                const isFake = loc.is_fake;
                                
                                $timeline.append(`
                                    <div class="border-b border-gray-200 py-3 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-800 transition cursor-pointer" 
                                         onclick="focusOnLocation(${loc.latitude}, ${loc.longitude})">
                                        <div class="flex gap-3">
                                            <div class="mt-1">
                                                <div class="h-2 w-2 rounded-full ${isFake ? 'bg-red-500' : 'bg-green-500'} ${isFake ? 'animate-pulse' : ''}"></div>
                                            </div>
                                            <div class="flex-1">
                                                <div class="text-sm font-medium text-gray-800 dark:text-white">
                                                    ${trackTime.toLocaleTimeString()}
                                                </div>
                                                <div class="text-xs text-gray-600 dark:text-gray-400">
                                                    ${loc.address || `Lat: ${parseFloat(loc.latitude).toFixed(6)}, Lng: ${parseFloat(loc.longitude).toFixed(6)}`}
                                                </div>
                                                ${isFake ? '<div class="text-xs text-red-500 mt-1">⚠️ Fake GPS Detected</div>' : ''}
                                            </div>
                                        </div>
                                    </div>
                                `);
                            });
                            
                            // Add route line on map if there are multiple locations
                            if (data.locations.length > 1 && adminMap) {
                                // Remove previous route line
                                if (window.currentRouteLine) {
                                    adminMap.removeLayer(window.currentRouteLine);
                                }
                                
                                const routePoints = data.locations.map(loc => [loc.latitude, loc.longitude]);
                                window.currentRouteLine = L.polyline(routePoints, { 
                                    color: 'blue', 
                                    weight: 3, 
                                    opacity: 0.7 
                                }).addTo(adminMap);
                            }
                        } else {
                            $timeline.html('<div class="text-center text-gray-500 py-4">No location records for this date</div>');
                        }
                    },
                    error: function(xhr) {
                        console.error('Failed to load route:', xhr);
                        $('#route-timeline').html('<div class="text-center text-red-500 py-4">Failed to load route data</div>');
                        showToast('Failed to load route history', 'error');
                    }
                });
            }
            
            function focusOnLocation(lat, lng) {
                if (adminMap) {
                    adminMap.setView([lat, lng], 15);
                    showToast('📍 Focused on location', 'success');
                }
            }
            
            function resolveAlert(alertId) {
                $.ajax({
                    url: `/admin/attendance/alerts/${alertId}/resolve`,
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                    success: function() {
                        showToast('Alert resolved', 'success');
                        loadAlerts();
                    },
                    error: function() {
                        showToast('Failed to resolve alert', 'error');
                    }
                });
            }
            
            function closeRoutePanel() {
                $('#route-panel').removeClass('show');
                $('#route-panel-overlay').removeClass('show');
                
                // Clean up route line from map
                if (window.currentRouteLine && adminMap) {
                    adminMap.removeLayer(window.currentRouteLine);
                    window.currentRouteLine = null;
                }
            }
            
            function showToast(message, type = 'info') {
                const bgColor = type === 'success' ? '#10b981' : type === 'error' ? '#ef4444' : '#3b82f6';
                const toast = $(`
                    <div class="fixed bottom-4 right-4 z-[100000] rounded-lg px-4 py-2 text-white shadow-lg transition-all duration-300" 
                         style="background-color: ${bgColor}">
                        ${message}
                    </div>
                `);
                $('body').append(toast);
                setTimeout(() => toast.fadeOut(300, () => toast.remove()), 3000);
            }
            
            function escapeHtml(text) {
                if (!text) return '';
                const div = document.createElement('div');
                div.textContent = text;
                return div.innerHTML;
            }
            
            // Clean up on page unload
            $(window).on('beforeunload', function() {
                if (refreshInterval) {
                    clearInterval(refreshInterval);
                }
            });
            
            // Handle escape key to close panel
            $(document).on('keydown', function(e) {
                if (e.key === 'Escape') {
                    closeRoutePanel();
                }
            });
            
            // Expose global functions
            window.refreshData = refreshData;
            window.selectEmployee = selectEmployee;
            window.loadRoute = loadRoute;
            window.closeRoutePanel = closeRoutePanel;
            window.focusOnLocation = focusOnLocation;
            window.resolveAlert = resolveAlert;
            window.showToast = showToast;
            
        </script>
    @endPushOnce
</x-admin::layouts>