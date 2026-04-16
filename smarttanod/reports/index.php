<?php
/**
 * SmartTanod - Reports
 * Professional, data-driven report system with enhanced UI and DOCX export.
 * - Barangay-scoped for non-admin users
 * - Admin: view all + barangay filter dropdown
 */
require_once dirname(__DIR__) . '/config.php';
require_once dirname(__DIR__) . '/helpers.php';
requireLogin();

$pageTitle = 'Reports';
$admin = isAdmin();

$reportType = $_GET['type'] ?? 'monthly';
$month = intval($_GET['month'] ?? date('n'));
$year = intval($_GET['year'] ?? date('Y'));

$monthStart = sprintf('%04d-%02d-01', $year, $month);
$monthEnd = date('Y-m-t', strtotime($monthStart));
$monthName = date('F', mktime(0, 0, 0, $month, 1, $year));

// Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬ Determine effective barangay scope Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬
$barangayId = $_SESSION['barangay_id'] ?? 0;
$filterBarangayId = 0;

if (isSuperAdmin()) {
    $filterBarangayId = intval($_GET['barangay_id'] ?? 0);
    $effectiveBarangayId = $filterBarangayId;
} else {
    $effectiveBarangayId = $barangayId;
}

// Fetch barangay info
$barangayName = 'Municipality of Candelaria';
$barangayLogo = null;
$barangayLogoUrl = '';
if ($effectiveBarangayId) {
    $stmt = $pdo->prepare("SELECT name, logo_path FROM barangays WHERE id = ?");
    $stmt->execute([$effectiveBarangayId]);
    $brgyRow = $stmt->fetch();
    if ($brgyRow) {
        $barangayName = $brgyRow['name'];
        if ($brgyRow['logo_path']) {
            $barangayLogo = LOGO_DIR . $brgyRow['logo_path'];
            $barangayLogoUrl = APP_URL . '/uploads/logos/' . $brgyRow['logo_path'];
        }
    }
} elseif (!isSuperAdmin() && !empty($_SESSION['barangay_name'])) {
    $barangayName = $_SESSION['barangay_name'];
}

// Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬ Helper: build WHERE clause for barangay scoping Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬
function brgyIncidentWhere($effectiveBarangayId) {
    if ($effectiveBarangayId) {
        return " AND zone_id IN (SELECT id FROM zones WHERE barangay_id = " . intval($effectiveBarangayId) . ")";
    }
    return "";
}

$brgyFilter = brgyIncidentWhere($effectiveBarangayId);

// Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬ Monthly stats Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬
$totalIncidents = $pdo->prepare("SELECT COUNT(*) FROM incidents WHERE COALESCE(incident_date, DATE(created_at)) BETWEEN ? AND ?" . $brgyFilter);
$totalIncidents->execute([$monthStart, $monthEnd]);
$totalIncidents = $totalIncidents->fetchColumn();

$resolvedIncidents = $pdo->prepare("SELECT COUNT(*) FROM incidents WHERE status = 'Resolved' AND COALESCE(incident_date, DATE(created_at)) BETWEEN ? AND ?" . $brgyFilter);
$resolvedIncidents->execute([$monthStart, $monthEnd]);
$resolvedIncidents = $resolvedIncidents->fetchColumn();

$pendingIncidents = $pdo->prepare("SELECT COUNT(*) FROM incidents WHERE status = 'Pending' AND COALESCE(incident_date, DATE(created_at)) BETWEEN ? AND ?" . $brgyFilter);
$pendingIncidents->execute([$monthStart, $monthEnd]);
$pendingIncidents = $pendingIncidents->fetchColumn();

$inProgressIncidents = $pdo->prepare("SELECT COUNT(*) FROM incidents WHERE status = 'In Progress' AND COALESCE(incident_date, DATE(created_at)) BETWEEN ? AND ?" . $brgyFilter);
$inProgressIncidents->execute([$monthStart, $monthEnd]);
$inProgressIncidents = $inProgressIncidents->fetchColumn();

$resRate = $totalIncidents > 0 ? round(($resolvedIncidents / $totalIncidents) * 100, 1) : 0;

// Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬ Category breakdown Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬
$categories = $pdo->prepare("SELECT category, COUNT(*) as cnt FROM incidents WHERE COALESCE(incident_date, DATE(created_at)) BETWEEN ? AND ?" . $brgyFilter . " GROUP BY category ORDER BY cnt DESC");
$categories->execute([$monthStart, $monthEnd]);
$categoryData = $categories->fetchAll();

// Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬ Status distribution Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬
$statusDist = $pdo->prepare("SELECT status, COUNT(*) as cnt FROM incidents WHERE COALESCE(incident_date, DATE(created_at)) BETWEEN ? AND ?" . $brgyFilter . " GROUP BY status ORDER BY FIELD(status, 'Pending', 'In Progress', 'Resolved')");
$statusDist->execute([$monthStart, $monthEnd]);
$statusDistData = $statusDist->fetchAll();

// Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬ Priority breakdown Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬
$priorityDist = $pdo->prepare("SELECT priority, COUNT(*) as cnt FROM incidents WHERE COALESCE(incident_date, DATE(created_at)) BETWEEN ? AND ?" . $brgyFilter . " GROUP BY priority ORDER BY FIELD(priority, 'Low', 'Moderate', 'High', 'Urgent')");
$priorityDist->execute([$monthStart, $monthEnd]);
$priorityDistData = $priorityDist->fetchAll();

// Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬ Zone risk summary Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬
if ($effectiveBarangayId) {
    $zoneRiskSummary = $pdo->prepare("SELECT COALESCE(risk_override, risk_level, 'unknown') as risk, COUNT(*) as cnt FROM zones WHERE barangay_id = ? GROUP BY risk ORDER BY FIELD(risk, 'high', 'moderate', 'low', 'unknown')");
    $zoneRiskSummary->execute([$effectiveBarangayId]);
    $zoneRiskSummary = $zoneRiskSummary->fetchAll();
} else {
    $zoneRiskSummary = $pdo->query("SELECT COALESCE(risk_override, risk_level, 'unknown') as risk, COUNT(*) as cnt FROM zones GROUP BY risk ORDER BY FIELD(risk, 'high', 'moderate', 'low', 'unknown')")->fetchAll();
}

// Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬ Tanod performance Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬
if ($effectiveBarangayId) {
    $tanodPerf = $pdo->prepare("SELECT t.name,
        COUNT(p.id) as patrol_count,
        (SELECT COUNT(*) FROM incidents i WHERE i.assigned_tanod_id = t.id AND i.status = 'Resolved' AND COALESCE(i.incident_date, DATE(i.created_at)) BETWEEN ? AND ?" . $brgyFilter . ") as resolved_count
        FROM tanods t
        LEFT JOIN patrols p ON t.id = p.tanod_id AND p.date BETWEEN ? AND ?
        WHERE t.barangay_id = ?
        GROUP BY t.id, t.name ORDER BY patrol_count DESC");
    $tanodPerf->execute([$monthStart, $monthEnd, $monthStart, $monthEnd, $effectiveBarangayId]);
} else {
    $tanodPerf = $pdo->prepare("SELECT t.name,
        COUNT(p.id) as patrol_count,
        (SELECT COUNT(*) FROM incidents i WHERE i.assigned_tanod_id = t.id AND i.status = 'Resolved' AND COALESCE(i.incident_date, DATE(i.created_at)) BETWEEN ? AND ?) as resolved_count
        FROM tanods t
        LEFT JOIN patrols p ON t.id = p.tanod_id AND p.date BETWEEN ? AND ?
        GROUP BY t.id, t.name ORDER BY patrol_count DESC");
    $tanodPerf->execute([$monthStart, $monthEnd, $monthStart, $monthEnd]);
}
$tanodPerfData = $tanodPerf->fetchAll();

// Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬ Monthly incident trend (daily counts) Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬
$trendData = $pdo->prepare("SELECT DATE(COALESCE(incident_date, DATE(created_at))) as dt, COUNT(*) as cnt FROM incidents WHERE COALESCE(incident_date, DATE(created_at)) BETWEEN ? AND ?" . $brgyFilter . " GROUP BY DATE(COALESCE(incident_date, DATE(created_at))) ORDER BY dt");
$trendData->execute([$monthStart, $monthEnd]);
$dailyTrend = $trendData->fetchAll();

// â•â•â• Yearly Report Data â•â•â•
$yearlyData = [];
if ($reportType === 'yearly') {
    $yearStart = "$year-01-01";
    $yearEnd = "$year-12-31 23:59:59";
    $prevYearStart = ($year - 1) . "-01-01";
    $prevYearEnd = ($year - 1) . "-12-31 23:59:59";

    // Monthly totals for the year
    $monthlyTotals = $pdo->prepare("SELECT MONTH(COALESCE(incident_date, DATE(created_at))) as m, COUNT(*) as cnt FROM incidents WHERE COALESCE(incident_date, DATE(created_at)) BETWEEN ? AND ?" . $brgyFilter . " GROUP BY MONTH(COALESCE(incident_date, DATE(created_at))) ORDER BY m");
    $monthlyTotals->execute([$yearStart, $yearEnd]);
    $yearlyMonthlyData = array_fill(1, 12, 0);
    foreach ($monthlyTotals->fetchAll() as $row) {
        $yearlyMonthlyData[(int)$row['m']] = (int)$row['cnt'];
    }

    // Yearly totals
    $ytStmt = $pdo->prepare("SELECT COUNT(*) FROM incidents WHERE COALESCE(incident_date, DATE(created_at)) BETWEEN ? AND ?" . $brgyFilter);
    $ytStmt->execute([$yearStart, $yearEnd]);
    $yearlyTotal = (int)$ytStmt->fetchColumn();

    $yrStmt = $pdo->prepare("SELECT COUNT(*) FROM incidents WHERE status='Resolved' AND COALESCE(incident_date, DATE(created_at)) BETWEEN ? AND ?" . $brgyFilter);
    $yrStmt->execute([$yearStart, $yearEnd]);
    $yearlyResolved = (int)$yrStmt->fetchColumn();

    // Previous year total for comparison
    $prevStmt = $pdo->prepare("SELECT COUNT(*) FROM incidents WHERE COALESCE(incident_date, DATE(created_at)) BETWEEN ? AND ?" . $brgyFilter);
    $prevStmt->execute([$prevYearStart, $prevYearEnd]);
    $prevYearTotal = (int)$prevStmt->fetchColumn();

    // Category breakdown for full year
    $ycStmt = $pdo->prepare("SELECT category, COUNT(*) as cnt FROM incidents WHERE COALESCE(incident_date, DATE(created_at)) BETWEEN ? AND ?" . $brgyFilter . " GROUP BY category ORDER BY cnt DESC");
    $ycStmt->execute([$yearStart, $yearEnd]);
    $yearlyCategoryData = $ycStmt->fetchAll();

    // Priority breakdown for full year
    $ypStmt = $pdo->prepare("SELECT priority, COUNT(*) as cnt FROM incidents WHERE COALESCE(incident_date, DATE(created_at)) BETWEEN ? AND ?" . $brgyFilter . " GROUP BY priority ORDER BY FIELD(priority, 'Low', 'Moderate', 'High', 'Urgent')");
    $ypStmt->execute([$yearStart, $yearEnd]);
    $yearlyPriorityData = $ypStmt->fetchAll();

    $yearlyResRate = $yearlyTotal > 0 ? round(($yearlyResolved / $yearlyTotal) * 100, 1) : 0;
    $yoyChange = $prevYearTotal > 0 ? round((($yearlyTotal - $prevYearTotal) / $prevYearTotal) * 100, 1) : 0;

    $yearlyData = compact('yearlyMonthlyData', 'yearlyTotal', 'yearlyResolved', 'prevYearTotal', 'yearlyResRate', 'yoyChange', 'yearlyCategoryData', 'yearlyPriorityData');
}

// â•â•â• (Predictive Analytics has been moved to Dashboard) â•â•â•

// Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬ Insights data Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬
$topCategory = !empty($categoryData) ? $categoryData[0]['category'] : 'N/A';
$topCategoryCnt = !empty($categoryData) ? $categoryData[0]['cnt'] : 0;
$peakDay = null; $peakDayCnt = 0;
foreach ($dailyTrend as $dt) {
    if ($dt['cnt'] > $peakDayCnt) { $peakDayCnt = $dt['cnt']; $peakDay = $dt['dt']; }
}
$topTanod = null; $topTanodScore = 0;
foreach ($tanodPerfData as $tp) {
    $sc = $tp['patrol_count'] + ($tp['resolved_count'] * 2);
    if ($sc > $topTanodScore) { $topTanodScore = $sc; $topTanod = $tp['name']; }
}

// Get barangays for admin filter
$barangaysList = [];
if (isSuperAdmin()) {
    $candelariaBrgys = "'Buenavista East','Buenavista West','Bukal Norte','Bukal Sur','Kinatihan I','Kinatihan II','Malabanban Norte','Malabanban Sur','Mangilag Norte','Mangilag Sur','Masalukot I','Masalukot II','Masalukot III','Masalukot IV','Masalukot V','Masin Norte','Masin Sur','Mayabobo','Pahinga Norte','Pahinga Sur','Poblacion','San Andres','San Isidro','Santa Catalina Norte','Santa Catalina Sur'";
    $barangaysList = $pdo->query("SELECT id, name FROM barangays WHERE name IN ({$candelariaBrgys}) ORDER BY name")->fetchAll();
}

// Ã¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢Â
//  DOCX EXPORT Ã¢â‚¬â€ Professional Government-Style
// Ã¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢Â
if (isset($_GET['export']) && $_GET['export'] === 'docx') {

    function docxEsc($text) {
        return htmlspecialchars($text ?? '', ENT_XML1, 'UTF-8');
    }

    // Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬ Prepare logo for DOCX embedding Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬
    $docxLogoData = null;
    $docxLogoExt = '';
    $docxLogoMime = '';
    $docxLogoCx = 0;
    $docxLogoCy = 0;
    $hasDocxLogo = false;

    if ($barangayLogo && file_exists($barangayLogo)) {
        $imgInfo = @getimagesize($barangayLogo);
        if ($imgInfo) {
            $docxLogoData = file_get_contents($barangayLogo);
            $mime = $imgInfo['mime'] ?? '';
            if ($mime === 'image/jpeg' || $mime === 'image/jpg') {
                $docxLogoExt = 'jpeg'; $docxLogoMime = 'image/jpeg';
            } elseif ($mime === 'image/png') {
                $docxLogoExt = 'png'; $docxLogoMime = 'image/png';
            } else {
                $src = null;
                switch ($mime) {
                    case 'image/gif': $src = @imagecreatefromgif($barangayLogo); break;
                    case 'image/webp': if (function_exists('imagecreatefromwebp')) $src = @imagecreatefromwebp($barangayLogo); break;
                }
                if ($src) {
                    $w = imagesx($src); $h = imagesy($src);
                    $dst = imagecreatetruecolor($w, $h);
                    imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
                    imagecopy($dst, $src, 0, 0, 0, 0, $w, $h);
                    ob_start(); imagejpeg($dst, null, 90); $docxLogoData = ob_get_clean();
                    imagedestroy($src); imagedestroy($dst);
                    $docxLogoExt = 'jpeg'; $docxLogoMime = 'image/jpeg';
                    $imgInfo[0] = $w; $imgInfo[1] = $h;
                }
            }
            if ($docxLogoData && $docxLogoExt) {
                $hasDocxLogo = true;
                $displaySize = 609600;
                $docxLogoCx = $displaySize; $docxLogoCy = $displaySize;
                if ($imgInfo[0] > 0 && $imgInfo[1] > 0) {
                    $ratio = $imgInfo[0] / $imgInfo[1];
                    if ($ratio > 1) $docxLogoCy = intval($displaySize / $ratio);
                    else $docxLogoCx = intval($displaySize * $ratio);
                }
            }
        }
    }

    // Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬ Logo DrawingML XML Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬
    $logoDrawingXml = '';
    if ($hasDocxLogo) {
        $logoDrawingXml = '<w:p><w:pPr><w:jc w:val="center"/><w:spacing w:after="40"/></w:pPr>'
            . '<w:r><w:rPr></w:rPr><w:drawing>'
            . '<wp:inline distT="0" distB="0" distL="0" distR="0">'
            . '<wp:extent cx="' . $docxLogoCx . '" cy="' . $docxLogoCy . '"/>'
            . '<wp:docPr id="1" name="Barangay Logo"/>'
            . '<a:graphic xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main">'
            . '<a:graphicData uri="http://schemas.openxmlformats.org/drawingml/2006/picture">'
            . '<pic:pic xmlns:pic="http://schemas.openxmlformats.org/drawingml/2006/picture">'
            . '<pic:nvPicPr><pic:cNvPr id="1" name="logo.' . $docxLogoExt . '"/><pic:cNvPicPr/></pic:nvPicPr>'
            . '<pic:blipFill><a:blip r:embed="rId2"/><a:stretch><a:fillRect/></a:stretch></pic:blipFill>'
            . '<pic:spPr><a:xfrm><a:off x="0" y="0"/><a:ext cx="' . $docxLogoCx . '" cy="' . $docxLogoCy . '"/></a:xfrm>'
            . '<a:prstGeom prst="rect"><a:avLst/></a:prstGeom></pic:spPr>'
            . '</pic:pic></a:graphicData></a:graphic></wp:inline></w:drawing></w:r></w:p>';
    }

    // Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬ Letterhead XML Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬
    $brgyLabel = $effectiveBarangayId ? 'Barangay ' . $barangayName : $barangayName;
    $genDate = date('F j, Y');
    $rptTitleMap = ['monthly' => 'MONTHLY SUMMARY REPORT', 'tanod' => 'TANOD PERFORMANCE REPORT', 'trend' => 'INCIDENT TREND REPORT'];
    $rptTitle = $rptTitleMap[$reportType] ?? 'REPORT';
    $periodText = $monthName . ' ' . $year;

    $letterheadXml = $logoDrawingXml
        . '<w:p><w:pPr><w:jc w:val="center"/><w:spacing w:after="0"/></w:pPr><w:r><w:rPr><w:sz w:val="16"/><w:color w:val="666666"/><w:rFonts w:ascii="Times New Roman" w:hAnsi="Times New Roman"/></w:rPr><w:t>Republic of the Philippines</w:t></w:r></w:p>'
        . '<w:p><w:pPr><w:jc w:val="center"/><w:spacing w:after="0"/></w:pPr><w:r><w:rPr><w:sz w:val="16"/><w:color w:val="666666"/><w:rFonts w:ascii="Times New Roman" w:hAnsi="Times New Roman"/></w:rPr><w:t>Province of Quezon</w:t></w:r></w:p>'
        . '<w:p><w:pPr><w:jc w:val="center"/><w:spacing w:after="0"/></w:pPr><w:r><w:rPr><w:sz w:val="16"/><w:color w:val="666666"/><w:rFonts w:ascii="Times New Roman" w:hAnsi="Times New Roman"/></w:rPr><w:t>Municipality of Candelaria</w:t></w:r></w:p>'
        . '<w:p><w:pPr><w:jc w:val="center"/><w:spacing w:before="40" w:after="0"/></w:pPr><w:r><w:rPr><w:b/><w:sz w:val="24"/><w:color w:val="222222"/><w:rFonts w:ascii="Times New Roman" w:hAnsi="Times New Roman"/></w:rPr><w:t>' . docxEsc($brgyLabel) . '</w:t></w:r></w:p>'
        . '<w:p><w:pPr><w:jc w:val="center"/><w:spacing w:after="60"/></w:pPr><w:r><w:rPr><w:i/><w:sz w:val="16"/><w:color w:val="666666"/><w:rFonts w:ascii="Times New Roman" w:hAnsi="Times New Roman"/></w:rPr><w:t>Office of the Punong Barangay</w:t></w:r></w:p>'
        . '<w:p><w:pPr><w:pBdr><w:bottom w:val="double" w:sz="6" w:space="1" w:color="333333"/></w:pBdr><w:spacing w:after="200"/></w:pPr></w:p>'
        . '<w:p><w:pPr><w:jc w:val="right"/><w:spacing w:after="200"/></w:pPr><w:r><w:rPr><w:sz w:val="20"/><w:color w:val="444444"/><w:rFonts w:ascii="Times New Roman" w:hAnsi="Times New Roman"/></w:rPr><w:t>' . docxEsc($genDate) . '</w:t></w:r></w:p>'
        . '<w:p><w:pPr><w:jc w:val="center"/><w:spacing w:after="20"/></w:pPr><w:r><w:rPr><w:b/><w:sz w:val="28"/><w:color w:val="111111"/><w:rFonts w:ascii="Times New Roman" w:hAnsi="Times New Roman"/></w:rPr><w:t>' . docxEsc($rptTitle) . '</w:t></w:r></w:p>'
        . '<w:p><w:pPr><w:jc w:val="center"/><w:spacing w:after="300"/></w:pPr><w:r><w:rPr><w:sz w:val="18"/><w:color w:val="666666"/><w:rFonts w:ascii="Times New Roman" w:hAnsi="Times New Roman"/></w:rPr><w:t>' . docxEsc($periodText) . '</w:t></w:r></w:p>';

    // Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬ Helper: 2-column table row Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬
    function docxTableRow2($label, $value, $labelBold = true, $headerRow = false) {
        $bgColor = $headerRow ? '3B82F6' : 'F2F2F2';
        $textColor = $headerRow ? 'FFFFFF' : '555555';
        $valColor = $headerRow ? 'FFFFFF' : '222222';
        $boldTag = ($labelBold || $headerRow) ? '<w:b/>' : '';
        $valBold = $headerRow ? '<w:b/>' : '';
        return '<w:tr>'
            . '<w:tc><w:tcPr><w:tcW w:w="4000" w:type="dxa"/><w:shd w:val="clear" w:color="auto" w:fill="' . $bgColor . '"/><w:tcBorders><w:top w:val="single" w:sz="4" w:space="0" w:color="BBBBBB"/><w:bottom w:val="single" w:sz="4" w:space="0" w:color="BBBBBB"/><w:left w:val="single" w:sz="4" w:space="0" w:color="BBBBBB"/><w:right w:val="single" w:sz="4" w:space="0" w:color="BBBBBB"/></w:tcBorders></w:tcPr><w:p><w:pPr><w:spacing w:after="0" w:line="280" w:lineRule="exact"/></w:pPr><w:r><w:rPr>' . $boldTag . '<w:sz w:val="18"/><w:color w:val="' . $textColor . '"/><w:rFonts w:ascii="Times New Roman" w:hAnsi="Times New Roman"/></w:rPr><w:t>' . docxEsc($label) . '</w:t></w:r></w:p></w:tc>'
            . '<w:tc><w:tcPr><w:tcW w:w="5500" w:type="dxa"/>' . ($headerRow ? '<w:shd w:val="clear" w:color="auto" w:fill="' . $bgColor . '"/>' : '') . '<w:tcBorders><w:top w:val="single" w:sz="4" w:space="0" w:color="BBBBBB"/><w:bottom w:val="single" w:sz="4" w:space="0" w:color="BBBBBB"/><w:left w:val="single" w:sz="4" w:space="0" w:color="BBBBBB"/><w:right w:val="single" w:sz="4" w:space="0" w:color="BBBBBB"/></w:tcBorders></w:tcPr><w:p><w:pPr><w:spacing w:after="0" w:line="280" w:lineRule="exact"/></w:pPr><w:r><w:rPr>' . $valBold . '<w:sz w:val="20"/><w:color w:val="' . $valColor . '"/><w:rFonts w:ascii="Times New Roman" w:hAnsi="Times New Roman"/></w:rPr><w:t xml:space="preserve">' . docxEsc($value) . '</w:t></w:r></w:p></w:tc>'
            . '</w:tr>';
    }

    // Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬ Helper: N-column table row Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬
    function docxTableRowN($cells, $headerRow = false) {
        $bgColor = $headerRow ? '3B82F6' : '';
        $textColor = $headerRow ? 'FFFFFF' : '222222';
        $boldTag = $headerRow ? '<w:b/>' : '';
        $colW = intval(9500 / count($cells));
        $row = '<w:tr>';
        foreach ($cells as $cell) {
            $shdXml = $headerRow ? '<w:shd w:val="clear" w:color="auto" w:fill="' . $bgColor . '"/>' : '';
            $row .= '<w:tc><w:tcPr><w:tcW w:w="' . $colW . '" w:type="dxa"/>' . $shdXml . '<w:tcBorders><w:top w:val="single" w:sz="4" w:space="0" w:color="BBBBBB"/><w:bottom w:val="single" w:sz="4" w:space="0" w:color="BBBBBB"/><w:left w:val="single" w:sz="4" w:space="0" w:color="BBBBBB"/><w:right w:val="single" w:sz="4" w:space="0" w:color="BBBBBB"/></w:tcBorders></w:tcPr><w:p><w:pPr><w:spacing w:after="0" w:line="280" w:lineRule="exact"/></w:pPr><w:r><w:rPr>' . $boldTag . '<w:sz w:val="18"/><w:color w:val="' . $textColor . '"/><w:rFonts w:ascii="Times New Roman" w:hAnsi="Times New Roman"/></w:rPr><w:t xml:space="preserve">' . docxEsc($cell) . '</w:t></w:r></w:p></w:tc>';
        }
        return $row . '</w:tr>';
    }

    // Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬ Helper: section header Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬
    function docxSectionHeader($title) {
        return '<w:p><w:pPr><w:spacing w:before="200" w:after="100"/><w:shd w:val="clear" w:color="auto" w:fill="3B82F6"/></w:pPr><w:r><w:rPr><w:b/><w:sz w:val="20"/><w:color w:val="FFFFFF"/><w:rFonts w:ascii="Times New Roman" w:hAnsi="Times New Roman"/></w:rPr><w:t xml:space="preserve">  ' . docxEsc($title) . '</w:t></w:r></w:p>';
    }

    // Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬ Table wrapper Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬
    $tblStart = '<w:tbl><w:tblPr><w:tblW w:w="5000" w:type="pct"/><w:tblBorders><w:top w:val="single" w:sz="4" w:space="0" w:color="BBBBBB"/><w:left w:val="single" w:sz="4" w:space="0" w:color="BBBBBB"/><w:bottom w:val="single" w:sz="4" w:space="0" w:color="BBBBBB"/><w:right w:val="single" w:sz="4" w:space="0" w:color="BBBBBB"/><w:insideH w:val="single" w:sz="4" w:space="0" w:color="BBBBBB"/><w:insideV w:val="single" w:sz="4" w:space="0" w:color="BBBBBB"/></w:tblBorders></w:tblPr>';

    // Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬ Build report body Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬
    $bodyXml = '';

    if ($reportType === 'monthly') {
        // Summary Stats
        $bodyXml .= docxSectionHeader('SUMMARY STATISTICS');
        $bodyXml .= $tblStart . '<w:tblGrid><w:gridCol w:w="4000"/><w:gridCol w:w="5500"/></w:tblGrid>';
        $bodyXml .= docxTableRow2('Metric', 'Value', true, true);
        $bodyXml .= docxTableRow2('Total Incidents', (string)$totalIncidents);
        $bodyXml .= docxTableRow2('Resolved', (string)$resolvedIncidents);
        $bodyXml .= docxTableRow2('Pending', (string)$pendingIncidents);
        $bodyXml .= docxTableRow2('In Progress', (string)$inProgressIncidents);
        $bodyXml .= docxTableRow2('Resolution Rate', $resRate . '%');
        $bodyXml .= '</w:tbl>';

        // Category Breakdown
        $bodyXml .= docxSectionHeader('CATEGORY BREAKDOWN');
        $bodyXml .= $tblStart . '<w:tblGrid><w:gridCol w:w="4000"/><w:gridCol w:w="5500"/></w:tblGrid>';
        $bodyXml .= docxTableRow2('Category', 'Count', true, true);
        if (empty($categoryData)) {
            $bodyXml .= docxTableRow2('No incidents recorded.', '-', false);
        } else {
            foreach ($categoryData as $cat) { $bodyXml .= docxTableRow2($cat['category'] ?? 'Unknown', (string)$cat['cnt']); }
        }
        $bodyXml .= '</w:tbl>';

        // Status Distribution
        $bodyXml .= docxSectionHeader('STATUS DISTRIBUTION');
        $bodyXml .= $tblStart . '<w:tblGrid><w:gridCol w:w="3166"/><w:gridCol w:w="3167"/><w:gridCol w:w="3167"/></w:tblGrid>';
        $bodyXml .= docxTableRowN(['Status', 'Count', 'Percentage'], true);
        foreach ($statusDistData as $sd) {
            $pct = $totalIncidents > 0 ? round(($sd['cnt'] / $totalIncidents) * 100, 1) : 0;
            $bodyXml .= docxTableRowN([$sd['status'], (string)$sd['cnt'], $pct . '%']);
        }
        $bodyXml .= '</w:tbl>';

        // Priority Breakdown
        $bodyXml .= docxSectionHeader('PRIORITY BREAKDOWN');
        $bodyXml .= $tblStart . '<w:tblGrid><w:gridCol w:w="4000"/><w:gridCol w:w="5500"/></w:tblGrid>';
        $bodyXml .= docxTableRow2('Priority', 'Count', true, true);
        foreach ($priorityDistData as $pd) { $bodyXml .= docxTableRow2($pd['priority'], (string)$pd['cnt']); }
        $bodyXml .= '</w:tbl>';

        // Zone Risk Summary
        $bodyXml .= docxSectionHeader('ZONE RISK SUMMARY');
        $bodyXml .= $tblStart . '<w:tblGrid><w:gridCol w:w="4000"/><w:gridCol w:w="5500"/></w:tblGrid>';
        $bodyXml .= docxTableRow2('Risk Level', 'Zone Count', true, true);
        foreach ($zoneRiskSummary as $zr) { $bodyXml .= docxTableRow2(ucfirst($zr['risk']) . ' Risk', $zr['cnt'] . ' zone' . ($zr['cnt'] != 1 ? 's' : '')); }
        $bodyXml .= '</w:tbl>';

        // Key Insights
        $insightText = 'In ' . $monthName . ' ' . $year . ', ' . ($effectiveBarangayId ? 'Barangay ' : '') . $barangayName . ' recorded ' . $totalIncidents . ' incidents. ' . $resRate . '% were resolved.';
        $bodyXml .= '<w:p><w:pPr><w:spacing w:before="200" w:after="60"/><w:shd w:val="clear" w:color="auto" w:fill="EFF6FF"/><w:pBdr><w:left w:val="single" w:sz="12" w:space="8" w:color="3B82F6"/></w:pBdr></w:pPr><w:r><w:rPr><w:b/><w:sz w:val="18"/><w:color w:val="1E3A5F"/><w:rFonts w:ascii="Times New Roman" w:hAnsi="Times New Roman"/></w:rPr><w:t>Key Insights</w:t></w:r></w:p>';
        $bodyXml .= '<w:p><w:pPr><w:spacing w:after="40"/><w:shd w:val="clear" w:color="auto" w:fill="EFF6FF"/><w:pBdr><w:left w:val="single" w:sz="12" w:space="8" w:color="3B82F6"/></w:pBdr></w:pPr><w:r><w:rPr><w:sz w:val="16"/><w:color w:val="444444"/><w:rFonts w:ascii="Times New Roman" w:hAnsi="Times New Roman"/></w:rPr><w:t xml:space="preserve">' . docxEsc($insightText) . '</w:t></w:r></w:p>';
        if ($topCategory !== 'N/A') {
            $insightLine2 = 'Top category: ' . $topCategory . ' (' . $topCategoryCnt . ' reports)';
            if ($topTanod) $insightLine2 .= ' | Top tanod: ' . $topTanod . ' (' . $topTanodScore . ' pts)';
            $bodyXml .= '<w:p><w:pPr><w:spacing w:after="100"/><w:shd w:val="clear" w:color="auto" w:fill="EFF6FF"/><w:pBdr><w:left w:val="single" w:sz="12" w:space="8" w:color="3B82F6"/></w:pBdr></w:pPr><w:r><w:rPr><w:sz w:val="16"/><w:color w:val="444444"/><w:rFonts w:ascii="Times New Roman" w:hAnsi="Times New Roman"/></w:rPr><w:t xml:space="preserve">' . docxEsc($insightLine2) . '</w:t></w:r></w:p>';
        }
    }

    if ($reportType === 'tanod') {
        $bodyXml .= docxSectionHeader('TANOD PERFORMANCE');
        $bodyXml .= $tblStart . '<w:tblGrid><w:gridCol w:w="1200"/><w:gridCol w:w="3500"/><w:gridCol w:w="1600"/><w:gridCol w:w="1600"/><w:gridCol w:w="1600"/></w:tblGrid>';
        $bodyXml .= docxTableRowN(['Rank', 'Tanod Name', 'Patrols', 'Resolved', 'Score'], true);
        if (empty($tanodPerfData)) {
            $bodyXml .= '<w:tr><w:tc><w:tcPr><w:tcW w:w="9500" w:type="dxa"/><w:gridSpan w:val="5"/></w:tcPr><w:p><w:pPr><w:jc w:val="center"/></w:pPr><w:r><w:rPr><w:i/><w:sz w:val="18"/><w:color w:val="888888"/><w:rFonts w:ascii="Times New Roman" w:hAnsi="Times New Roman"/></w:rPr><w:t>No tanod data for this period.</w:t></w:r></w:p></w:tc></w:tr>';
        } else {
            $ranked = $tanodPerfData;
            usort($ranked, fn($a, $b) => ($b['patrol_count'] + $b['resolved_count']*2) <=> ($a['patrol_count'] + $a['resolved_count']*2));
            foreach ($ranked as $ri => $tp) {
                $score = $tp['patrol_count'] + ($tp['resolved_count'] * 2);
                $bodyXml .= docxTableRowN([(string)($ri + 1), $tp['name'], (string)$tp['patrol_count'], (string)$tp['resolved_count'], $score . ' pts']);
            }
        }
        $bodyXml .= '</w:tbl>';
    }

    if ($reportType === 'trend') {
        $bodyXml .= docxSectionHeader('DAILY INCIDENT TREND');
        $bodyXml .= $tblStart . '<w:tblGrid><w:gridCol w:w="3166"/><w:gridCol w:w="3167"/><w:gridCol w:w="3167"/></w:tblGrid>';
        $bodyXml .= docxTableRowN(['Date', 'Day', 'Incidents'], true);
        if (empty($dailyTrend)) {
            $bodyXml .= '<w:tr><w:tc><w:tcPr><w:tcW w:w="9500" w:type="dxa"/><w:gridSpan w:val="3"/></w:tcPr><w:p><w:pPr><w:jc w:val="center"/></w:pPr><w:r><w:rPr><w:i/><w:sz w:val="18"/><w:color w:val="888888"/><w:rFonts w:ascii="Times New Roman" w:hAnsi="Times New Roman"/></w:rPr><w:t>No incidents recorded for this month.</w:t></w:r></w:p></w:tc></w:tr>';
        } else {
            foreach ($dailyTrend as $dt) {
                $bodyXml .= docxTableRowN([date('F j, Y', strtotime($dt['dt'])), date('l', strtotime($dt['dt'])), (string)$dt['cnt']]);
            }
        }
        $bodyXml .= '</w:tbl>';
        if (!empty($dailyTrend)) {
            $totalTrend = array_sum(array_column($dailyTrend, 'cnt'));
            $avgPerDay = count($dailyTrend) > 0 ? round($totalTrend / count($dailyTrend), 1) : 0;
            $summaryText = 'Total: ' . $totalTrend . ' incidents | Avg/Day: ' . $avgPerDay;
            if ($peakDay) $summaryText .= ' | Peak: ' . date('M d', strtotime($peakDay)) . ' (' . $peakDayCnt . ')';
            $bodyXml .= '<w:p><w:pPr><w:spacing w:before="120" w:after="60"/><w:shd w:val="clear" w:color="auto" w:fill="EFF6FF"/><w:pBdr><w:left w:val="single" w:sz="12" w:space="8" w:color="3B82F6"/></w:pBdr></w:pPr><w:r><w:rPr><w:b/><w:sz w:val="18"/><w:color w:val="1E3A5F"/><w:rFonts w:ascii="Times New Roman" w:hAnsi="Times New Roman"/></w:rPr><w:t xml:space="preserve">' . docxEsc($summaryText) . '</w:t></w:r></w:p>';
        }
    }

    // Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬ Footer Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬
    $footerXml = '<w:p><w:pPr><w:spacing w:before="300"/><w:jc w:val="center"/><w:pBdr><w:top w:val="single" w:sz="4" w:space="6" w:color="DDDDDD"/></w:pBdr></w:pPr><w:r><w:rPr><w:sz w:val="14"/><w:color w:val="AAAAAA"/><w:rFonts w:ascii="Times New Roman" w:hAnsi="Times New Roman"/></w:rPr><w:t>Generated by SmartTanod Ã¢â‚¬â€ Barangay Incident Monitoring System Ã‚Â· ' . date('Y') . '</w:t></w:r></w:p>';

    // Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬ Assemble document.xml Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬
    $documentXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<w:document xmlns:wpc="http://schemas.microsoft.com/office/word/2010/wordprocessingCanvas" xmlns:mc="http://schemas.openxmlformats.org/markup-compatibility/2006" xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships" xmlns:m="http://schemas.openxmlformats.org/officeDocument/2006/math" xmlns:v="urn:schemas-microsoft-com:vml" xmlns:wp="http://schemas.openxmlformats.org/drawingml/2006/wordprocessingDrawing" xmlns:w10="urn:schemas-microsoft-com:office:word" xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main" xmlns:w14="http://schemas.microsoft.com/office/word/2010/wordml" xmlns:wpg="http://schemas.microsoft.com/office/word/2010/wordprocessingGroup" xmlns:wpi="http://schemas.microsoft.com/office/word/2010/wordprocessingInk" xmlns:wne="http://schemas.microsoft.com/office/word/2006/wordml" xmlns:wps="http://schemas.microsoft.com/office/word/2010/wordprocessingShape" mc:Ignorable="w14 wp14">
<w:body>
' . $letterheadXml . $bodyXml . $footerXml . '
<w:sectPr><w:pgSz w:w="12240" w:h="15840"/><w:pgMar w:top="1200" w:right="1200" w:bottom="1200" w:left="1200" w:header="720" w:footer="720" w:gutter="0"/></w:sectPr>
</w:body></w:document>';

    // Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬ Content Types Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬
    $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/>';
    if ($hasDocxLogo) $contentTypes .= '<Default Extension="' . $docxLogoExt . '" ContentType="' . $docxLogoMime . '"/>';
    $contentTypes .= '<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/></Types>';

    $rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/></Relationships>';

    $wordRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
    if ($hasDocxLogo) $wordRels .= '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" Target="media/logo.' . $docxLogoExt . '"/>';
    $wordRels .= '</Relationships>';

    // Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬ Create DOCX ZIP Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬
    $tmpFile = tempnam(sys_get_temp_dir(), 'docx_');
    $zip = new ZipArchive();
    if ($zip->open($tmpFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) { http_response_code(500); die('Failed to create DOCX file.'); }
    $zip->addFromString('[Content_Types].xml', $contentTypes);
    $zip->addFromString('_rels/.rels', $rels);
    $zip->addFromString('word/_rels/document.xml.rels', $wordRels);
    $zip->addFromString('word/document.xml', $documentXml);
    if ($hasDocxLogo && $docxLogoData) $zip->addFromString('word/media/logo.' . $docxLogoExt, $docxLogoData);
    $zip->close();

    $docxContent = file_get_contents($tmpFile);
    @unlink($tmpFile);

    $reportTypeLabel = ['monthly' => 'Monthly_Summary', 'tanod' => 'Tanod_Performance', 'trend' => 'Incident_Trends'][$reportType] ?? 'Report';
    header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
    header('Content-Disposition: attachment; filename="SmartTanod_' . $reportTypeLabel . '_' . $monthName . '_' . $year . '.docx"');
    header('Content-Length: ' . strlen($docxContent));
    echo $docxContent;
    exit;
}


require_once dirname(__DIR__) . '/includes/header.php';
require_once dirname(__DIR__) . '/includes/sidebar.php';
?>

<!-- Report Controls -->
<div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 mb-6">
    <div class="flex flex-wrap items-end gap-4">
        <?php if ($barangayLogoUrl): ?>
        <img src="<?= h($barangayLogoUrl) ?>" alt="Logo" class="w-12 h-12 rounded-lg object-cover border border-gray-200 flex-shrink-0 hidden sm:block">
        <?php endif; ?>
        <div class="flex-1 min-w-0">
            <h2 class="text-lg font-bold text-dark-900"><?= h($barangayName) ?></h2>
            <p class="text-xs text-dark-400">Report Period: <?= $monthName ?> <?= $year ?> Ã‚Â· Generated <?= date('M d, Y') ?></p>
        </div>
    </div>
    <form method="GET" class="flex flex-wrap gap-3 items-end mt-4 pt-4 border-t border-gray-100">
        <?php if (isSuperAdmin()): ?>
        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1" data-i18n="th.barangay">Barangay</label>
            <select name="barangay_id" class="px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                <option value="" data-i18n="filter.all_barangays">All Barangays</option>
                <?php foreach ($barangaysList as $brgy): ?>
                <option value="<?= $brgy['id'] ?>" <?= $filterBarangayId == $brgy['id'] ? 'selected' : '' ?>><?= h($brgy['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php endif; ?>
        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1">Report Type</label>
            <select name="type" id="reportTypeSelect" class="px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                <option value="monthly" <?= $reportType === 'monthly' ? 'selected' : '' ?> data-i18n="report.monthly">Monthly Summary</option>
                <option value="yearly" <?= $reportType === 'yearly' ? 'selected' : '' ?>>Yearly Report</option>
                <option value="tanod" <?= $reportType === 'tanod' ? 'selected' : '' ?> data-i18n="report.tanod">Tanod Performance</option>
                <option value="trend" <?= $reportType === 'trend' ? 'selected' : '' ?> data-i18n="report.trend">Incident Trend</option>
            </select>
        </div>
        <div id="monthSelector">
            <label class="block text-xs font-medium text-gray-600 mb-1">Month</label>
            <select name="month" class="px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                <?php for ($m = 1; $m <= 12; $m++): ?>
                <option value="<?= $m ?>" <?= $m == $month ? 'selected' : '' ?>><?= date('F', mktime(0,0,0,$m,1)) ?></option>
                <?php endfor; ?>
            </select>
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1">Year</label>
            <select name="year" class="px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                <?php for ($y = date('Y') - 2; $y <= date('Y') + 1; $y++): ?>
                <option value="<?= $y ?>" <?= $y == $year ? 'selected' : '' ?>><?= $y ?></option>
                <?php endfor; ?>
            </select>
        </div>
        <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg text-sm font-medium hover:bg-blue-700 transition-colors" data-i18n="btn.generate">Generate</button>
        <a href="?type=<?= $reportType ?>&month=<?= $month ?>&year=<?= $year ?><?= isSuperAdmin() && $filterBarangayId ? '&barangay_id=' . $filterBarangayId : '' ?>&export=docx"
            class="inline-flex items-center gap-2 px-4 py-2 bg-blue-600 text-white rounded-lg text-sm font-medium hover:bg-blue-700 transition-colors" data-i18n="btn.export_docx">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
            Export DOCX
        </a>
    </form>
</div>

<?php if ($reportType === 'monthly'): ?>
<!-- Monthly Summary -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 text-center stat-card relative overflow-hidden">
        <div class="absolute top-0 left-0 right-0 h-1 bg-gradient-to-r from-blue-400 to-blue-600"></div>
        <div class="w-10 h-10 mx-auto mb-2 rounded-xl bg-blue-50 flex items-center justify-center">
            <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
        </div>
        <p class="text-3xl font-bold text-blue-600"><?= $totalIncidents ?></p>
        <p class="text-sm text-dark-400 mt-1" data-i18n="report.total_incidents">Total Incidents</p>
    </div>
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 text-center stat-card relative overflow-hidden">
        <div class="absolute top-0 left-0 right-0 h-1 bg-gradient-to-r from-emerald-400 to-emerald-600"></div>
        <div class="w-10 h-10 mx-auto mb-2 rounded-xl bg-emerald-50 flex items-center justify-center">
            <svg class="w-5 h-5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        </div>
        <p class="text-3xl font-bold text-emerald-600"><?= $resolvedIncidents ?></p>
        <p class="text-sm text-dark-400 mt-1" data-i18n="report.resolved">Resolved</p>
    </div>
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 text-center stat-card relative overflow-hidden">
        <div class="absolute top-0 left-0 right-0 h-1 bg-gradient-to-r from-amber-400 to-amber-600"></div>
        <div class="w-10 h-10 mx-auto mb-2 rounded-xl bg-amber-50 flex items-center justify-center">
            <svg class="w-5 h-5 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        </div>
        <p class="text-3xl font-bold text-amber-600"><?= $pendingIncidents ?></p>
        <p class="text-sm text-dark-400 mt-1" data-i18n="report.pending">Pending</p>
    </div>
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 text-center stat-card relative overflow-hidden">
        <div class="absolute top-0 left-0 right-0 h-1 bg-gradient-to-r from-indigo-400 to-indigo-600"></div>
        <div class="w-10 h-10 mx-auto mb-2 rounded-xl bg-indigo-50 flex items-center justify-center">
            <svg class="w-5 h-5 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg>
        </div>
        <p class="text-3xl font-bold text-indigo-600"><?= $resRate ?>%</p>
        <p class="text-sm text-dark-400 mt-1" data-i18n="report.resolution_rate">Resolution Rate</p>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
    <!-- Category Chart -->
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-sm font-semibold text-dark-800" data-i18n="report.by_category">Incidents by Category</h3>
            <span class="text-xs text-dark-400"><?= $monthName ?> <?= $year ?></span>
        </div>
        <div style="position:relative; max-height:280px; display:flex; align-items:center; justify-content:center;">
            <canvas id="categoryChart"></canvas>
        </div>
    </div>

    <!-- Status Distribution -->
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-sm font-semibold text-dark-800" data-i18n="report.status_dist">Status Distribution</h3>
            <span class="text-xs text-dark-400"><?= $totalIncidents ?> total</span>
        </div>
        <div style="position:relative; max-height:280px; display:flex; align-items:center; justify-content:center;">
            <canvas id="statusChart"></canvas>
        </div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
    <!-- Priority Breakdown -->
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-sm font-semibold text-dark-800" data-i18n="report.priority_breakdown">Priority Breakdown</h3>
            <span class="text-xs text-dark-400"><?= $monthName ?> <?= $year ?></span>
        </div>
        <div style="position:relative; max-height:280px;">
            <canvas id="priorityChart"></canvas>
        </div>
    </div>

    <!-- Zone Risk Distribution -->
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-sm font-semibold text-dark-800" data-i18n="report.zone_risk">Zone Risk Distribution</h3>
            <span class="text-xs text-dark-400"><?= count($zoneRiskSummary) ?> risk levels</span>
        </div>
        <div style="position:relative; max-height:280px;">
            <canvas id="riskChart"></canvas>
        </div>
    </div>
</div>

<!-- Key Insights -->
<div class="bg-gradient-to-r from-blue-50 to-indigo-50 rounded-xl border border-blue-100 shadow-sm p-5 mb-6">
    <div class="flex items-start gap-3">
        <div class="w-8 h-8 bg-blue-100 rounded-lg flex items-center justify-center flex-shrink-0 mt-0.5">
            <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        </div>
        <div>
            <h3 class="text-sm font-semibold text-dark-800 mb-1" data-i18n="report.key_insights">Key Insights</h3>
            <p class="text-sm text-dark-600 leading-relaxed">
                In <?= $monthName ?> <?= $year ?>, <?= $effectiveBarangayId ? 'Barangay ' : '' ?><?= h($barangayName) ?> recorded <strong><?= $totalIncidents ?></strong> incidents.
                <strong><?= $resRate ?>%</strong> were resolved.
                <?php if ($topCategory !== 'N/A'): ?>
                    The most common category was <strong><?= h($topCategory) ?></strong> with <?= $topCategoryCnt ?> reports.
                <?php endif; ?>
                <?php if ($peakDay): ?>
                    Peak activity was on <strong><?= date('F j', strtotime($peakDay)) ?></strong> (<?= $peakDayCnt ?> incidents).
                <?php endif; ?>
                <?php if ($topTanod): ?>
                    Top tanod: <strong><?= h($topTanod) ?></strong> (<?= $topTanodScore ?> pts).
                <?php endif; ?>
            </p>
        </div>
    </div>
</div>

<script>
const chartColors = {
    palette: ['#6366f1','#ec4899','#f97316','#14b8a6','#8b5cf6','#06b6d4','#f59e0b','#10b981','#ef4444','#3b82f6'],
    risk: { high: '#ef4444', moderate: '#f97316', low: '#22c55e', unknown: '#94a3b8' },
    riskBg: { high: 'rgba(239,68,68,0.15)', moderate: 'rgba(249,115,22,0.15)', low: 'rgba(34,197,94,0.15)', unknown: 'rgba(148,163,184,0.15)' },
    status: { 'Pending': '#f59e0b', 'In Progress': '#3b82f6', 'Resolved': '#22c55e' },
    statusBg: { 'Pending': 'rgba(245,158,11,0.15)', 'In Progress': 'rgba(59,130,246,0.15)', 'Resolved': 'rgba(34,197,94,0.15)' },
    priority: { 'Low': '#94a3b8', 'Moderate': '#f59e0b', 'High': '#f97316', 'Urgent': '#ef4444' }
};

// Category Doughnut
const catLabels = <?= json_encode(array_column($categoryData, 'category')) ?>;
const catData = <?= json_encode(array_map('intval', array_column($categoryData, 'cnt'))) ?>;
const catTotal = catData.reduce((a,b) => a+b, 0);

new Chart(document.getElementById('categoryChart'), {
    type: 'doughnut',
    plugins: [{
        id: 'centerText',
        afterDraw(chart) {
            if (chart.config.type !== 'doughnut') return;
            const { ctx, chartArea: {top, bottom, left, right} } = chart;
            const cx = (left + right) / 2, cy = (top + bottom) / 2;
            ctx.save();
            ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
            ctx.font = 'bold 28px Inter, sans-serif'; ctx.fillStyle = '#1e293b';
            ctx.fillText(catTotal, cx, cy - 8);
            ctx.font = '500 11px Inter, sans-serif'; ctx.fillStyle = '#94a3b8';
            ctx.fillText('Total', cx, cy + 14);
            ctx.restore();
        }
    }],
    data: {
        labels: catLabels,
        datasets: [{ data: catData, backgroundColor: chartColors.palette.slice(0, catLabels.length), borderWidth: 2, borderColor: '#fff', spacing: 2, borderRadius: 4 }]
    },
    options: {
        responsive: true, maintainAspectRatio: true, cutout: '62%',
        animation: { animateRotate: true, duration: 800 },
        plugins: {
            legend: { position: 'bottom', labels: { padding: 14, usePointStyle: true, pointStyle: 'rectRounded', font: { size: 11, family: 'Inter', weight: '500' },
                generateLabels: chart => chart.data.labels.map((l, i) => ({ text: `${l} (${catTotal > 0 ? Math.round(chart.data.datasets[0].data[i]/catTotal*100) : 0}%)`, fillStyle: chart.data.datasets[0].backgroundColor[i], strokeStyle: 'transparent', lineWidth: 0, index: i }))
            }},
            tooltip: { backgroundColor: 'rgba(15,23,42,0.92)', cornerRadius: 8, padding: 10, displayColors: true, boxPadding: 4,
                callbacks: { label: ctx => ` ${ctx.label}: ${ctx.parsed} (${catTotal > 0 ? ((ctx.parsed/catTotal)*100).toFixed(1) : 0}%)` }
            }
        }
    }
});

// Status Doughnut
const statusLabels = <?= json_encode(array_column($statusDistData, 'status')) ?>;
const statusData = <?= json_encode(array_map('intval', array_column($statusDistData, 'cnt'))) ?>;

new Chart(document.getElementById('statusChart'), {
    type: 'doughnut',
    plugins: [{
        id: 'statusCenter',
        afterDraw(chart) {
            const { ctx, chartArea: {top, bottom, left, right} } = chart;
            const cx = (left + right) / 2, cy = (top + bottom) / 2;
            ctx.save(); ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
            ctx.font = 'bold 24px Inter, sans-serif'; ctx.fillStyle = '#22c55e';
            ctx.fillText('<?= $resRate ?>%', cx, cy - 6);
            ctx.font = '500 10px Inter, sans-serif'; ctx.fillStyle = '#94a3b8';
            ctx.fillText('Resolved', cx, cy + 12);
            ctx.restore();
        }
    }],
    data: {
        labels: statusLabels,
        datasets: [{ data: statusData, backgroundColor: statusLabels.map(s => chartColors.status[s] || '#94a3b8'), borderWidth: 2, borderColor: '#fff', spacing: 2, borderRadius: 4 }]
    },
    options: {
        responsive: true, maintainAspectRatio: true, cutout: '65%',
        animation: { duration: 800 },
        plugins: {
            legend: { position: 'bottom', labels: { padding: 14, usePointStyle: true, pointStyle: 'rectRounded', font: { size: 11, family: 'Inter', weight: '500' } } },
            tooltip: { backgroundColor: 'rgba(15,23,42,0.92)', cornerRadius: 8, padding: 10 }
        }
    }
});

// Priority Bar Chart
const prioLabels = <?= json_encode(array_column($priorityDistData, 'priority')) ?>;
const prioData = <?= json_encode(array_map('intval', array_column($priorityDistData, 'cnt'))) ?>;

new Chart(document.getElementById('priorityChart'), {
    type: 'bar',
    data: {
        labels: prioLabels,
        datasets: [{
            label: 'Incidents',
            data: prioData,
            backgroundColor: prioLabels.map(p => chartColors.priority[p] || '#94a3b8'),
            borderColor: prioLabels.map(p => chartColors.priority[p] || '#94a3b8'),
            borderWidth: 1.5, borderRadius: 8, borderSkipped: false, barPercentage: 0.55
        }]
    },
    options: {
        indexAxis: 'y', responsive: true, maintainAspectRatio: true,
        animation: { duration: 800 },
        plugins: { legend: { display: false }, tooltip: { backgroundColor: 'rgba(15,23,42,0.92)', cornerRadius: 8, padding: 10 } },
        scales: {
            x: { beginAtZero: true, ticks: { stepSize: 1, font: { size: 11 }, color: '#94a3b8' }, grid: { color: 'rgba(148,163,184,0.12)' }, border: { display: false } },
            y: { ticks: { font: { size: 12, weight: '500' }, color: '#334155', padding: 8 }, grid: { display: false }, border: { display: false } }
        }
    },
    plugins: [{
        id: 'prioBarLabels',
        afterDatasetsDraw(chart) {
            chart.data.datasets.forEach((ds, di) => {
                chart.getDatasetMeta(di).data.forEach((bar, i) => {
                    if (ds.data[i] > 0) {
                        const { ctx } = chart;
                        ctx.save(); ctx.textAlign = 'left'; ctx.textBaseline = 'middle';
                        ctx.font = 'bold 12px Inter, sans-serif'; ctx.fillStyle = '#334155';
                        ctx.fillText(ds.data[i], bar.x + 8, bar.y);
                        ctx.restore();
                    }
                });
            });
        }
    }]
});

// Zone Risk Bar Chart
const riskLabels = <?= json_encode(array_map(fn($r) => ucfirst($r['risk']) . ' Risk', $zoneRiskSummary)) ?>;
const riskData = <?= json_encode(array_map('intval', array_column($zoneRiskSummary, 'cnt'))) ?>;
const riskKeys = <?= json_encode(array_column($zoneRiskSummary, 'risk')) ?>;

const riskCtx = document.getElementById('riskChart').getContext('2d');
const riskGradients = riskKeys.map(key => {
    const g = riskCtx.createLinearGradient(0, 0, 0, 300);
    g.addColorStop(0, chartColors.risk[key] || chartColors.risk.unknown);
    g.addColorStop(1, chartColors.riskBg[key] || chartColors.riskBg.unknown);
    return g;
});

new Chart(riskCtx, {
    type: 'bar',
    data: {
        labels: riskLabels,
        datasets: [{ label: 'Zones', data: riskData, backgroundColor: riskGradients, borderColor: riskKeys.map(k => chartColors.risk[k] || '#94a3b8'), borderWidth: 1.5, borderRadius: 8, borderSkipped: false, barPercentage: 0.55 }]
    },
    options: {
        responsive: true, maintainAspectRatio: true,
        animation: { duration: 800 }, layout: { padding: { top: 20 } },
        plugins: { legend: { display: false }, tooltip: { backgroundColor: 'rgba(15,23,42,0.92)', cornerRadius: 8, padding: 10, callbacks: { label: ctx => ` ${ctx.parsed.y} zone${ctx.parsed.y !== 1 ? 's' : ''}` } } },
        scales: {
            y: { beginAtZero: true, ticks: { stepSize: 1, font: { size: 11 }, color: '#94a3b8' }, grid: { color: 'rgba(148,163,184,0.12)' }, border: { display: false } },
            x: { ticks: { font: { size: 11, weight: '500' }, color: '#64748b' }, grid: { display: false }, border: { display: false } }
        }
    },
    plugins: [{ id: 'riskBarLabels', afterDatasetsDraw(chart) { chart.data.datasets.forEach((ds, di) => { chart.getDatasetMeta(di).data.forEach((bar, i) => { if (ds.data[i] > 0) { const ctx = chart.ctx; ctx.save(); ctx.textAlign = 'center'; ctx.textBaseline = 'bottom'; ctx.font = 'bold 13px Inter'; ctx.fillStyle = '#334155'; ctx.fillText(ds.data[i], bar.x, bar.y - 6); ctx.restore(); } }); }); } }]
});
</script>
<?php endif; ?>

<?php if ($reportType === 'tanod'): ?>
<!-- Tanod Performance -->
<?php
    $tanodNames = array_column($tanodPerfData, 'name');
    $tanodPatrols = array_column($tanodPerfData, 'patrol_count');
    $tanodResolved = array_column($tanodPerfData, 'resolved_count');
    $tanodScores = array_map(fn($tp) => $tp['patrol_count'] + ($tp['resolved_count'] * 2), $tanodPerfData);
?>

<div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 mb-6">
    <div class="flex items-center justify-between mb-4">
        <h3 class="text-sm font-semibold text-dark-800">Tanod Activity Overview</h3>
        <span class="text-xs text-dark-400"><?= $monthName ?> <?= $year ?></span>
    </div>
    <div style="position:relative; min-height:<?= max(180, count($tanodPerfData) * 36) ?>px;">
        <canvas id="tanodChart"></canvas>
    </div>
    <div class="flex items-center justify-center gap-6 mt-4 text-xs">
        <span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-sm" style="background:#6366f1"></span> Patrols</span>
        <span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-sm" style="background:#10b981"></span> Resolved</span>
    </div>
</div>

<div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden mb-6">
    <div class="px-5 py-4 border-b border-gray-100 flex items-center justify-between">
        <h3 class="text-sm font-semibold text-dark-800">Tanod Performance Details</h3>
        <span class="text-xs text-dark-400"><?= count($tanodPerfData) ?> tanods</span>
    </div>
    <div class="overflow-x-auto">
    <table class="w-full text-sm">
        <thead>
            <tr class="text-left text-xs text-dark-400 uppercase tracking-wider bg-gray-50">
                <th class="px-5 py-3">Rank</th>
                <th class="px-5 py-3">Tanod</th>
                <th class="px-5 py-3">Patrols</th>
                <th class="px-5 py-3">Resolved</th>
                <th class="px-5 py-3">Score</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-50">
            <?php if (empty($tanodPerfData)): ?>
            <tr><td colspan="5" class="px-5 py-8 text-center text-dark-400">No data for this period</td></tr>
            <?php else:
                $ranked = $tanodPerfData;
                usort($ranked, fn($a, $b) => ($b['patrol_count'] + $b['resolved_count']*2) <=> ($a['patrol_count'] + $a['resolved_count']*2));
                foreach ($ranked as $rank => $tp):
                $score = $tp['patrol_count'] + ($tp['resolved_count'] * 2);
                $rankNum = $rank + 1;
                $medalIcon = $rankNum === 1 ? 'Ã°Å¸Â¥â€¡' : ($rankNum === 2 ? 'Ã°Å¸Â¥Ë†' : ($rankNum === 3 ? 'Ã°Å¸Â¥â€°' : ''));
            ?>
            <tr class="hover:bg-gray-50 transition-colors">
                <td class="px-5 py-3 font-medium text-dark-500"><?= $medalIcon ?: $rankNum ?></td>
                <td class="px-5 py-3 font-medium text-dark-800"><?= h($tp['name']) ?></td>
                <td class="px-5 py-3"><span class="inline-flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-indigo-500"></span><?= $tp['patrol_count'] ?></span></td>
                <td class="px-5 py-3"><span class="inline-flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-emerald-500"></span><?= $tp['resolved_count'] ?></span></td>
                <td class="px-5 py-3">
                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold <?= $score >= 10 ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : ($score >= 5 ? 'bg-blue-50 text-blue-700 border border-blue-200' : 'bg-gray-50 text-gray-600 border border-gray-200') ?>"><?= $score ?> pts</span>
                </td>
            </tr>
            <?php endforeach; endif; ?>
        </tbody>
    </table>
    </div>
</div>

<script>
new Chart(document.getElementById('tanodChart').getContext('2d'), {
    type: 'bar',
    data: {
        labels: <?= json_encode($tanodNames) ?>,
        datasets: [
            { label: 'Patrols', data: <?= json_encode(array_map('intval', $tanodPatrols)) ?>, backgroundColor: 'rgba(99,102,241,0.75)', borderColor: '#6366f1', borderWidth: 1, borderRadius: 4, borderSkipped: false, barPercentage: 0.7, categoryPercentage: 0.8 },
            { label: 'Resolved', data: <?= json_encode(array_map('intval', $tanodResolved)) ?>, backgroundColor: 'rgba(16,185,129,0.75)', borderColor: '#10b981', borderWidth: 1, borderRadius: 4, borderSkipped: false, barPercentage: 0.7, categoryPercentage: 0.8 }
        ]
    },
    options: {
        indexAxis: 'y', responsive: true, maintainAspectRatio: false,
        animation: { duration: 800 }, layout: { padding: { right: 20 } },
        plugins: { legend: { display: false }, tooltip: { backgroundColor: 'rgba(15,23,42,0.92)', cornerRadius: 8, padding: 10, displayColors: true, boxPadding: 4 } },
        scales: {
            x: { beginAtZero: true, ticks: { stepSize: 1, font: { size: 11 }, color: '#94a3b8' }, grid: { color: 'rgba(148,163,184,0.12)' }, border: { display: false } },
            y: { ticks: { font: { size: 11, weight: '500' }, color: '#334155', padding: 8 }, grid: { display: false }, border: { display: false } }
        }
    }
});
</script>
<?php endif; ?>

<?php if ($reportType === 'trend'): ?>
<!-- Incident Trend -->
<div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 mb-6">
    <div class="flex items-center justify-between mb-4">
        <h3 class="text-sm font-semibold text-dark-800">Daily Incident Trend</h3>
        <span class="text-xs text-dark-400"><?= $monthName ?> <?= $year ?></span>
    </div>
    <?php if (empty($dailyTrend)): ?>
        <div class="text-center py-12 text-dark-400 text-sm">No incidents recorded for this month.</div>
    <?php else: ?>
    <div style="position:relative; height:300px;">
        <canvas id="trendChart"></canvas>
    </div>
    <?php
        $maxDay = null; $maxCnt = 0; $totalTrend = 0;
        foreach ($dailyTrend as $dt) { $totalTrend += $dt['cnt']; if ($dt['cnt'] > $maxCnt) { $maxCnt = $dt['cnt']; $maxDay = $dt['dt']; } }
        $avgPerDay = count($dailyTrend) > 0 ? round($totalTrend / count($dailyTrend), 1) : 0;
    ?>
    <div class="grid grid-cols-3 gap-4 mt-4 pt-4 border-t border-gray-100">
        <div class="text-center">
            <p class="text-lg font-bold text-dark-800"><?= $totalTrend ?></p>
            <p class="text-xs text-dark-400" data-i18n="report.total_incidents">Total Incidents</p>
        </div>
        <div class="text-center">
            <p class="text-lg font-bold text-dark-800"><?= $avgPerDay ?></p>
            <p class="text-xs text-dark-400">Avg / Day</p>
        </div>
        <div class="text-center">
            <p class="text-lg font-bold text-dark-800"><?= $maxCnt ?></p>
            <p class="text-xs text-dark-400">Peak Day<?= $maxDay ? ' (' . date('M d', strtotime($maxDay)) . ')' : '' ?></p>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php if (!empty($dailyTrend)): ?>
<script>
const trendCtx = document.getElementById('trendChart').getContext('2d');
const gradient = trendCtx.createLinearGradient(0, 0, 0, 300);
gradient.addColorStop(0, 'rgba(99,102,241,0.25)');
gradient.addColorStop(0.5, 'rgba(99,102,241,0.08)');
gradient.addColorStop(1, 'rgba(99,102,241,0.01)');

new Chart(trendCtx, {
    type: 'line',
    data: {
        labels: <?= json_encode(array_map(fn($d) => date('M d', strtotime($d['dt'])), $dailyTrend)) ?>,
        datasets: [{
            label: 'Incidents', data: <?= json_encode(array_map('intval', array_column($dailyTrend, 'cnt'))) ?>,
            borderColor: '#6366f1', backgroundColor: gradient, fill: true, tension: 0.35, borderWidth: 2.5,
            pointRadius: 4, pointHoverRadius: 7, pointBackgroundColor: '#fff', pointBorderColor: '#6366f1',
            pointBorderWidth: 2, pointHoverBackgroundColor: '#6366f1', pointHoverBorderColor: '#fff', pointHoverBorderWidth: 3
        }]
    },
    options: {
        responsive: true, maintainAspectRatio: false,
        animation: { duration: 1000 }, interaction: { intersect: false, mode: 'index' },
        plugins: {
            legend: { display: false },
            tooltip: { backgroundColor: 'rgba(15,23,42,0.92)', cornerRadius: 8, padding: 12, displayColors: false,
                callbacks: {
                    title: items => { const d = <?= json_encode(array_column($dailyTrend, 'dt')) ?>; const idx = items[0].dataIndex; return d[idx] ? new Date(d[idx]+'T00:00:00').toLocaleDateString('en-US',{weekday:'long',month:'long',day:'numeric',year:'numeric'}) : items[0].label; },
                    label: ctx => `${ctx.parsed.y} incident${ctx.parsed.y !== 1 ? 's' : ''} reported`
                }
            }
        },
        scales: {
            y: { beginAtZero: true, ticks: { stepSize: 1, font: { size: 11 }, color: '#94a3b8' }, grid: { color: 'rgba(148,163,184,0.12)', borderDash: [4,4] }, border: { display: false } },
            x: { ticks: { font: { size: 10 }, color: '#94a3b8', maxRotation: 45 }, grid: { display: false }, border: { display: false } }
        }
    }
});
</script>
<?php endif; ?>
<?php endif; ?>

<?php if ($reportType === 'yearly' && !empty($yearlyData)):
    extract($yearlyData);
?>
<!-- Yearly Report -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 text-center relative overflow-hidden">
        <div class="absolute top-0 left-0 right-0 h-1 bg-gradient-to-r from-blue-400 to-blue-600"></div>
        <p class="text-3xl font-bold text-blue-600"><?= $yearlyTotal ?></p>
        <p class="text-sm text-dark-400 mt-1">Total Incidents (<?= $year ?>)</p>
    </div>
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 text-center relative overflow-hidden">
        <div class="absolute top-0 left-0 right-0 h-1 bg-gradient-to-r from-emerald-400 to-emerald-600"></div>
        <p class="text-3xl font-bold text-emerald-600"><?= $yearlyResolved ?></p>
        <p class="text-sm text-dark-400 mt-1">Resolved (<?= $yearlyResRate ?>%)</p>
    </div>
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 text-center relative overflow-hidden">
        <div class="absolute top-0 left-0 right-0 h-1 bg-gradient-to-r from-gray-400 to-gray-600"></div>
        <p class="text-3xl font-bold text-gray-600"><?= $prevYearTotal ?></p>
        <p class="text-sm text-dark-400 mt-1">Previous Year (<?= $year - 1 ?>)</p>
    </div>
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 text-center relative overflow-hidden">
        <div class="absolute top-0 left-0 right-0 h-1 bg-gradient-to-r <?= $yoyChange > 0 ? 'from-red-400 to-red-600' : ($yoyChange < 0 ? 'from-green-400 to-green-600' : 'from-gray-400 to-gray-600') ?>"></div>
        <p class="text-3xl font-bold <?= $yoyChange > 0 ? 'text-red-600' : ($yoyChange < 0 ? 'text-green-600' : 'text-gray-600') ?>"><?= ($yoyChange > 0 ? '+' : '') . $yoyChange ?>%</p>
        <p class="text-sm text-dark-400 mt-1">Year-over-Year Change</p>
    </div>
</div>

<!-- Monthly Trend Bar Chart -->
<div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 mb-6">
    <h3 class="text-sm font-semibold text-dark-800 mb-4">Monthly Incidents â€” <?= $year ?></h3>
    <div style="position:relative; height:300px;">
        <canvas id="yearlyChart"></canvas>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
    <!-- Category Breakdown -->
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5">
        <h3 class="text-sm font-semibold text-dark-800 mb-3">Category Breakdown</h3>
        <?php if (empty($yearlyCategoryData)): ?>
            <p class="text-center text-sm text-dark-400 py-6">No data for this year.</p>
        <?php else: ?>
        <div class="space-y-2">
            <?php foreach ($yearlyCategoryData as $cat):
                $pct = $yearlyTotal > 0 ? round(($cat['cnt'] / $yearlyTotal) * 100, 1) : 0;
            ?>
            <div class="flex items-center gap-3">
                <span class="text-xs text-dark-600 w-28 truncate"><?= h($cat['category']) ?></span>
                <div class="flex-1 bg-gray-100 rounded-full h-2.5 overflow-hidden">
                    <div class="bg-blue-500 h-2.5 rounded-full transition-all" style="width:<?= $pct ?>%"></div>
                </div>
                <span class="text-xs text-dark-500 font-medium w-12 text-right"><?= $cat['cnt'] ?></span>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- Priority Distribution -->
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5">
        <h3 class="text-sm font-semibold text-dark-800 mb-3">Priority Distribution</h3>
        <?php if (empty($yearlyPriorityData)): ?>
            <p class="text-center text-sm text-dark-400 py-6">No data for this year.</p>
        <?php else: ?>
        <div class="space-y-3">
            <?php
            $priorityColors = ['Low' => 'bg-green-500', 'Moderate' => 'bg-amber-500', 'High' => 'bg-orange-500', 'Urgent' => 'bg-red-500'];
            foreach ($yearlyPriorityData as $p):
                $pct = $yearlyTotal > 0 ? round(($p['cnt'] / $yearlyTotal) * 100, 1) : 0;
                $color = $priorityColors[$p['priority']] ?? 'bg-gray-400';
            ?>
            <div class="flex items-center gap-3">
                <span class="text-xs text-dark-600 w-20"><?= h($p['priority']) ?></span>
                <div class="flex-1 bg-gray-100 rounded-full h-2.5 overflow-hidden">
                    <div class="<?= $color ?> h-2.5 rounded-full" style="width:<?= $pct ?>%"></div>
                </div>
                <span class="text-xs text-dark-500 font-medium w-16 text-right"><?= $p['cnt'] ?> (<?= $pct ?>%)</span>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
new Chart(document.getElementById('yearlyChart').getContext('2d'), {
    type: 'bar',
    data: {
        labels: ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'],
        datasets: [{
            label: 'Incidents',
            data: <?= json_encode(array_values($yearlyMonthlyData)) ?>,
            backgroundColor: 'rgba(99,102,241,0.75)',
            borderColor: '#6366f1',
            borderWidth: 1,
            borderRadius: 6,
            borderSkipped: false,
            barPercentage: 0.65
        }]
    },
    options: {
        responsive: true, maintainAspectRatio: false,
        animation: { duration: 800 },
        plugins: { legend: { display: false }, tooltip: { backgroundColor: 'rgba(15,23,42,0.92)', cornerRadius: 8, padding: 10 } },
        scales: {
            y: { beginAtZero: true, ticks: { stepSize: 1, font: { size: 11 }, color: '#94a3b8' }, grid: { color: 'rgba(148,163,184,0.12)' }, border: { display: false } },
            x: { ticks: { font: { size: 11 }, color: '#94a3b8' }, grid: { display: false }, border: { display: false } }
        }
    }
});
</script>
<?php endif; ?>



<!-- Month Selector Toggle Script -->
<script>
(function() {
    const typeSelect = document.getElementById('reportTypeSelect');
    const monthSel = document.getElementById('monthSelector');
    if (!typeSelect || !monthSel) return;
    function toggleMonth() {
        const val = typeSelect.value;
        monthSel.style.display = (val === 'yearly') ? 'none' : '';
    }
    toggleMonth();
    typeSelect.addEventListener('change', toggleMonth);
})();
</script>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
