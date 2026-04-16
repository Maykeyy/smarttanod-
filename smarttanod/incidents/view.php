<?php
/**
 * SmartTanod - View Incident
 */
require_once dirname(__DIR__) . '/config.php';
require_once dirname(__DIR__) . '/helpers.php';
requireLogin();

// Prevent browser caching — ensures fresh data after edits
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

$id = intval($_GET['id'] ?? 0);
if (!$id) {
    redirect('incidents/index.php');
}

$stmt = $pdo->prepare("SELECT i.*, z.name as zone_name, z.direction as zone_direction, t.name as tanod_name FROM incidents i LEFT JOIN zones z ON i.zone_id = z.id LEFT JOIN tanods t ON i.assigned_tanod_id = t.id WHERE i.id = ?");
$stmt->execute([$id]);
$incident = $stmt->fetch();

if (!$incident) {
    setFlash('error', 'Incident not found.');
    redirect('incidents/index.php');
}

// Determine report type early for redirects (before potential deletion)
$preDeleteType = 'incident';
$preTypeStmt = $pdo->prepare("SELECT report_type FROM incidents WHERE id = ?");
$preTypeStmt->execute([$id]);
$preTypeRow = $preTypeStmt->fetch();
if ($preTypeRow) $preDeleteType = $preTypeRow['report_type'] ?? 'incident';

// Handle admin-level direct delete (immediate)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_incident'])) {
    validateCSRFToken($_POST['csrf_token'] ?? '');
    if (isAdminLevel()) {
        // Barangay Admin: verify incident belongs to their barangay
        if (!isSuperAdmin()) {
            $checkStmt = $pdo->prepare("SELECT i.id FROM incidents i JOIN zones z ON i.zone_id = z.id WHERE i.id = ? AND z.barangay_id = ?");
            $checkStmt->execute([$id, $_SESSION['barangay_id'] ?? 0]);
            if (!$checkStmt->fetch()) {
                setFlash('error', 'Access denied. You can only delete records from your barangay.');
                redirect('incidents/index.php?type=' . $preDeleteType);
            }
        }
        // Delete related evidence files from disk
        $evStmt = $pdo->prepare("SELECT file_path FROM evidence WHERE incident_id = ?");
        $evStmt->execute([$id]);
        while ($ev = $evStmt->fetch()) {
            $filePath = UPLOAD_DIR . $ev['file_path'];
            if (file_exists($filePath)) @unlink($filePath);
        }
        $pdo->prepare("DELETE FROM evidence WHERE incident_id = ?")->execute([$id]);
        $pdo->prepare("DELETE FROM incidents WHERE id = ?")->execute([$id]);
        $pdo->prepare("DELETE FROM approval_requests WHERE entity_type = 'incident' AND entity_id = ?")->execute([$id]);
        $typeWord = $preDeleteType === 'blotter' ? 'Blotter' : 'Incident';
        setFlash('success', $typeWord . ' deleted successfully.');
        redirect('incidents/index.php?type=' . $preDeleteType);
    }
}

// Handle clerk deletion request (creates approval request)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request_deletion'])) {
    validateCSRFToken($_POST['csrf_token'] ?? '');
    // Fetch incident info for request_data
    $incStmt = $pdo->prepare("SELECT i.incident_id, i.category, i.description, z.barangay_id FROM incidents i LEFT JOIN zones z ON i.zone_id = z.id WHERE i.id = ?");
    $incStmt->execute([$id]);
    $incInfo = $incStmt->fetch();
    if ($incInfo) {
        $requestData = json_encode([
            'incident_id' => $incInfo['incident_id'],
            'category' => $incInfo['category'],
            'description' => substr($incInfo['description'] ?? '', 0, 200)
        ]);
        $pdo->prepare(
            "INSERT INTO approval_requests (entity_type, entity_id, action, requested_by, request_data, status, barangay_id) VALUES ('incident', ?, 'delete', ?, ?, 'pending', ?)"
        )->execute([$id, $_SESSION['user_id'] ?? 0, $requestData, $incInfo['barangay_id'] ?? 0]);
        $pdo->prepare("UPDATE incidents SET deletion_requested = 1 WHERE id = ?")->execute([$id]);
        setFlash('success', 'Deletion request submitted for approval.');
    }
    redirect("incidents/view.php?id=$id");
}

