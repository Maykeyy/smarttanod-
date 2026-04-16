<?php
/**
 * SmartTanod — Letter of Endorsement Export API
 * Generates a formal Letter of Endorsement PDF for users who wish to file a case.
 * Includes barangay logo, Punong Barangay name, and auto-populated incident/blotter details.
 */
require_once dirname(__DIR__) . '/config.php';
require_once dirname(__DIR__) . '/helpers.php';
requireLogin();

$incId = intval($_GET['id'] ?? 0);
if (!$incId) {
    http_response_code(400);
    die('Missing incident ID.');
}

// Fetch the incident with all joins
$stmt = $pdo->prepare(
    "SELECT i.*, z.name as zone_name, z.direction as zone_direction,
            t.name as tanod_name, b.name as barangay_name, b.id as barangay_id
     FROM incidents i
     LEFT JOIN zones z ON i.zone_id = z.id
     LEFT JOIN tanods t ON i.assigned_tanod_id = t.id
     LEFT JOIN barangays b ON z.barangay_id = b.id
     WHERE i.id = ?"
);
$stmt->execute([$incId]);
$incident = $stmt->fetch();

if (!$incident) {
    http_response_code(404);
    die('Record not found.');
}

// Barangay scope check for non-super-admin
if (!isSuperAdmin()) {
    $userBrgy = $_SESSION['barangay_id'] ?? 0;
    if ($userBrgy && $incident['barangay_id'] != $userBrgy) {
        http_response_code(403);
        die('Access denied.');
    }
}

// Barangay info
$brgyName = $incident['barangay_name'] ?? 'Municipality of Candelaria';
$brgyLogo = null;
$captainName = '';

if ($incident['barangay_id']) {
    $brgyStmt = $pdo->prepare("SELECT name, logo_path, captain_name FROM barangays WHERE id = ?");
    $brgyStmt->execute([$incident['barangay_id']]);
    $brgyInfo = $brgyStmt->fetch();
    if ($brgyInfo) {
        $brgyName = $brgyInfo['name'];
        if ($brgyInfo['logo_path'] && file_exists(LOGO_DIR . $brgyInfo['logo_path'])) {
            $brgyLogo = LOGO_DIR . $brgyInfo['logo_path'];
        }
        $captainName = $brgyInfo['captain_name'] ?? '';
    }
}

// Determine report type
$isBlotter = ($incident['report_type'] ?? 'incident') === 'blotter';
$typeLabel = $isBlotter ? 'Blotter' : 'Incident';

// ═══════════════════════════════════════════
//  PDF GENERATION — Letter of Endorsement
// ═══════════════════════════════════════════
$pdfObjects = [];
$pdfObjCount = 0;

function pdfAddObj(&$objects, &$count, $content) {
    $count++;
    $objects[$count] = $content;
    return $count;
}

function pdfEsc($text) {
    return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text ?? '');
}

// Page dimensions (US Letter)
$pw = 612; $ph = 792;
$ml = 72; $mr = 72; $mt = 60; $mb = 72;
$cw = $pw - $ml - $mr;

// Colors
$black = '0 0 0';
$darkText = '0.15 0.15 0.15';
$gray = '0.5 0.5 0.5';

$currentStream = '';
$curY = $ph - $mt;

// Embed logo
$logoObjData = '';
$logoW = 0; $logoH = 0;
if ($brgyLogo && file_exists($brgyLogo)) {
    $logoObjData = file_get_contents($brgyLogo);
    $imgInfo = @getimagesize($brgyLogo);
    if ($imgInfo) { $logoW = $imgInfo[0]; $logoH = $imgInfo[1]; }
}

// === HEADER — Logo + Barangay Name ===
$headerStartY = $curY;

// Barangay name centered
$currentStream .= "BT\n{$black} rg /F2 14 Tf\n";
$centerX = $ml + ($cw / 2);
$nameLenApprox = strlen($brgyName) * 4.5;
$currentStream .= ($centerX - $nameLenApprox) . " " . ($curY) . " Td\n";
$currentStream .= "(" . pdfEsc("Barangay " . $brgyName) . ") Tj\n";
$currentStream .= "ET\n";
$curY -= 16;

