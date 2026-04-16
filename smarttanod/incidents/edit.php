<?php
/**
 * SmartTanod - Edit Incident/Blotter
 * Consistent UI with create.php — full map with boundary, zones, and risk overlays.
 * Super Admin: barangay dropdown to scope zones/tanods dynamically.
 */
require_once dirname(__DIR__) . '/config.php';
require_once dirname(__DIR__) . '/helpers.php';
requireLogin();

// Prevent browser caching — ensures fresh data after edits
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

$id = intval($_GET['id'] ?? 0);
if (!$id) { redirect('incidents/index.php'); }

$stmt = $pdo->prepare("SELECT * FROM incidents WHERE id = ?");
$stmt->execute([$id]);
$incident = $stmt->fetch();
if (!$incident) {
    setFlash('error', 'Incident not found.');
    redirect('incidents/index.php');
}

$pageTitle = 'Edit ' . $incident['incident_id'];
$reportType = $incident['report_type'] ?? 'incident';
$typeLabel = $reportType === 'blotter' ? 'Blotter' : 'Incident';

$barangayId = $_SESSION['barangay_id'] ?? 0;
$isAdmin = isAdmin();
$scopeToBarangay = !isSuperAdmin() && $barangayId;

// Determine incident's barangay from its zone
$incidentBarangayId = 0;
if ($incident['zone_id']) {
    $bStmt = $pdo->prepare("SELECT barangay_id FROM zones WHERE id = ?");
    $bStmt->execute([$incident['zone_id']]);
    $bRow = $bStmt->fetch();
    if ($bRow) $incidentBarangayId = $bRow['barangay_id'];
}

// For Super Admin: load all Candelaria barangays
$allBarangays = [];
if (isSuperAdmin()) {
    $candelariaBrgys = "'Buenavista East','Buenavista West','Bukal Norte','Bukal Sur','Kinatihan I','Kinatihan II','Malabanban Norte','Malabanban Sur','Mangilag Norte','Mangilag Sur','Masalukot I','Masalukot II','Masalukot III','Masalukot IV','Masalukot V','Masin Norte','Masin Sur','Mayabobo','Pahinga Norte','Pahinga Sur','Poblacion','San Andres','San Isidro','Santa Catalina Norte','Santa Catalina Sur'";
    $allBarangays = $pdo->query("SELECT id, name FROM barangays WHERE name IN ({$candelariaBrgys}) ORDER BY name")->fetchAll();
}

// Load zones/tanods based on role
$activeBarangayId = $scopeToBarangay ? $barangayId : $incidentBarangayId;

if ($activeBarangayId) {
    $zoneStmt = $pdo->prepare("SELECT z.*, COALESCE(z.risk_override, z.risk_level) AS effective_risk FROM zones z WHERE z.barangay_id = ? ORDER BY z.name");
    $zoneStmt->execute([$activeBarangayId]);
    $zones = $zoneStmt->fetchAll();
    $tanodStmt = $pdo->prepare("SELECT * FROM tanods WHERE status = 'Active' AND barangay_id = ? ORDER BY name");
    $tanodStmt->execute([$activeBarangayId]);
    $tanods = $tanodStmt->fetchAll();
} else {
    $zones = $pdo->query("SELECT z.*, COALESCE(z.risk_override, z.risk_level) AS effective_risk FROM zones z ORDER BY z.name")->fetchAll();
    $tanods = $pdo->query("SELECT * FROM tanods WHERE status = 'Active' ORDER BY name")->fetchAll();
}