$pageTitle = $incident['incident_id'];
$reportType = $incident['report_type'] ?? 'incident';
$typeLabel = $reportType === 'blotter' ? 'Blotter' : 'Incident';
$conversionHistory = json_decode($incident['conversion_history'] ?? '[]', true) ?: [];

// Fetch evidence
$evidenceStmt = $pdo->prepare("SELECT e.*, u.name as uploader_name FROM evidence e LEFT JOIN users u ON e.uploaded_by = u.id WHERE e.incident_id = ? ORDER BY e.created_at DESC");
$evidenceStmt->execute([$id]);
$evidenceList = $evidenceStmt->fetchAll();

// ─── Fetch boundary + zones for the incident's barangay (map upgrade) ───
$viewBoundaryGeoJson = null;
$viewZonesData = [];
$incidentBarangayId = 0;
if ($incident['zone_id']) {
    $bStmt = $pdo->prepare("SELECT barangay_id FROM zones WHERE id = ?");
    $bStmt->execute([$incident['zone_id']]);
    $bRow = $bStmt->fetch();
    if ($bRow) $incidentBarangayId = (int)$bRow['barangay_id'];
}
if ($incidentBarangayId) {
    $bndStmt = $pdo->prepare("SELECT boundary_geojson FROM barangays WHERE id = ?");
    $bndStmt->execute([$incidentBarangayId]);
    $bndRow = $bndStmt->fetch();
    if ($bndRow && $bndRow['boundary_geojson']) {
        $viewBoundaryGeoJson = $bndRow['boundary_geojson'];
    }
    $zStmt = $pdo->prepare("SELECT z.id, z.name, z.geojson, z.direction, COALESCE(z.risk_override, z.risk_level) AS effective_risk FROM zones z WHERE z.barangay_id = ?");
    $zStmt->execute([$incidentBarangayId]);
    $viewZonesData = $zStmt->fetchAll(PDO::FETCH_ASSOC);
}

require_once dirname(__DIR__) . '/includes/header.php';
require_once dirname(__DIR__) . '/includes/sidebar.php';
?>