$currentStream .= "BT\n{$gray} rg /F1 10 Tf\n";
$subLenApprox = strlen("Municipality of Candelaria, Quezon") * 2.8;
$currentStream .= ($centerX - $subLenApprox) . " " . ($curY) . " Td\n";
$currentStream .= "(Municipality of Candelaria, Quezon) Tj\n";
$currentStream .= "ET\n";
$curY -= 14;

$currentStream .= "BT\n{$gray} rg /F1 9 Tf\n";
$officeLenApprox = strlen("Office of the Punong Barangay") * 2.5;
$currentStream .= ($centerX - $officeLenApprox) . " " . ($curY) . " Td\n";
$currentStream .= "(Office of the Punong Barangay) Tj\n";
$currentStream .= "ET\n";
$curY -= 18;

// Horizontal line
$currentStream .= "0.3 0.3 0.3 RG\n1 w\n{$ml} {$curY} m " . ($pw - $mr) . " {$curY} l S\n";
$curY -= 8;
$currentStream .= "0.6 0.6 0.6 RG\n0.5 w\n{$ml} {$curY} m " . ($pw - $mr) . " {$curY} l S\n";
$curY -= 30;

// === DATE ===
$currentStream .= "BT\n{$darkText} rg /F1 11 Tf\n";
$dateStr = date('F j, Y');
$dateLenApprox = strlen($dateStr) * 3;
$currentStream .= ($pw - $mr - $dateLenApprox - 30) . " {$curY} Td\n";
$currentStream .= "(" . pdfEsc($dateStr) . ") Tj\n";
$currentStream .= "ET\n";
$curY -= 30;

// === TITLE ===
$currentStream .= "BT\n{$black} rg /F2 13 Tf\n";
$titleText = "LETTER OF ENDORSEMENT";
$titleLenApprox = strlen($titleText) * 4;
$currentStream .= ($centerX - $titleLenApprox) . " {$curY} Td\n";
$currentStream .= "({$titleText}) Tj\n";
$currentStream .= "ET\n";
$curY -= 30;

// === TO WHOM IT MAY CONCERN ===
$currentStream .= "BT\n{$darkText} rg /F2 11 Tf\n{$ml} {$curY} Td\n(To Whom It May Concern:) Tj\nET\n";
$curY -= 24;

// === BODY TEXT ===
$indent = $ml + 36;
$lineHeight = 15;

// Build body paragraphs
$incidentId = $incident['incident_id'] ?? '';
$incidentDate = $incident['incident_date'] ? date('F j, Y', strtotime($incident['incident_date'])) : date('F j, Y', strtotime($incident['created_at']));
$zoneName = $incident['zone_name'] ?? '';
$streetName = $incident['street'] ?? '';
$locationStr = $streetName ? "{$streetName}, {$zoneName}" : $zoneName;
$complainantName = $incident['complainant_name'] ?? 'the complainant';
$respondentName = $incident['respondent_name'] ?? 'the respondent';
$category = $incident['category'] ?? '';
$description = $incident['description'] ?? '';

if ($isBlotter) {
    $bodyParagraph1 = "This is to certify that a {$typeLabel} complaint (Record No. {$incidentId}) was filed and recorded at the Office of the Barangay {$brgyName}, Municipality of Candelaria, Province of Quezon, on {$incidentDate}.";
    $bodyParagraph2 = "The complaint was filed by {$complainantName} against {$respondentName} regarding \"{$category}\" that occurred at {$locationStr}, Barangay {$brgyName}.";
    $bodyParagraph3 = "After due proceedings and mediation efforts at the barangay level, the matter remains unresolved. Therefore, this office hereby endorses the above-mentioned case to the proper authorities for appropriate action and resolution.";
} else {
    $bodyParagraph1 = "This is to certify that an {$typeLabel} report (Record No. {$incidentId}) was filed and recorded at the Office of the Barangay {$brgyName}, Municipality of Candelaria, Province of Quezon, on {$incidentDate}.";
    $bodyParagraph2 = "The incident pertains to \"{$category}\" that occurred at {$locationStr}, Barangay {$brgyName}.";
    $bodyParagraph3 = "After initial assessment and documentation at the barangay level, this office hereby endorses the above-mentioned incident to the proper authorities for appropriate action, investigation, and resolution.";
}