// Get boundary for map overlay
$boundaryGeoJson = null;
if ($activeBarangayId) {
    $bStmt = $pdo->prepare("SELECT boundary_geojson FROM barangays WHERE id = ?");
    $bStmt->execute([$activeBarangayId]);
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
    $status = $_POST['status'] ?? 'Pending';
    $assigned_tanod_id = intval($_POST['assigned_tanod_id'] ?? 0) ?: null;
    $incident_date = trim($_POST['incident_date'] ?? '') ?: null;
    $incident_time = trim($_POST['incident_time'] ?? '') ?: null;

    // Blotter-specific fields (needed for form re-display on validation failure)
    $complainant_name = trim($_POST['complainant_name'] ?? '');
    $complainant_address = trim($_POST['complainant_address'] ?? '');
    $respondent_name = trim($_POST['respondent_name'] ?? '');
    $respondent_address = trim($_POST['respondent_address'] ?? '');
    $settlement_details = trim($_POST['settlement_details'] ?? '');
    $blotter_type = trim($_POST['blotter_type'] ?? '');

    // Incident-specific fields
    $responding_unit = trim($_POST['responding_unit'] ?? '');
    $num_victims = isset($_POST['num_victims']) && $_POST['num_victims'] !== '' ? intval($_POST['num_victims']) : null;

    if (empty($category)) $errors[] = 'Category is required.';
    if (empty($zone_id)) $errors[] = 'Zone is required.';
    if (empty($description)) $errors[] = 'Description is required.';
    if ($incident_date && !validateDateStr($incident_date)) $errors[] = 'Invalid date format. Use YYYY-MM-DD.';
    if ($incident_time && !preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $incident_time)) $errors[] = 'Invalid time format. Use HH:MM.';

    // Name validation for blotter fields
    if ($reportType === 'blotter') {
        if ($complainant_name && !validateName($complainant_name)) $errors[] = 'Complainant name: only letters, spaces, periods, and hyphens allowed.';
        if ($respondent_name && !validateName($respondent_name)) $errors[] = 'Respondent name: only letters, spaces, periods, and hyphens allowed.';
    }

    if (empty($errors)) {
        $resolved_at = null;
        if ($status === 'Resolved' && $incident['status'] !== 'Resolved') {
            $resolved_at = date('Y-m-d H:i:s');
        } elseif ($status === 'Resolved' && $incident['resolved_at']) {
            $resolved_at = $incident['resolved_at'];
        }

        $stmt = $pdo->prepare("UPDATE incidents SET title=?, category=?, description=?, zone_id=?, street=?, latitude=?, longitude=?, priority=?, status=?, assigned_tanod_id=?, resolved_at=?, incident_date=?, incident_time=?, complainant_name=?, complainant_address=?, respondent_name=?, respondent_address=?, settlement_details=?, blotter_type=?, responding_unit=?, num_victims=? WHERE id=?");
        $stmt->execute([
            $title ? sanitizeInput($title) : null, $category, sanitizeInput($description), $zone_id, sanitizeInput($street),
            $latitude ?: null, $longitude ?: null, $priority, $status,
            $assigned_tanod_id, $resolved_at, $incident_date, $incident_time,
            $complainant_name ? sanitizeInput($complainant_name, 'name') : null,
            $complainant_address ? sanitizeInput($complainant_address) : null,
            $respondent_name ? sanitizeInput($respondent_name, 'name') : null,
            $respondent_address ? sanitizeInput($respondent_address) : null,
            $settlement_details ? sanitizeInput($settlement_details) : null,
            $blotter_type ?: null,
            $responding_unit ? sanitizeInput($responding_unit) : null,
            isset($_POST['num_victims']) && $_POST['num_victims'] !== '' ? intval($_POST['num_victims']) : null,
            $id
        ]);

        setFlash('success', $typeLabel . ' updated successfully.');
        redirect('incidents/view.php?id=' . $id);
    }
} else {
    // Pre-fill from DB
    $title = $incident['title'] ?? '';
    $category = $incident['category'];
    $description = $incident['description'];
    $zone_id = $incident['zone_id'];
    $street = $incident['street'];
    $latitude = $incident['latitude'];
    $longitude = $incident['longitude'];
    $priority = $incident['priority'];
    $status = $incident['status'];
    $assigned_tanod_id = $incident['assigned_tanod_id'];
    $incident_date = $incident['incident_date'] ?? '';
    $incident_time = $incident['incident_time'] ?? '';
    $complainant_name = $incident['complainant_name'] ?? '';
    $complainant_address = $incident['complainant_address'] ?? '';
    $respondent_name = $incident['respondent_name'] ?? '';
    $respondent_address = $incident['respondent_address'] ?? '';
    $settlement_details = $incident['settlement_details'] ?? '';
    $blotter_type = $incident['blotter_type'] ?? '';
    $responding_unit = $incident['responding_unit'] ?? '';
    $num_victims = $incident['num_victims'] ?? '';
}

require_once dirname(__DIR__) . '/includes/header.php';
require_once dirname(__DIR__) . '/includes/sidebar.php';
?>