<div class="max-w-4xl">
    <!-- Header -->
    <div class="flex items-center justify-between mb-6">
        <div class="flex items-center gap-3">
            <a href="<?= APP_URL ?>/incidents/index.php?type=<?= h($reportType) ?>"
                class="p-2 text-dark-400 hover:text-dark-600 hover:bg-gray-100 rounded-lg transition-colors">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
                </svg>
            </a>
            <div>
                <h1 class="text-xl font-bold text-dark-900"><?= h($incident['incident_id']) ?></h1>
                <?php if (!empty($incident['title'])): ?>
                    <p class="text-sm font-medium text-dark-600 mt-0.5"><?= h($incident['title']) ?></p>
                <?php endif; ?>
                <div class="flex items-center gap-2 mt-1">
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium <?= $reportType === 'blotter' ? 'bg-amber-50 text-amber-700 border border-amber-200' : 'bg-blue-50 text-blue-700 border border-blue-200' ?>"><?= $typeLabel ?></span>
                    <span class="text-sm text-dark-400">Reported <?= formatDateTime($incident['created_at']) ?></span>
                </div>
            </div>
        </div>
        <div class="flex items-center gap-2">
            <a href="<?= APP_URL ?>/incidents/edit.php?id=<?= $incident['id'] ?>"
                class="inline-flex items-center gap-2 px-4 py-2 bg-amber-500 text-white rounded-lg text-sm font-medium hover:bg-amber-600 transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z">
                    </path>
                </svg>
                Edit
            </a>
            <a href="<?= APP_URL ?>/api/export_incident.php?id=<?= $incident['id'] ?>"
                class="inline-flex items-center gap-2 px-4 py-2 bg-emerald-600 text-white rounded-lg text-sm font-medium hover:bg-emerald-700 transition-colors shadow-sm">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
                Export DOCX
            </a>
            <?php if (empty($incident['deletion_requested'])): ?>
                <?php if (isAdminLevel()): ?>
                <!-- Admin: Direct delete -->
                <form method="POST" class="inline">
                    <?= csrfField() ?>
                    <button type="submit" name="delete_incident" value="1"
                        onclick="event.preventDefault(); confirmAction({title:'Delete Incident', message:'Are you sure you want to permanently delete this incident? This action cannot be undone.', confirmText:'Delete', style:'danger', submitName:'delete_incident', form:this.closest('form')})"
                        class="inline-flex items-center gap-2 px-4 py-2 bg-red-500 text-white rounded-lg text-sm font-medium hover:bg-red-600 transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                        </svg>
                        Delete
                    </button>
                </form>
                <?php else: ?>
                <!-- Clerk: Request deletion -->
                <form method="POST" class="inline">
                    <?= csrfField() ?>
                    <button type="submit" name="request_deletion" value="1"
                        onclick="event.preventDefault(); confirmAction({title:'Request Deletion', message:'Request deletion of this incident? An admin must approve it before it is removed.', confirmText:'Request Deletion', style:'danger', submitName:'request_deletion', form:this.closest('form')})"
                        class="inline-flex items-center gap-2 px-4 py-2 bg-red-500 text-white rounded-lg text-sm font-medium hover:bg-red-600 transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                        </svg>
                        Delete
                    </button>
                </form>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>

    <?php if (!empty($incident['deletion_requested'])): ?>
        <!-- Deletion Requested Banner -->
        <div class="mb-4 px-4 py-3 bg-yellow-50 border border-yellow-200 rounded-lg flex items-center justify-between">
            <div class="flex items-center gap-2 text-sm text-yellow-800">
                <svg class="w-5 h-5 text-yellow-500" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd"
                        d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z"
                        clip-rule="evenodd" />
                </svg>
                <strong>Deletion Requested</strong> — This incident is pending admin approval for deletion.
            </div>
            <?php if (isAdminLevel()): ?>
                <div class="flex gap-2">
                    <form method="POST" class="inline">
                        <?= csrfField() ?>
                        <button type="submit" name="delete_incident" value="1"
                            onclick="event.preventDefault(); confirmAction({title:'Delete Incident', message:'Permanently delete this incident? This action cannot be undone.', confirmText:'Delete Permanently', style:'danger', submitName:'delete_incident', form:this.closest('form')})"
                            class="px-3 py-1.5 bg-red-600 text-white rounded-lg text-xs font-medium hover:bg-red-700 transition-colors">Approve
                            Delete</button>
                    </form>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Details -->
        <div class="lg:col-span-2 space-y-6">
            <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-6">
                <h3 class="text-sm font-semibold text-dark-800 mb-4" data-i18n="view.incident_details">Incident Details</h3>
                <dl class="grid grid-cols-2 gap-4 text-sm">
                    <div>
                        <dt class="text-dark-400 text-xs" data-i18n="th.category">Category</dt>
                        <dd class="font-medium mt-0.5"><?= h($incident['category']) ?></dd>
                    </div>
                    <div>
                        <dt class="text-dark-400 text-xs" data-i18n="th.priority">Priority</dt>
                        <dd class="mt-0.5">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium
                                <?php
                                switch ($incident['priority']) {
                                    case 'Low':
                                        echo 'bg-gray-50 text-gray-600';
                                        break;
                                    case 'Moderate':
                                        echo 'bg-amber-50 text-amber-700';
                                        break;
                                    case 'High':
                                        echo 'bg-orange-50 text-orange-700';
                                        break;
                                    case 'Urgent':
                                        echo 'bg-red-50 text-red-700';
                                        break;
                                }
                                ?>">
                                <?= h($incident['priority']) ?>
                            </span>
                        </dd>
                    </div>
                    <div>
                        <dt class="text-dark-400 text-xs" data-i18n="th.status">Status</dt>
                        <dd class="mt-0.5">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium
                                <?php
                                switch ($incident['status']) {
                                    case 'Pending':
                                        echo 'bg-yellow-50 text-yellow-700';
                                        break;
                                    case 'In Progress':
                                        echo 'bg-blue-50 text-blue-700';
                                        break;
                                    case 'Resolved':
                                        echo 'bg-green-50 text-green-700';
                                        break;
                                }
                                ?>">
                                <?= h($incident['status']) ?>
                            </span>
                        </dd>
                    </div>
                    <div>
                        <dt class="text-dark-400 text-xs" data-i18n="th.zone">Zone</dt>
                        <dd class="font-medium mt-0.5"><?= h($incident['zone_name'] ?? '-') ?>
                            (<?= h($incident['zone_direction'] ?? '') ?>)</dd>
                    </div>
                    <div>
                        <dt class="text-dark-400 text-xs" data-i18n="form.street">Street</dt>
                        <dd class="font-medium mt-0.5"><?= h($incident['street'] ?: '-') ?></dd>
                    </div>
                    <div>
                        <dt class="text-dark-400 text-xs" data-i18n="form.date_of_incident">Date of Incident</dt>
                        <dd class="font-medium mt-0.5">
                            <?= $incident['incident_date'] ? date('F j, Y', strtotime($incident['incident_date'])) : '-' ?>
                        </dd>
                    </div>
                    <div>
                        <dt class="text-dark-400 text-xs" data-i18n="form.time_of_incident">Time of Incident</dt>
                        <dd class="font-medium mt-0.5">
                            <?= !empty($incident['incident_time']) ? date('g:i A', strtotime($incident['incident_time'])) : '-' ?>
                        </dd>
                    </div>
                    <div>
                        <dt class="text-dark-400 text-xs" data-i18n="form.assign_tanod">Assigned Tanod</dt>
                        <dd class="font-medium mt-0.5"><?= h($incident['tanod_name'] ?? 'Unassigned') ?></dd>
                    </div>
                </dl>

                <?php if ($reportType === 'blotter'): ?>
                <div class="mt-4 pt-4 border-t border-gray-100">
                    <h4 class="text-sm font-semibold text-dark-800 mb-3" data-i18n="form.blotter_info">Blotter Information</h4>
                    <dl class="grid grid-cols-2 gap-4 text-sm">
                        <div>
                            <dt class="text-dark-400 text-xs" data-i18n="th.complainant">Complainant</dt>
                            <dd class="font-medium mt-0.5"><?= h($incident['complainant_name'] ?? '-') ?></dd>
                        </div>
                        <div>
                            <dt class="text-dark-400 text-xs" data-i18n="th.respondent">Respondent</dt>
                            <dd class="font-medium mt-0.5"><?= h($incident['respondent_name'] ?? '-') ?></dd>
                        </div>
                    </dl>
                    <?php if (!empty($incident['settlement_details'])): ?>
                    <div class="mt-3">
                        <dt class="text-dark-400 text-xs mb-1">Settlement Details</dt>
                        <dd class="text-sm text-dark-700 leading-relaxed"><?= nl2br(h($incident['settlement_details'])) ?></dd>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <div class="mt-4 pt-4 border-t border-gray-100">
                    <dt class="text-dark-400 text-xs mb-1" data-i18n="form.description">Description</dt>
                    <dd class="text-sm text-dark-700 leading-relaxed"><?= nl2br(h($incident['description'])) ?></dd>
                </div>
            </div>

            <!-- Evidence Section -->
            <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-sm font-semibold text-dark-800" data-i18n="view.evidence">Evidence (<span id="evidenceCount"><?= count($evidenceList) ?></span>)</h3>
                </div>

                <!-- Upload Evidence Zone -->
                <div id="viewUploadZone" class="mb-4">
                    <div class="border-2 border-dashed border-gray-300 rounded-xl p-4 hover:border-blue-400 transition-all cursor-pointer relative"
                         onclick="document.getElementById('viewFileInput').click()" id="viewDropArea">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 bg-blue-50 rounded-lg flex items-center justify-center flex-shrink-0">
                                <svg class="w-5 h-5 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path></svg>
                            </div>
                            <div class="flex-1">
                                <p class="text-sm font-medium text-dark-700">Drop files here or click to upload evidence</p>
                                <p class="text-xs text-dark-400 mt-0.5">Images, Videos, PDF, WebP • Max 25MB each</p>
                            </div>
                        </div>
                        <input type="file" id="viewFileInput" multiple accept="image/*,video/*,.pdf,.webp" class="hidden">
                    </div>
                    <div id="viewUploadProgress" class="space-y-2 mt-2 hidden"></div>
                </div>

                <!-- Evidence Grid -->
                <div id="viewEvidenceGrid">
                <?php if (empty($evidenceList)): ?>
                    <p class="text-sm text-dark-400" id="viewEmptyEvidence">No evidence uploaded yet.</p>
                <?php else: ?>
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                        <?php foreach ($evidenceList as $ev):
                            $fileUrl = APP_URL . '/uploads/' . $ev['file_path'];
                            $isImage = strpos($ev['file_type'] ?? '', 'image') === 0;
                            $isVideo = strpos($ev['file_type'] ?? '', 'video') === 0;
                        ?>
                            <div class="border border-gray-200 rounded-lg p-2 hover:border-blue-300 transition-colors">
                                <?php if ($isImage): ?>
                                    <img src="<?= h($fileUrl) ?>" alt="Evidence"
                                        class="w-full h-24 object-cover rounded cursor-pointer" loading="lazy">
                                <?php elseif ($isVideo): ?>
                                    <div class="w-full h-24 bg-gray-800 rounded flex items-center justify-center relative">
                                        <video src="<?= h($fileUrl) ?>" class="w-full h-full object-cover rounded" preload="metadata"></video>
                                        <div class="absolute inset-0 flex items-center justify-center">
                                            <div class="w-10 h-10 bg-white bg-opacity-90 rounded-full flex items-center justify-center">
                                                <svg class="w-5 h-5 text-blue-600 ml-0.5" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"></path></svg>
                                            </div>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <div class="w-full h-24 bg-gray-50 rounded flex items-center justify-center">
                                        <svg class="w-8 h-8 text-dark-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z">
                                            </path>
                                        </svg>
                                    </div>
                                <?php endif; ?>
                                <div class="mt-1.5">
                                    <p class="text-xs text-dark-500 truncate"><?= h(basename($ev['file_path'])) ?></p>
                                    <p class="text-xs text-dark-400"><?= formatDate($ev['created_at']) ?></p>
                                </div>
                                <a href="<?= h($fileUrl) ?>" download
                                    class="block mt-1 text-center text-xs text-blue-600 hover:underline">Download</a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Sidebar info & map -->
        <div class="space-y-6">
            <?php if ($incident['latitude'] && $incident['longitude']): ?>
                <div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
                    <div class="px-4 py-3 border-b border-gray-100 flex items-center justify-between">
                        <h3 class="text-sm font-semibold text-dark-800" data-i18n="view.location">Location</h3>
                        <button type="button" id="viewTileToggle" class="text-xs px-2 py-1 rounded bg-gray-100 hover:bg-gray-200 text-dark-500 transition-colors">Satellite</button>
                    </div>
                    <div id="incidentMap" class="h-72"></div>
                    <div class="px-4 py-2 text-xs text-dark-400">
                        <?= h($incident['latitude']) ?>, <?= h($incident['longitude']) ?>
                        <?php if (!empty($incident['zone_name'])): ?>
                            — <?= h($incident['zone_name']) ?>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

            <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-4">
                <h3 class="text-sm font-semibold text-dark-800 mb-3" data-i18n="view.timeline">Timeline</h3>
                <div class="space-y-3 text-xs">
                    <div class="flex gap-3">
                        <div class="w-2 h-2 bg-blue-500 rounded-full mt-1 flex-shrink-0"></div>
                        <div>
                            <p class="font-medium text-dark-700">Created</p>
                            <p class="text-dark-400"><?= formatDateTime($incident['created_at']) ?></p>
                        </div>
                    </div>
                    <?php if ($incident['resolved_at']): ?>
                        <div class="flex gap-3">
                            <div class="w-2 h-2 bg-green-500 rounded-full mt-1 flex-shrink-0"></div>
                            <div>
                                <p class="font-medium text-dark-700">Resolved</p>
                                <p class="text-dark-400"><?= formatDateTime($incident['resolved_at']) ?></p>
                            </div>
                        </div>
                    <?php endif; ?>
                    <?php foreach ($conversionHistory as $conv): ?>
                        <div class="flex gap-3">
                            <div class="w-2 h-2 bg-purple-500 rounded-full mt-1 flex-shrink-0"></div>
                            <div>
                                <p class="font-medium text-dark-700">Converted <?= h(ucfirst($conv['from_type'] ?? '')) ?> → <?= h(ucfirst($conv['to_type'] ?? '')) ?></p>
                                <p class="text-dark-400">ID changed: <?= h($conv['from_id'] ?? '') ?> → <?= h($conv['to_id'] ?? '') ?></p>
                                <p class="text-dark-400"><?= !empty($conv['converted_at']) ? formatDateTime($conv['converted_at']) : '' ?></p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if ($incident['latitude'] && $incident['longitude']): ?>
    <script src="https://cdn.jsdelivr.net/npm/@turf/turf@6/turf.min.js"></script>
    <script>
    (function() {
        const lat = <?= $incident['latitude'] ?>;
        const lng = <?= $incident['longitude'] ?>;
        const boundaryRaw = <?= $viewBoundaryGeoJson ? $viewBoundaryGeoJson : 'null' ?>;
        const zonesRaw = <?= json_encode($viewZonesData) ?>;

        const streetTile = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '© OSM' });
        const satTile = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', { attribution: '© Esri' });

        const incMap = L.map('incidentMap', { layers: [streetTile] }).setView([lat, lng], 15);
        let currentTile = 'street';

        document.getElementById('viewTileToggle').addEventListener('click', function() {
            if (currentTile === 'street') {
                incMap.removeLayer(streetTile); incMap.addLayer(satTile);
                this.textContent = 'Street'; currentTile = 'satellite';
            } else {
                incMap.removeLayer(satTile); incMap.addLayer(streetTile);
                this.textContent = 'Satellite'; currentTile = 'street';
            }
        });

        // Boundary layer
        if (boundaryRaw) {
            try {
                const boundaryGeo = typeof boundaryRaw === 'string' ? JSON.parse(boundaryRaw) : boundaryRaw;
                const boundaryCoords = boundaryGeo.type === 'Feature' ? boundaryGeo.geometry.coordinates : (boundaryGeo.type === 'Polygon' ? boundaryGeo.coordinates : null);

                if (boundaryCoords) {
                    // World mask
                    const outerRing = [[-90,-180],[-90,180],[90,180],[90,-180],[-90,-180]];
                    const innerRing = boundaryCoords[0].map(c => [c[1], c[0]]);
                    L.polygon([outerRing, innerRing], { color: 'transparent', fillColor: '#ffffff', fillOpacity: 0.7 }).addTo(incMap);

                    // Boundary outline
                    L.geoJSON(boundaryGeo, { style: { color: '#3b82f6', weight: 2.5, fillOpacity: 0.03, dashArray: '6 4' } }).addTo(incMap);
                }

                // Zones with risk colors
                const riskColors = { high: '#ef4444', moderate: '#f59e0b', low: '#22c55e' };
                zonesRaw.forEach(z => {
                    if (!z.geojson) return;
                    try {
                        let zoneGeo = typeof z.geojson === 'string' ? JSON.parse(z.geojson) : z.geojson;
                        const risk = (z.effective_risk || 'low').toLowerCase();
                        const color = riskColors[risk] || '#94a3b8';

                        // Clip zone to boundary
                        if (boundaryCoords) {
                            try {
                                const bPoly = turf.polygon(boundaryCoords);
                                const zFeature = zoneGeo.type === 'Feature' ? zoneGeo : { type: 'Feature', geometry: zoneGeo, properties: {} };
                                const clipped = turf.intersect(zFeature, bPoly);
                                if (clipped) zoneGeo = clipped;
                            } catch(e) {}
                        }

                        const isCurrentZone = z.id == <?= (int)$incident['zone_id'] ?>;
                        L.geoJSON(zoneGeo, {
                            style: {
                                color: color,
                                weight: isCurrentZone ? 3 : 1.5,
                                fillColor: color,
                                fillOpacity: isCurrentZone ? 0.35 : 0.15,
                                dashArray: isCurrentZone ? '' : '3 3'
                            }
                        }).bindTooltip(`<strong>${z.name || 'Zone'}</strong><br>Risk: ${risk.charAt(0).toUpperCase() + risk.slice(1)}`, { sticky: true, className: 'leaflet-tooltip' }).addTo(incMap);
                    } catch(e) {}
                });
            } catch(e) { console.warn('Boundary parse error:', e); }
        }

        // Incident marker (on top)
        const marker = L.marker([lat, lng], { zIndexOffset: 1000 }).addTo(incMap);
        marker.bindPopup('<strong><?= h($incident['incident_id']) ?></strong><br><?= h($incident['category'] ?? '') ?>').openPopup();

        setTimeout(() => incMap.invalidateSize(), 300);
    })();
    </script>
