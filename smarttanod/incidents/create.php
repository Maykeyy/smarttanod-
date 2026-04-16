<?php
/**
 * SmartTanod - Create Incident/Blotter
 * Super Admin: barangay dropdown to scope zones/tanods dynamically.
 * All roles: full map with boundary, zones, risk overlays.
 */
require_once dirname(__DIR__) . '/config.php';
require_once dirname(__DIR__) . '/helpers.php';
requireLogin();

$reportType = $_GET['type'] ?? $_POST['report_type'] ?? 'incident';
if (!in_array($reportType, ['incident', 'blotter'])) $reportType = 'incident';
$typeLabel = $reportType === 'blotter' ? 'Blotter' : 'Incident';
$pageTitle = 'New ' . $typeLabel;

// Fetch zones for user's barangay
$barangayId = $_SESSION['barangay_id'] ?? 0;

// For Super Admin: load all Candelaria barangays
$allBarangays = [];
if (isSuperAdmin()) {
    $candelariaBrgys = "'Buenavista East','Buenavista West','Bukal Norte','Bukal Sur','Kinatihan I','Kinatihan II','Malabanban Norte','Malabanban Sur','Mangilag Norte','Mangilag Sur','Masalukot I','Masalukot II','Masalukot III','Masalukot IV','Masalukot V','Masin Norte','Masin Sur','Mayabobo','Pahinga Norte','Pahinga Sur','Poblacion','San Andres','San Isidro','Santa Catalina Norte','Santa Catalina Sur'";
    $allBarangays = $pdo->query("SELECT id, name FROM barangays WHERE name IN ({$candelariaBrgys}) ORDER BY name")->fetchAll();
    // Don't pre-load zones/tanods for Super Admin — they pick barangay first
    $zones = [];
    $tanods = [];
} else {
    $zones = $pdo->prepare("SELECT z.*, COALESCE(z.risk_override, z.risk_level) AS effective_risk FROM zones z WHERE z.barangay_id = ? ORDER BY z.name");
    $zones->execute([$barangayId]);
    $zones = $zones->fetchAll();
    $tanods = $pdo->prepare("SELECT * FROM tanods WHERE status = 'Active' AND barangay_id = ? ORDER BY name");
    $tanods->execute([$barangayId]);
    $tanods = $tanods->fetchAll();
}

// Get boundary for map overlay (non-Super Admin only)
$boundaryGeoJson = null;
if ($barangayId && !isSuperAdmin()) {
    $bStmt = $pdo->prepare("SELECT boundary_geojson FROM barangays WHERE id = ?");
    $bStmt->execute([$barangayId]);
    $bRow = $bStmt->fetch();
    if ($bRow && !empty($bRow['boundary_geojson'])) $boundaryGeoJson = $bRow['boundary_geojson'];
}