$bodyParagraph4 = "This endorsement is issued upon the request of the interested party for whatever legal purpose it may serve.";

// Word-wrap and render each paragraph
$maxCharsPerLine = 75;
$paragraphs = [$bodyParagraph1, $bodyParagraph2, $bodyParagraph3, $bodyParagraph4];

foreach ($paragraphs as $para) {
    $words = explode(' ', $para);
    $line = '';
    foreach ($words as $word) {
        if (strlen($line . ' ' . $word) > $maxCharsPerLine && $line !== '') {
            $currentStream .= "BT\n{$darkText} rg /F1 11 Tf\n{$indent} {$curY} Td\n(" . pdfEsc($line) . ") Tj\nET\n";
            $curY -= $lineHeight;
            $line = $word;
        } else {
            $line = $line ? $line . ' ' . $word : $word;
        }
    }
    if ($line !== '') {
        $currentStream .= "BT\n{$darkText} rg /F1 11 Tf\n{$indent} {$curY} Td\n(" . pdfEsc($line) . ") Tj\nET\n";
        $curY -= $lineHeight;
    }
    $curY -= 8; // paragraph spacing
}

// === DESCRIPTION EXCERPT ===
if (!empty($description)) {
    $curY -= 5;
    $currentStream .= "BT\n{$darkText} rg /F2 10 Tf\n{$ml} {$curY} Td\n(Details of the " . pdfEsc(strtolower($typeLabel)) . ":) Tj\nET\n";
    $curY -= 16;

    // Render description (truncated to first 400 chars)
    $descTruncated = substr($description, 0, 400);
    if (strlen($description) > 400) $descTruncated .= '...';
    $descWords = explode(' ', $descTruncated);
    $line = '';
    foreach ($descWords as $word) {
        if (strlen($line . ' ' . $word) > $maxCharsPerLine && $line !== '') {
            $currentStream .= "BT\n{$gray} rg /F1 10 Tf\n" . ($ml + 20) . " {$curY} Td\n(" . pdfEsc($line) . ") Tj\nET\n";
            $curY -= 13;
            $line = $word;
        } else {
            $line = $line ? $line . ' ' . $word : $word;
        }
    }
    if ($line !== '') {
        $currentStream .= "BT\n{$gray} rg /F1 10 Tf\n" . ($ml + 20) . " {$curY} Td\n(" . pdfEsc($line) . ") Tj\nET\n";
        $curY -= 13;
    }
}

$curY -= 25;

// === CLOSING ===
$currentStream .= "BT\n{$darkText} rg /F1 11 Tf\n{$indent} {$curY} Td\n(Respectfully yours,) Tj\nET\n";
$curY -= 50;

// === SIGNATURE BLOCK ===
// Captain name (bold, underlined)
if ($captainName) {
    $currentStream .= "BT\n{$black} rg /F2 12 Tf\n{$indent} {$curY} Td\n(" . pdfEsc(strtoupper($captainName)) . ") Tj\nET\n";
    // Underline
    $nameLen = strlen($captainName) * 7;
    $currentStream .= "{$black} RG\n0.8 w\n{$indent} " . ($curY - 2) . " m " . ($indent + $nameLen) . " " . ($curY - 2) . " l S\n";
} else {
    // Blank signature line
    $currentStream .= "{$black} RG\n0.8 w\n{$indent} {$curY} m " . ($indent + 200) . " {$curY} l S\n";
}
$curY -= 16;
$currentStream .= "BT\n{$darkText} rg /F1 10 Tf\n{$indent} {$curY} Td\n(Punong Barangay) Tj\nET\n";
$curY -= 14;
$currentStream .= "BT\n{$gray} rg /F1 9 Tf\n{$indent} {$curY} Td\n(Barangay " . pdfEsc($brgyName) . ", Candelaria, Quezon) Tj\nET\n";