<?php endif; ?>

<!-- Auto-trigger deletion when navigating with #delete hash -->
<script>
    document.addEventListener('DOMContentLoaded', function () {
        if (window.location.hash === '#delete') {
            // Admin: direct delete button
            const adminBtn = document.querySelector('form button[name="delete_incident"]');
            // Clerk: request deletion button
            const clerkBtn = document.querySelector('form button[name="request_deletion"]');
            const btn = adminBtn || clerkBtn;
            if (btn) {
                const form = btn.closest('form');
                const isAdmin = !!adminBtn;
                confirmAction({
                    title: isAdmin ? 'Delete Incident' : 'Request Deletion',
                    message: isAdmin ? 'Are you sure you want to permanently delete this incident? This action cannot be undone.' : 'Request deletion of this incident? An admin must approve it before it is removed.',
                    confirmText: isAdmin ? 'Delete' : 'Request Deletion',
                    style: 'danger',
                    submitName: isAdmin ? 'delete_incident' : 'request_deletion',
                    form: form
                });
            }
            history.replaceState(null, '', window.location.pathname + window.location.search);
        }
    });
</script>

<script>
// ─── Evidence Upload for this Incident ───
const VIEW_APP_URL = '<?= APP_URL ?>';
const VIEW_INCIDENT_ID = <?= $incident['id'] ?>;