$blotterCategories = ['Dispute', 'Complaint', 'Mediation Case', 'Harassment', 'Verbal Abuse', 'Property Damage Claim', 'Domestic Dispute', 'Threat', 'Trespassing', 'Other'];
$incidentCategories = ['Theft', 'Robbery', 'Assault', 'Fire', 'Flood', 'Traffic Accident', 'Public Disturbance', 'Drug-Related', 'Vandalism', 'Emergency', 'Other'];
$categories = $reportType === 'blotter' ? $blotterCategories : $incidentCategories;

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validateCSRFToken($_POST['csrf_token'] ?? '');

    $title = trim($_POST['title'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $zone_id = intval($_POST['zone_id'] ?? 0);
    $street = trim($_POST['street'] ?? '');
    $latitude = $_POST['latitude'] ?? '';
    $longitude = $_POST['longitude'] ?? '';
    $priority = $_POST['priority'] ?? 'Moderate';
    $assigned_tanod_id = intval($_POST['assigned_tanod_id'] ?? 0) ?: null;
    $incident_date = trim($_POST['incident_date'] ?? '') ?: null;
    $incident_time = trim($_POST['incident_time'] ?? '') ?: null;

    // Validation
    if (empty($category)) $errors[] = 'Category is required.';
    if (empty($zone_id)) $errors[] = 'Zone is required.';
    if (empty($description)) $errors[] = 'Description is required.';
    if ($incident_date && !validateDateStr($incident_date)) $errors[] = 'Invalid date format. Use YYYY-MM-DD.';
    if ($incident_time && !preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $incident_time)) $errors[] = 'Invalid time format. Use HH:MM.';

    // Blotter-specific fields
    $complainant_name = trim($_POST['complainant_name'] ?? '');
    $complainant_address = trim($_POST['complainant_address'] ?? '');
    $respondent_name = trim($_POST['respondent_name'] ?? '');
    $respondent_address = trim($_POST['respondent_address'] ?? '');
    $settlement_details = trim($_POST['settlement_details'] ?? '');
    $blotter_type = trim($_POST['blotter_type'] ?? '');

    // Incident-specific fields
    $responding_unit = trim($_POST['responding_unit'] ?? '');
    $num_victims = isset($_POST['num_victims']) && $_POST['num_victims'] !== '' ? intval($_POST['num_victims']) : null;

    // Name validation for blotter fields
    if ($reportType === 'blotter') {
        if ($complainant_name && !validateName($complainant_name)) $errors[] = 'Complainant name: only letters, spaces, periods, and hyphens allowed.';
        if ($respondent_name && !validateName($respondent_name)) $errors[] = 'Respondent name: only letters, spaces, periods, and hyphens allowed.';
    }

    if (empty($errors)) {
        try {
            $incidentId = generateIncidentId($pdo, $reportType);

            $stmt = $pdo->prepare("INSERT INTO incidents (incident_id, title, report_type, category, description, zone_id, street, latitude, longitude, priority, status, assigned_tanod_id, incident_date, incident_time, complainant_name, complainant_address, respondent_name, respondent_address, settlement_details, blotter_type, responding_unit, num_victims) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Pending', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $incidentId, $title ? sanitizeInput($title) : null, $reportType, $category, sanitizeInput($description), $zone_id, sanitizeInput($street),
                $latitude ?: null, $longitude ?: null, $priority, $assigned_tanod_id, $incident_date, $incident_time,
                $complainant_name ? sanitizeInput($complainant_name, 'name') : null, $complainant_address ? sanitizeInput($complainant_address) : null,
                $respondent_name ? sanitizeInput($respondent_name, 'name') : null, $respondent_address ? sanitizeInput($respondent_address) : null,
                $settlement_details ? sanitizeInput($settlement_details) : null, $blotter_type ?: null,
                $responding_unit ? sanitizeInput($responding_unit) : null, $num_victims
            ]);

            setFlash('success', "{$typeLabel} {$incidentId} created successfully.");
            redirect('incidents/index.php?type=' . $reportType);
        } catch (PDOException $e) {
            $errors[] = 'Failed to save the incident. Please try again. (Error: ' . $e->getMessage() . ')';
        }
    }
}

require_once dirname(__DIR__) . '/includes/header.php';
require_once dirname(__DIR__) . '/includes/sidebar.php';
?>