<div class="max-w-4xl">
    <div class="flex items-center gap-3 mb-6">
        <a href="<?= APP_URL ?>/incidents/view.php?id=<?= $id ?>" class="p-2 text-dark-400 hover:text-dark-600 hover:bg-gray-100 rounded-lg transition-colors">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
        </a>
        <div>
            <h1 class="text-xl font-bold text-dark-900">Edit <?= h($incident['incident_id']) ?></h1>
            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium mt-1 <?= $reportType === 'blotter' ? 'bg-amber-50 text-amber-700' : 'bg-blue-50 text-blue-700' ?>"><?= $typeLabel ?></span>
        </div>
    </div>

    <?php if ($errors): ?>
    <div class="mb-4 px-4 py-3 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm">
        <ul class="list-disc list-inside"><?php foreach ($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul>
    </div>
    <?php endif; ?>

    <form method="POST" class="space-y-6">
        <?= csrfField() ?>

        <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-6">
            <h3 class="text-sm font-semibold text-dark-800 mb-4" data-i18n="form.details_heading"><?= $typeLabel ?> Details</h3>

            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-1.5" data-i18n="form.title">Title</label>
                <input type="text" name="title" value="<?= h($title) ?>"
                    class="w-full px-3 py-2.5 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 outline-none"
                    placeholder="Brief title for the incident">
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1.5" data-i18n="form.category">Category *</label>
                    <select name="category" required class="w-full px-3 py-2.5 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                        <option value="">Select category</option>
                        <?php foreach ($categories as $cat): ?>
                        <option value="<?= h($cat) ?>" <?= $category === $cat ? 'selected' : '' ?>><?= h($cat) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1.5" data-i18n="form.date_of_incident">Date of Incident *</label>
                    <input type="date" name="incident_date" required value="<?= h($incident_date ?? '') ?>"
                        class="w-full px-3 py-2.5 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1.5" data-i18n="form.time_of_incident">Time of Incident</label>
                    <input type="time" name="incident_time" value="<?= h($incident_time ?? '') ?>"
                        class="w-full px-3 py-2.5 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1.5" data-i18n="form.priority">Priority *</label>
                    <select name="priority" required class="w-full px-3 py-2.5 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                        <option value="Low" <?= $priority === 'Low' ? 'selected' : '' ?>>Low</option>
                        <option value="Moderate" <?= $priority === 'Moderate' ? 'selected' : '' ?>>Moderate</option>
                        <option value="High" <?= $priority === 'High' ? 'selected' : '' ?>>High</option>
                        <option value="Urgent" <?= $priority === 'Urgent' ? 'selected' : '' ?>>Urgent</option>
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1.5" data-i18n="form.status">Status *</label>
                    <select name="status" required class="w-full px-3 py-2.5 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                        <option value="Pending" <?= $status === 'Pending' ? 'selected' : '' ?>>Pending</option>
                        <option value="In Progress" <?= $status === 'In Progress' ? 'selected' : '' ?>>In Progress</option>
                        <option value="Resolved" <?= $status === 'Resolved' ? 'selected' : '' ?>>Resolved</option>
                    </select>
                </div>

                <?php if (isSuperAdmin()): ?>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1.5">Barangay *</label>
                    <select name="barangay_id" id="barangaySelect" onchange="loadBarangayData(this.value)" class="w-full px-3 py-2.5 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                        <option value="">Select barangay</option>
                        <?php foreach ($allBarangays as $b): ?>
                        <option value="<?= $b['id'] ?>" <?= $activeBarangayId == $b['id'] ? 'selected' : '' ?>><?= h($b['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1.5">Zone *</label>
                    <select name="zone_id" id="zoneSelect" required class="w-full px-3 py-2.5 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                        <option value="">Select zone</option>
                        <?php foreach ($zones as $z): ?>
                        <option value="<?= $z['id'] ?>" <?= $zone_id == $z['id'] ? 'selected' : '' ?>><?= h($z['name']) ?> (<?= h($z['effective_risk'] ?? 'low') ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1.5" data-i18n="form.street">Street / Location</label>
                    <input type="text" name="street" value="<?= h($street) ?>"
                        class="w-full px-3 py-2.5 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 outline-none"
                        placeholder="e.g. Rizal Street">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1.5" data-i18n="form.assign_tanod">Assign Tanod</label>
                    <select name="assigned_tanod_id" id="tanodSelect" class="w-full px-3 py-2.5 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                        <option value="">Unassigned</option>
                        <?php foreach ($tanods as $t): ?>
                        <option value="<?= $t['id'] ?>" <?= $assigned_tanod_id == $t['id'] ? 'selected' : '' ?>><?= h($t['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="mt-4">
                <label class="block text-sm font-medium text-gray-700 mb-1.5" data-i18n="form.description">Description *</label>
                <textarea name="description" rows="4" required
                    class="w-full px-3 py-2.5 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 outline-none resize-none"
                    placeholder="Provide details about the incident..."><?= h($description) ?></textarea>
            </div>
        </div>

        <?php if ($reportType === 'blotter'): ?>
        <!-- Blotter-specific fields -->
        <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-6">
            <h3 class="text-sm font-semibold text-dark-800 mb-4" data-i18n="form.blotter_info">Blotter Information</h3>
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
                    <input type="text" name="complainant_name" value="<?= h($complainant_name) ?>" data-validate="name"
                        class="w-full px-3 py-2.5 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 outline-none"
                        placeholder="Full name of complainant">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1.5">Complainant Address</label>
                    <input type="text" name="complainant_address" value="<?= h($complainant_address) ?>"
                        class="w-full px-3 py-2.5 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 outline-none"
                        placeholder="Address of complainant">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1.5">Respondent Name</label>
                    <input type="text" name="respondent_name" value="<?= h($respondent_name) ?>" data-validate="name"
                        class="w-full px-3 py-2.5 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 outline-none"
                        placeholder="Full name of respondent">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1.5">Respondent Address</label>
                    <input type="text" name="respondent_address" value="<?= h($respondent_address) ?>"
                        class="w-full px-3 py-2.5 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 outline-none"
                        placeholder="Address of respondent">
                </div>
            </div>
            <div class="mt-4">
                <label class="block text-sm font-medium text-gray-700 mb-1.5">Settlement Details</label>
                <textarea name="settlement_details" rows="3"
                    class="w-full px-3 py-2.5 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 outline-none resize-none"
                    placeholder="Details of settlement or resolution (if any)..."><?= h($settlement_details) ?></textarea>
            </div>
        </div>
        <?php endif; ?>

        <?php if ($reportType === 'incident'): ?>
        <!-- Incident-specific fields -->
        <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-6">
            <h3 class="text-sm font-semibold text-dark-800 mb-4" data-i18n="form.incident_info">Incident Information</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1.5">Responding Unit</label>
                    <input type="text" name="responding_unit" value="<?= h($responding_unit) ?>"
                        class="w-full px-3 py-2.5 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 outline-none"
                        placeholder="e.g. Tanod Team Alpha, PNP Unit">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1.5">Number of Victims</label>
                    <input type="number" name="num_victims" min="0" value="<?= h($num_victims) ?>"
                        class="w-full px-3 py-2.5 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 outline-none"
                        placeholder="0">
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Map Picker -->
        <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-6">
            <h3 class="text-sm font-semibold text-dark-800 mb-4" data-i18n="form.location">Location (Click on map to set)</h3>
            <div id="mapPicker" class="h-72 rounded-lg border border-gray-200 mb-3"></div>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs text-dark-400 mb-1">Latitude</label>
                    <input type="text" name="latitude" id="latitude" value="<?= h($latitude) ?>" readonly
                        class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm bg-gray-50">
                </div>
                <div>
                    <label class="block text-xs text-dark-400 mb-1">Longitude</label>
                    <input type="text" name="longitude" id="longitude" value="<?= h($longitude) ?>" readonly
                        class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm bg-gray-50">
                </div>
            </div>
        </div>

        <div class="flex items-center gap-3">
            <button type="submit" class="px-6 py-2.5 bg-blue-600 text-white rounded-lg text-sm font-medium hover:bg-blue-700 transition-colors shadow-sm" data-i18n="btn.update_record">
            Update <?= $typeLabel ?>
            </button>
            <a href="<?= APP_URL ?>/incidents/view.php?id=<?= $id ?>" class="px-6 py-2.5 border border-gray-300 text-dark-600 rounded-lg text-sm hover:bg-gray-50 transition-colors" data-i18n="btn.cancel">Cancel</a>
            <div class="ml-auto">
                <a href="<?= APP_URL ?>/api/export_incident.php?id=<?= $id ?>"
                    class="inline-flex items-center gap-2 px-4 py-2.5 bg-emerald-600 text-white rounded-lg text-sm font-medium hover:bg-emerald-700 transition-colors shadow-sm" data-i18n="incident.export_docx">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                    Export DOCX
                </a>
            </div>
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

// Draw initial boundary and zones (if available)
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

// If values already exist, show marker
const existingLat = document.getElementById('latitude').value;
const existingLng = document.getElementById('longitude').value;
if (existingLat && existingLng) {
    marker = L.marker([parseFloat(existingLat), parseFloat(existingLng)]).addTo(pickerMap);
    pickerMap.setView([parseFloat(existingLat), parseFloat(existingLng)], 16);
}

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