const viewDropArea = document.getElementById('viewDropArea');
const viewFileInput = document.getElementById('viewFileInput');
const viewProgressArea = document.getElementById('viewUploadProgress');
const viewEvidenceGrid = document.getElementById('viewEvidenceGrid');

// Drag and drop
['dragenter', 'dragover'].forEach(evt => {
    viewDropArea.addEventListener(evt, e => {
        e.preventDefault(); e.stopPropagation();
        viewDropArea.classList.add('border-blue-500', 'bg-blue-50');
    });
});
['dragleave', 'drop'].forEach(evt => {
    viewDropArea.addEventListener(evt, e => {
        e.preventDefault(); e.stopPropagation();
        viewDropArea.classList.remove('border-blue-500', 'bg-blue-50');
    });
});

viewDropArea.addEventListener('drop', e => {
    const files = e.dataTransfer.files;
    if (files.length) viewUploadFiles(files);
});

viewFileInput.addEventListener('change', () => {
    if (viewFileInput.files.length) viewUploadFiles(viewFileInput.files);
    viewFileInput.value = '';
});

function viewUploadFiles(files) {
    viewProgressArea.classList.remove('hidden');
    Array.from(files).forEach(file => {
        const progressId = 'vp_' + Date.now() + '_' + Math.random().toString(36).substr(2, 5);
        const originalSize = viewFormatSize(file.size);
        viewProgressArea.insertAdjacentHTML('beforeend', `
            <div id="${progressId}" class="flex items-center gap-3 p-3 bg-white rounded-lg border border-gray-200 shadow-sm">
                <div class="w-8 h-8 bg-blue-50 rounded-lg flex items-center justify-center flex-shrink-0">
                    <svg class="w-4 h-4 text-blue-500 animate-spin" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                    </svg>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-sm font-medium text-dark-700 truncate">${file.name}</p>
                    <div class="flex items-center gap-2 mt-0.5">
                        <span class="text-[10px] text-gray-400">${originalSize}</span>
                        <div class="flex-1 bg-gray-200 rounded-full h-1.5">
                            <div class="bg-blue-500 h-1.5 rounded-full transition-all" style="width: 0%" id="${progressId}_bar"></div>
                        </div>
                    </div>
                </div>
                <span class="text-xs text-dark-400" id="${progressId}_pct">0%</span>
            </div>
        `);

        // Compress images client-side before uploading
        if (file.type.startsWith('image/') && file.size > 500 * 1024) {
            viewCompressImage(file, 1920, 0.8).then(blob => {
                viewDoUpload(blob, file.name, progressId);
            }).catch(() => viewDoUpload(file, file.name, progressId));
        } else {
            viewDoUpload(file, file.name, progressId);
        }
    });
}

