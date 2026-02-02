<?php
// QR Scanner View
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QR Scanner - <?php echo APP_NAME; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js" defer></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        [x-cloak] { display: none !important; }
    </style>
</head>
<body class="bg-gray-50">
    <!-- Sidebar -->
    <div class="flex h-screen">
        <div class="w-64 bg-white shadow-lg">
            <div class="flex items-center justify-center h-16 bg-gradient-to-r from-blue-600 to-purple-600">
                <i class="fas fa-car text-white text-2xl mr-2"></i>
                <span class="text-white font-bold text-lg"><?php echo APP_NAME; ?></span>
            </div>

            <nav class="mt-8">
                <a href="dashboard.php" class="flex items-center px-6 py-3 text-gray-700 hover:bg-gray-100">
                    <i class="fas fa-tachometer-alt mr-3"></i>Dashboard
                </a>
                <a href="vehicles.php" class="flex items-center px-6 py-3 text-gray-700 hover:bg-gray-100">
                    <i class="fas fa-car mr-3"></i>Vehicles
                </a>
                <a href="appointments.php" class="flex items-center px-6 py-3 text-gray-700 hover:bg-gray-100">
                    <i class="fas fa-calendar-alt mr-3"></i>Appointments
                </a>
                <a href="queue.php" class="flex items-center px-6 py-3 text-gray-700 hover:bg-gray-100">
                    <i class="fas fa-list-ol mr-3"></i>Queue
                </a>
                <a href="loyalty.php" class="flex items-center px-6 py-3 text-gray-700 hover:bg-gray-100">
                    <i class="fas fa-star mr-3"></i>Loyalty
                </a>
                <a href="history.php" class="flex items-center px-6 py-3 text-gray-700 hover:bg-gray-100">
                    <i class="fas fa-history mr-3"></i>History
                </a>
                <a href="qr.php" class="flex items-center px-6 py-3 bg-blue-50 border-r-4 border-blue-600 text-blue-700">
                    <i class="fas fa-qrcode mr-3"></i>QR Scanner
                </a>
                <a href="pricing.php" class="flex items-center px-6 py-3 text-gray-700 hover:bg-gray-100">
                    <i class="fas fa-dollar-sign mr-3"></i>Pricing
                </a>
                <a href="backup.php" class="flex items-center px-6 py-3 text-gray-700 hover:bg-gray-100">
                    <i class="fas fa-database mr-3"></i>Backup
                </a>
                <a href="settings.php" class="flex items-center px-6 py-3 text-gray-700 hover:bg-gray-100">
                    <i class="fas fa-cog mr-3"></i>Settings
                </a>
            </nav>

            <div class="absolute bottom-0 w-64 p-4">
                <a href="logout.php" class="flex items-center px-4 py-2 text-gray-700 hover:bg-gray-100 rounded-lg">
                    <i class="fas fa-sign-out-alt mr-3"></i>Logout
                </a>
            </div>
        </div>

        <!-- Main Content -->
        <div class="flex-1 p-8">
            <div class="max-w-4xl mx-auto">
                <div class="bg-white rounded-lg shadow-sm border p-6">
                    <div class="flex items-center justify-between mb-6">
                        <h1 class="text-2xl font-bold text-gray-900">
                            <i class="fas fa-qrcode mr-2"></i>QR Code Scanner
                        </h1>
                        <button onclick="startScanner()" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition-colors">
                            <i class="fas fa-camera mr-2"></i>Start Scanner
                        </button>
                    </div>

                    <!-- Scanner Container -->
                    <div class="mb-6">
                        <div id="scanner-container" class="relative bg-gray-100 rounded-lg overflow-hidden" style="height: 400px;">
                            <video id="scanner-video" class="w-full h-full object-cover" autoplay muted playsinline></video>
                            <canvas id="scanner-canvas" class="absolute inset-0 w-full h-full"></canvas>
                            <div id="scanner-overlay" class="absolute inset-0 border-2 border-blue-500 rounded-lg" style="width: 250px; height: 250px; top: 50%; left: 50%; transform: translate(-50%, -50%);">
                                <div class="absolute inset-2 border border-white rounded"></div>
                            </div>
                        </div>
                        <p class="text-sm text-gray-600 mt-2 text-center">
                            Position the QR code within the frame to scan
                        </p>
                    </div>

                    <!-- Manual Entry -->
                    <div class="border-t pt-6">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">Manual Entry</h3>
                        <form onsubmit="manualLookup(event)" class="flex gap-4">
                            <input
                                type="text"
                                id="manual-plate"
                                placeholder="Enter plate number"
                                class="flex-1 px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500"
                                required
                            >
                            <button type="submit" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition-colors">
                                <i class="fas fa-search mr-2"></i>Lookup
                            </button>
                        </form>
                    </div>

                    <!-- Recent Scans -->
                    <div class="border-t pt-6 mt-6">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">Recent Scans</h3>
                        <div id="recent-scans" class="space-y-2">
                            <!-- Recent scans will be loaded here -->
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Result Modal -->
    <div x-show="showResultModal" x-cloak class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50" @click="showResultModal = false">
        <div class="relative top-20 mx-auto p-5 border w-11/12 max-w-2xl shadow-lg rounded-md bg-white" @click.stop>
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-medium text-gray-900">Vehicle Status</h3>
                <button @click="showResultModal = false" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div id="resultContent">
                <!-- Result will be loaded here -->
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.min.js"></script>

    <script>
        let scannerStream = null;
        let scannerInterval = null;

        function qrScannerApp() {
            return {
                showResultModal: false
            }
        }

        function startScanner() {
            const video = document.getElementById('scanner-video');
            const canvas = document.getElementById('scanner-canvas');
            const ctx = canvas.getContext('2d');

            navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } })
                .then(stream => {
                    scannerStream = stream;
                    video.srcObject = stream;
                    video.play();

                    scannerInterval = setInterval(() => {
                        if (video.readyState === video.HAVE_ENOUGH_DATA) {
                            canvas.width = video.videoWidth;
                            canvas.height = video.videoHeight;
                            ctx.drawImage(video, 0, 0, canvas.width, canvas.height);

                            const imageData = ctx.getImageData(0, 0, canvas.width, canvas.height);
                            const code = jsQR(imageData.data, imageData.width, imageData.height);

                            if (code) {
                                handleQRCode(code.data);
                            }
                        }
                    }, 500);
                })
                .catch(error => {
                    console.error('Error accessing camera:', error);
                    Swal.fire({
                        icon: 'error',
                        title: 'Camera Error',
                        text: 'Unable to access camera. Please check permissions.'
                    });
                });
        }

        function stopScanner() {
            if (scannerStream) {
                scannerStream.getTracks().forEach(track => track.stop());
                scannerStream = null;
            }
            if (scannerInterval) {
                clearInterval(scannerInterval);
                scannerInterval = null;
            }
        }

        function handleQRCode(data) {
            stopScanner();

            // Extract vehicle ID from URL
            const url = new URL(data);
            const vehicleId = url.searchParams.get('id');

            if (vehicleId) {
                lookupVehicle(vehicleId);
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Invalid QR Code',
                    text: 'This QR code is not valid for vehicle tracking.'
                });
            }
        }

        function lookupVehicle(vehicleId) {
            fetch('ajax/vehicles.php?action=get_status&id=' + vehicleId)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showVehicleStatus(data.vehicle);
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Vehicle Not Found',
                            text: 'No vehicle found with this QR code.'
                        });
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'An error occurred while looking up the vehicle.'
                    });
                });
        }

        function manualLookup(event) {
            event.preventDefault();
            const plateNumber = document.getElementById('manual-plate').value.trim();

            if (!plateNumber) return;

            fetch('ajax/vehicles.php?action=search&plate=' + encodeURIComponent(plateNumber))
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.vehicle) {
                        showVehicleStatus(data.vehicle);
                    } else {
                        Swal.fire({
                            icon: 'warning',
                            title: 'Vehicle Not Found',
                            text: 'No vehicle found with plate number: ' + plateNumber
                        });
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'An error occurred while searching.'
                    });
                });
        }

        function showVehicleStatus(vehicle) {
            const resultContent = document.getElementById('resultContent');
            resultContent.innerHTML = `
                <div class="space-y-4">
                    <div class="flex items-center space-x-4">
                        <i class="fas fa-${vehicle.vehicle_type} text-3xl text-gray-600"></i>
                        <div>
                            <h4 class="text-xl font-bold">${vehicle.plate_number}</h4>
                            <p class="text-gray-600">${vehicle.owner_name}</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Status</label>
                            <span class="inline-flex px-2 py-1 text-sm font-medium rounded-full ${getStatusBadge(vehicle.status)}">
                                ${vehicle.status.replace('_', ' ').toUpperCase()}
                            </span>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Service</label>
                            <p class="text-sm text-gray-900">${vehicle.service_package_name || 'N/A'}</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Price</label>
                            <p class="text-sm text-gray-900">$${vehicle.price}</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Date</label>
                            <p class="text-sm text-gray-900">${new Date(vehicle.created_at).toLocaleDateString()}</p>
                        </div>
                    </div>

                    ${vehicle.notes ? `
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Notes</label>
                            <p class="text-sm text-gray-900">${vehicle.notes}</p>
                        </div>
                    ` : ''}

                    <div class="flex justify-end space-x-2">
                        <button onclick="printQR(${vehicle.id})" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">
                            <i class="fas fa-print mr-2"></i>Print QR
                        </button>
                        <button onclick="closeModal()" class="bg-gray-600 text-white px-4 py-2 rounded hover:bg-gray-700">
                            Close
                        </button>
                    </div>
                </div>
            `;

            qrScannerApp().showResultModal = true;
        }

        function getStatusBadge(status) {
            const badges = {
                'initialized': 'bg-blue-100 text-blue-800',
                'in_progress': 'bg-yellow-100 text-yellow-800',
                'on_hold': 'bg-orange-100 text-orange-800',
                'completed': 'bg-green-100 text-green-800',
                'dispatched': 'bg-purple-100 text-purple-800'
            };
            return badges[status] || 'bg-gray-100 text-gray-800';
        }

        function printQR(vehicleId) {
            window.open(`qr.php?vehicle_id=${vehicleId}&print=1`, '_blank');
        }

        function closeModal() {
            qrScannerApp().showResultModal = false;
        }

        // Stop scanner when page unloads
        window.addEventListener('beforeunload', stopScanner);
    </script>
</body>
</html>