<div class="max-w-4xl">
    <!-- Header -->
    <div class="flex items-center gap-3 mb-6">
        <a href="<?= APP_URL ?>/incidents/index.php?type=<?= h($reportType) ?>" class="p-2 text-dark-400 hover:text-dark-600 hover:bg-gray-100 rounded-lg transition-colors">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
        </a>
        <h1 class="text-xl font-bold text-dark-900">Report New <?= $typeLabel ?></h1>
    </div>

    <?php if ($errors): ?>
    <div class="mb-4 px-4 py-3 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm">
        <ul class="list-disc list-inside"><?php foreach ($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul>
    </div>
    <?php endif; ?>

    <form method="POST" class="space-y-6">
        <?= csrfField() ?>
        <input type="hidden" name="report_type" value="<?= h($reportType) ?>">

        <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-6">
            <h3 class="text-sm font-semibold text-dark-800 mb-4"><?= $typeLabel ?> Details</h3>

            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-1.5">Title</label>
                <input type="text" name="title" value="<?= h($title ?? '') ?>"
                    class="w-full px-3 py-2.5 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 outline-none"
                    placeholder="Brief title for the incident (e.g. Theft at Rizal Street)">
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1.5">Category *</label>
                    <select name="category" required class="w-full px-3 py-2.5 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                        <option value="">Select category</option>
                        <?php foreach ($categories as $cat): ?>
                        <option value="<?= h($cat) ?>" <?= ($category ?? '') === $cat ? 'selected' : '' ?>><?= h($cat) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1.5" data-i18n="form.date_of_incident">Date of Incident *</label>
                    <input type="date" name="incident_date" required value="<?= h($incident_date ?? date('Y-m-d')) ?>"
                        class="w-full px-3 py-2.5 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1.5" data-i18n="form.time_of_incident">Time of Incident</label>
                    <input type="time" name="incident_time" value="<?= h($incident_time ?? '') ?>"
                        class="w-full px-3 py-2.5 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1.5">Priority *</label>
                    <select name="priority" required class="w-full px-3 py-2.5 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                        <option value="Low" <?= ($priority ?? '') === 'Low' ? 'selected' : '' ?>>Low</option>
                        <option value="Moderate" <?= ($priority ?? 'Moderate') === 'Moderate' ? 'selected' : '' ?>>Moderate</option>
                        <option value="High" <?= ($priority ?? '') === 'High' ? 'selected' : '' ?>>High</option>
                        <option value="Urgent" <?= ($priority ?? '') === 'Urgent' ? 'selected' : '' ?>>Urgent</option>
                    </select>
                </div>

                <?php if (isSuperAdmin()): ?>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1.5">Barangay *</label>
                    <select name="barangay_id" id="barangaySelect" onchange="loadBarangayData(this.value)" class="w-full px-3 py-2.5 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                        <option value="">Select barangay</option>
                        <?php foreach ($allBarangays as $b): ?>
                        <option value="<?= $b['id'] ?>"><?= h($b['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1.5">Zone *</label>
                    <select name="zone_id" id="zoneSelect" required class="w-full px-3 py-2.5 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                        <option value="">Select zone</option>
                        <?php foreach ($zones as $z): ?>
                        <option value="<?= $z['id'] ?>" <?= ($zone_id ?? '') == $z['id'] ? 'selected' : '' ?>><?= h($z['name']) ?> (<?= h($z['effective_risk'] ?? 'low') ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1.5">Street / Location</label>
                    <input type="text" name="street" value="<?= h($street ?? '') ?>"
                        class="w-full px-3 py-2.5 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 outline-none"
                        placeholder="e.g. Rizal Street">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1.5">Assign Tanod</label>
                    <select name="assigned_tanod_id" id="tanodSelect" class="w-full px-3 py-2.5 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                        <option value="">Unassigned</option>
                        <?php foreach ($tanods as $t): ?>
                        <option value="<?= $t['id'] ?>" <?= ($assigned_tanod_id ?? '') == $t['id'] ? 'selected' : '' ?>><?= h($t['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="mt-4">
                <label class="block text-sm font-medium text-gray-700 mb-1.5">Description *</label>
                <textarea name="description" rows="4" required
                    class="w-full px-3 py-2.5 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 outline-none resize-none"
                    placeholder="Provide details about the <?= strtolower($typeLabel) ?>..."><?= h($description ?? '') ?></textarea>
            </div>
        </div>

        <?php if ($reportType === 'blotter'): ?>
        <!-- Blotter-specific fields -->
        <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-6">
            <h3 class="text-sm font-semibold text-dark-800 mb-4">Blotter Information</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1.5">Blotter Type</label>
                    <select name="blotter_type" class="w-full px-3 py-2.5 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                        <option value="">Select type</option>
                        <?php foreach (['Mediation', 'Conciliation', 'Arbitration', 'Other'] as $bt): ?>
                        <option value="<?= h($bt) ?>" <?= ($blotter_type ?? '') === $bt ? 'selected' : '' ?>><?= h($bt) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div></div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1.5">Complainant Name</label>
                    <input type="text" name="complainant_name" value="<?= h($complainant_name ?? '') ?>" data-validate="name"
                        class="w-full px-3 py-2.5 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 outline-none"
                        placeholder="Full name of complainant">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1.5">Complainant Address</label>
                    <input type="text" name="complainant_address" value="<?= h($complainant_address ?? '') ?>"
                        class="w-full px-3 py-2.5 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 outline-none"
                        placeholder="Address of complainant">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1.5">Respondent Name</label>
                    <input type="text" name="respondent_name" value="<?= h($respondent_name ?? '') ?>" data-validate="name"
                        class="w-full px-3 py-2.5 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 outline-none"
                        placeholder="Full name of respondent">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1.5">Respondent Address</label>
                    <input type="text" name="respondent_address" value="<?= h($respondent_address ?? '') ?>"
                        class="w-full px-3 py-2.5 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 outline-none"
                        placeholder="Address of respondent">
                </div>
            </div>
            <div class="mt-4">
                <label class="block text-sm font-medium text-gray-700 mb-1.5">Settlement Details</label>
                <textarea name="settlement_details" rows="3"
                    class="w-full px-3 py-2.5 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 outline-none resize-none"
                    placeholder="Details of settlement or resolution (if any)..."><?= h($settlement_details ?? '') ?></textarea>
            </div>
        </div>
        <?php endif; ?>

        <?php if ($reportType === 'incident'): ?>
        <!-- Incident-specific fields -->
        <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-6">
            <h3 class="text-sm font-semibold text-dark-800 mb-4">Incident Information</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1.5">Responding Unit</label>
                    <input type="text" name="responding_unit" value="<?= h($responding_unit ?? '') ?>"
                        class="w-full px-3 py-2.5 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 outline-none"
                        placeholder="e.g. Tanod Team Alpha, PNP Unit">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1.5">Number of Victims</label>
                    <input type="number" name="num_victims" min="0" value="<?= h($num_victims ?? '') ?>"
                        class="w-full px-3 py-2.5 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 outline-none"
                        placeholder="0">
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Map Picker -->
        <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-6">
            <h3 class="text-sm font-semibold text-dark-800 mb-4">Location (Click on map to set)</h3>
            <div id="mapPicker" class="h-72 rounded-lg border border-gray-200 mb-3"></div>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs text-dark-400 mb-1">Latitude</label>
                    <input type="text" name="latitude" id="latitude" value="<?= h($latitude ?? '') ?>" readonly
                        class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm bg-gray-50">
                </div>
                <div>
                    <label class="block text-xs text-dark-400 mb-1">Longitude</label>
                    <input type="text" name="longitude" id="longitude" value="<?= h($longitude ?? '') ?>" readonly
                        class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm bg-gray-50">
                </div>
            </div>
        </div>

        <div class="flex items-center gap-3">
            <button type="submit" class="px-6 py-2.5 bg-blue-600 text-white rounded-lg text-sm font-medium hover:bg-blue-700 transition-colors shadow-sm">
                Submit <?= $typeLabel ?>
            </button>
            <a href="<?= APP_URL ?>/incidents/index.php?type=<?= h($reportType) ?>" class="px-6 py-2.5 border border-gray-300 text-dark-600 rounded-lg text-sm hover:bg-gray-50 transition-colors">Cancel</a>
        </div>
    </form>
</div>

<script>
const APP_URL = '<?= APP_URL ?>';
const RISK_COLORS = {
    high:     { fill: '#ef4444', border: '#b91c1c' },
    moderate: { fill: '#f59e0b', border: '#b45309' },
    low:      { fill: '#22c55e', border: '#15803d' }
};

const pickerMap = L.map('mapPicker').setView([13.931, 121.423], 14);
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '© OpenStreetMap'
}).addTo(pickerMap);

// Layer groups for dynamic updates
const boundaryLayerGroup = L.layerGroup().addTo(pickerMap);
const zoneLayerGroup = L.layerGroup().addTo(pickerMap);
const maskLayerGroup = L.layerGroup().addTo(pickerMap);
let zonePolygons = [];

// Draw boundary and zones
let boundary = <?= $boundaryGeoJson ?: 'null' ?>;
const initialZones = <?= json_encode($zones) ?>;

function renderMapData(boundaryData, zonesData) {
    boundaryLayerGroup.clearLayers();
    zoneLayerGroup.clearLayers();
    maskLayerGroup.clearLayers();
    zonePolygons = [];

    if (boundaryData) {
        const bLayer = L.geoJSON({ type: 'Feature', geometry: boundaryData }, {
            style: { color: '#3b82f6', weight: 3, fillColor: '#3b82f6', fillOpacity: 0.04, dashArray: '10, 6' }
        }).addTo(boundaryLayerGroup);
        pickerMap.fitBounds(bLayer.getBounds(), { padding: [30, 30] });
    }

    // Draw zones with risk colors
    (zonesData || []).forEach(zone => {
        const geoStr = typeof zone.geojson === 'string' ? zone.geojson : JSON.stringify(zone.geojson);
        if (!geoStr) return;
        try {
            const geo = JSON.parse(geoStr);
            const risk = zone.effective_risk || 'low';
            const rc = RISK_COLORS[risk] || RISK_COLORS.low;

            const layer = L.geoJSON({ type: 'Feature', geometry: geo }, {
                style: { color: rc.border, weight: 2, fillColor: rc.fill, fillOpacity: 0.30 }
            });
            layer.bindTooltip(zone.name + ' (' + risk.toUpperCase() + ')', { sticky: true, direction: 'top' });
            layer.on('click', (e) => {
                document.getElementById('zoneSelect').value = zone.id;
                const lat = e.latlng.lat.toFixed(8);
                const lng = e.latlng.lng.toFixed(8);
                document.getElementById('latitude').value = lat;
                document.getElementById('longitude').value = lng;
                if (marker) marker.setLatLng(e.latlng);
                else marker = L.marker(e.latlng).addTo(pickerMap);
            });
            layer.addTo(zoneLayerGroup);
            zonePolygons.push({ id: zone.id, layer });
        } catch(e) {}
    });

    // World-mask clipping
    if (boundaryData) {
        const worldOuter = [[-90, -180], [-90, 180], [90, 180], [90, -180], [-90, -180]];
        let holeCoords = [];
        if (boundaryData.type === 'Polygon') {
            holeCoords = boundaryData.coordinates[0].map(c => [c[1], c[0]]);
        } else if (boundaryData.type === 'MultiPolygon') {
            let max = 0;
            boundaryData.coordinates.forEach(poly => {
                if (poly[0].length > max) { max = poly[0].length; holeCoords = poly[0].map(c => [c[1], c[0]]); }
            });
        }
        if (holeCoords.length > 0) {
            L.polygon([worldOuter, holeCoords], {
                color: 'none', weight: 0,
                fillColor: '#ffffff', fillOpacity: 0.95,
                interactive: false
            }).addTo(maskLayerGroup);
        }
    }
}

// Initial render
renderMapData(boundary, initialZones);

let marker = null;

pickerMap.on('click', function(e) {
    const lat = e.latlng.lat.toFixed(8);
    const lng = e.latlng.lng.toFixed(8);
    document.getElementById('latitude').value = lat;
    document.getElementById('longitude').value = lng;

    if (marker) {
        marker.setLatLng(e.latlng);
    } else {
        marker = L.marker(e.latlng).addTo(pickerMap);
    }

    // Auto-detect which zone was clicked
    const pt = e.latlng;
    for (const zp of zonePolygons) {
        let inside = false;
        zp.layer.eachLayer(l => {
            if (l.getBounds && l.getBounds().contains(pt)) inside = true;
        });
        if (inside) {
            document.getElementById('zoneSelect').value = zp.id;
            break;
        }
    }
});

// If values already exist, show marker
const existingLat = document.getElementById('latitude').value;
const existingLng = document.getElementById('longitude').value;
if (existingLat && existingLng) {
    marker = L.marker([parseFloat(existingLat), parseFloat(existingLng)]).addTo(pickerMap);
    pickerMap.setView([parseFloat(existingLat), parseFloat(existingLng)], 16);
}

<?php if (isSuperAdmin()): ?>
// Super Admin: dynamic barangay loading
function loadBarangayData(barangayId) {
    if (!barangayId) return;
    fetch(APP_URL + '/api/barangay_data.php?barangay_id=' + barangayId)
        .then(r => r.json())
        .then(data => {
            if (data.error) { console.error(data.error); return; }

            // Update zone dropdown
            const zoneSelect = document.getElementById('zoneSelect');
            zoneSelect.innerHTML = '<option value="">Select zone</option>';
            (data.zones || []).forEach(z => {
                const opt = document.createElement('option');
                opt.value = z.id;
                opt.textContent = z.name + ' (' + (z.effective_risk || 'low') + ')';
                zoneSelect.appendChild(opt);
            });

            // Update tanod dropdown
            const tanodSelect = document.getElementById('tanodSelect');
            tanodSelect.innerHTML = '<option value="">Unassigned</option>';
            (data.tanods || []).forEach(t => {
                const opt = document.createElement('option');
                opt.value = t.id;
                opt.textContent = t.name;
                tanodSelect.appendChild(opt);
            });

            // Update map
            boundary = data.boundary_geojson || null;
            renderMapData(boundary, data.zones);
        })
        .catch(e => console.error('Failed to load barangay data:', e));
}
<?php endif; ?>

setTimeout(() => pickerMap.invalidateSize(), 300);
</script>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