function viewCompressImage(file, maxDim, quality) {
    return new Promise((resolve, reject) => {
        const img = new Image();
        const url = URL.createObjectURL(file);
        img.onload = () => {
            URL.revokeObjectURL(url);
            let w = img.width, h = img.height;
            if (w > maxDim || h > maxDim) {
                if (w > h) { h = Math.round(h * maxDim / w); w = maxDim; }
                else { w = Math.round(w * maxDim / h); h = maxDim; }
            }
            const canvas = document.createElement('canvas');
            canvas.width = w; canvas.height = h;
            canvas.getContext('2d').drawImage(img, 0, 0, w, h);
            canvas.toBlob(blob => { if (blob) resolve(blob); else reject(); }, 'image/jpeg', quality);
        };
        img.onerror = reject;
        img.src = url;
    });
}

function viewFormatSize(bytes) {
    if (bytes < 1024) return bytes + ' B';
    if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB';
    return (bytes / (1024 * 1024)).toFixed(1) + ' MB';
}

function viewDoUpload(blob, filename, progressId) {
    const formData = new FormData();
    formData.append('incident_id', VIEW_INCIDENT_ID);
    formData.append('evidence_file', blob, filename);

    const xhr = new XMLHttpRequest();
    xhr.open('POST', VIEW_APP_URL + '/api/upload_evidence.php');

    xhr.upload.addEventListener('progress', e => {
        if (e.lengthComputable) {
            const pct = Math.round((e.loaded / e.total) * 100);
            document.getElementById(progressId + '_bar').style.width = pct + '%';
            document.getElementById(progressId + '_pct').textContent = pct + '%';
        }
    });

    xhr.onload = function() {
        const el = document.getElementById(progressId);
        try {
            const res = JSON.parse(xhr.responseText);
            if (res.success) {
                el.innerHTML = `
                    <div class="w-8 h-8 bg-green-50 rounded-lg flex items-center justify-center flex-shrink-0">
                        <svg class="w-4 h-4 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                        </svg>
                    </div>
                    <p class="text-sm text-green-700 font-medium">${filename} uploaded</p>
                `;
                // Remove empty state message
                const empty = document.getElementById('viewEmptyEvidence');
                if (empty) empty.remove();

                // Add evidence card to grid
                viewAddEvidenceCard(res.evidence);

                // Update count
                const countEl = document.getElementById('evidenceCount');
                if (countEl) countEl.textContent = parseInt(countEl.textContent || '0') + 1;

                setTimeout(() => { el.remove(); if (!viewProgressArea.children.length) viewProgressArea.classList.add('hidden'); }, 3000);
            } else {
                el.innerHTML = `
                    <div class="w-8 h-8 bg-red-50 rounded-lg flex items-center justify-center flex-shrink-0">
                        <svg class="w-4 h-4 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </div>
                    <p class="text-sm text-red-700">${filename}: ${res.error}</p>
                `;
            }
        } catch(e) {
            el.innerHTML = '<p class="text-sm text-red-700">Upload failed for ' + filename + '</p>';
        }
    };

    xhr.onerror = function() {
        document.getElementById(progressId).innerHTML = '<p class="text-sm text-red-700">Network error uploading ' + filename + '</p>';
    };

    xhr.send(formData);
}