// === FOOTER ===
$footerY = 30;
$currentStream .= "0.85 0.85 0.85 RG\n0.5 w\n{$ml} 42 m " . ($pw - $mr) . " 42 l S\n";
$currentStream .= "BT\n0.6 0.6 0.6 rg /F1 7 Tf\n{$ml} {$footerY} Td\n(Generated by SmartTanod - Barangay Incident Monitoring System) Tj\nET\n";
$currentStream .= "BT\n0.6 0.6 0.6 rg /F1 7 Tf\n" . ($pw - $mr - 80) . " {$footerY} Td\n(Ref: " . pdfEsc($incidentId) . ") Tj\nET\n";

// Build PDF objects
$catObj = pdfAddObj($pdfObjects, $pdfObjCount, "<<Type/Catalog/Pages 2 0 R>>");
$pagesObj = pdfAddObj($pdfObjects, $pdfObjCount, "PLACEHOLDER");
$fontObj = pdfAddObj($pdfObjects, $pdfObjCount, "<<Type/Font/Subtype/Type1/BaseFont/Helvetica/Encoding/WinAnsiEncoding>>");
$fontBoldObj = pdfAddObj($pdfObjects, $pdfObjCount, "<<Type/Font/Subtype/Type1/BaseFont/Helvetica-Bold/Encoding/WinAnsiEncoding>>");

// Logo image object
$imgObjNum = 0;
if ($logoObjData && $logoW > 0) {
    $imgObjNum = pdfAddObj($pdfObjects, $pdfObjCount,
        "<<Type/XObject/Subtype/Image/Width {$logoW}/Height {$logoH}/ColorSpace/DeviceRGB/BitsPerComponent 8/Filter/DCTDecode/Length " . strlen($logoObjData) . ">>stream\n{$logoObjData}\nendstream"
    );
}

// Logo command on page
$logoCmd = '';
if ($imgObjNum > 0) {
    $dw = 55; $dh = 55;
    $lx = $ml;
    $ly = $headerStartY - $dh + 18;
    $logoCmd = "q\n{$dw} 0 0 {$dh} {$lx} {$ly} cm\n/Img1 Do\nQ\n";
}

$fullStream = $logoCmd . $currentStream;
$streamObjNum = pdfAddObj($pdfObjects, $pdfObjCount,
    "<<Length " . strlen($fullStream) . ">>stream\n{$fullStream}\nendstream"
);

$resDict = "<</Font<</F1 {$fontObj} 0 R/F2 {$fontBoldObj} 0 R>>";
if ($imgObjNum > 0) {
    $resDict .= "/XObject<</Img1 {$imgObjNum} 0 R>>";
}
$resDict .= ">>";

$pageObjNum = pdfAddObj($pdfObjects, $pdfObjCount,
    "<<Type/Page/Parent 2 0 R/MediaBox[0 0 {$pw} {$ph}]/Contents {$streamObjNum} 0 R/Resources{$resDict}>>"
);

$pdfObjects[2] = "<<Type/Pages/Kids[{$pageObjNum} 0 R]/Count 1>>";

// Assemble PDF
$pdf = "%PDF-1.4\n";
$offsets = [];
foreach ($pdfObjects as $num => $obj) {
    $offsets[$num] = strlen($pdf);
    $pdf .= "{$num} 0 obj\n{$obj}\nendobj\n";
}
$xrefOffset = strlen($pdf);
$pdf .= "xref\n0 " . ($pdfObjCount + 1) . "\n";
$pdf .= "0000000000 65535 f \n";
for ($i = 1; $i <= $pdfObjCount; $i++) {
    $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
}
$pdf .= "trailer\n<</Size " . ($pdfObjCount + 1) . "/Root 1 0 R>>\nstartxref\n{$xrefOffset}\n%%EOF";

$filename = 'Endorsement_' . ($incident['incident_id'] ?? $incId) . '_' . date('Y-m-d') . '.pdf';
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Content-Length: ' . strlen($pdf));
echo $pdf;
exit;