function viewAddEvidenceCard(ev) {
    const isImage = ev.file_type.startsWith('image');
    const isVideo = ev.file_type.startsWith('video');
    let preview = '';
    if (isImage) {
        preview = `<img src="${ev.file_url}" alt="Evidence" class="w-full h-24 object-cover rounded cursor-pointer" loading="lazy">`;
    } else if (isVideo) {
        preview = `<div class="w-full h-24 bg-gray-800 rounded flex items-center justify-center relative">
            <video src="${ev.file_url}" class="w-full h-full object-cover rounded" preload="metadata"></video>
            <div class="absolute inset-0 flex items-center justify-center">
                <div class="w-10 h-10 bg-white bg-opacity-90 rounded-full flex items-center justify-center">
                    <svg class="w-5 h-5 text-blue-600 ml-0.5" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"></path></svg>
                </div>
            </div>
        </div>`;
    } else {
        preview = `<div class="w-full h-24 bg-gray-50 rounded flex items-center justify-center">
            <svg class="w-8 h-8 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path>
            </svg>
        </div>`;
    }

    // Ensure grid container exists
    let gridDiv = viewEvidenceGrid.querySelector('.grid');
    if (!gridDiv) {
        viewEvidenceGrid.innerHTML = '<div class="grid grid-cols-2 sm:grid-cols-3 gap-3"></div>';
        gridDiv = viewEvidenceGrid.querySelector('.grid');
    }

    const card = document.createElement('div');
    card.className = 'border border-gray-200 rounded-lg p-2 hover:border-blue-300 transition-colors';
    card.style.animation = 'fadeIn 0.3s ease-out';
    card.innerHTML = `
        ${preview}
        <div class="mt-1.5">
            <p class="text-xs text-dark-500 truncate">${ev.file_path}</p>
            <p class="text-xs text-dark-400">${ev.created_at}</p>
        </div>
        <a href="${ev.file_url}" download class="block mt-1 text-center text-xs text-blue-600 hover:underline">Download</a>
    `;
    gridDiv.insertBefore(card, gridDiv.firstChild);
}
</script>

<style>
@keyframes fadeIn {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
}
</style>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>