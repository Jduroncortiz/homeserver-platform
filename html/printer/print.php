<?php
require_once __DIR__ . '/../php/printer/service.php';
require_once __DIR__ . '/../php/activity/service.php';

session_start();

function printer_bad(string $message): void {
    $_SESSION['print_status'] = "<p style='color:#b42318;'>$message</p>";
    header('Location: /printer/');
    exit;
}

function printer_ok(string $message): void {
    $_SESSION['print_status'] = "<p style='color:#067647;'>$message</p>";
    header('Location: /printer/');
    exit;
}

function uploaded_file_is_pdf(string $tmpPath): bool {
    if (!is_file($tmpPath)) {
        return false;
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    return in_array(
        $finfo->file($tmpPath),
        ['application/pdf', 'application/x-pdf', 'application/acrobat'],
        true
    );
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /printer/');
    exit;
}

$settings = get_printer_settings($conn);

$queue = trim($settings['printer_queue'] ?? '');
if (!validate_printer_queue($queue)) {
    printer_bad('Configure a valid printer queue before printing.');
}

$status = get_printer_status($settings);
if (!$status['serverReachable']) {
    printer_bad('CUPS is not reachable: ' . htmlspecialchars($status['message'] ?? 'unknown error', ENT_QUOTES, 'UTF-8'));
}
if (empty($status['queueReachable'])) {
    printer_bad('The configured printer queue is not available.');
}

if (!isset($_FILES['pdf_file']) || $_FILES['pdf_file']['error'] !== UPLOAD_ERR_OK) {
    printer_bad('PDF upload failed.');
}

if (!uploaded_file_is_pdf($_FILES['pdf_file']['tmp_name'])) {
    printer_bad('The uploaded file is not a valid PDF.');
}

$jobDir = printer_job_dir();
if (!is_dir($jobDir) && !mkdir($jobDir, 0770, true) && !is_dir($jobDir)) {
    printer_bad('Unable to create the print job directory.');
}

if (!is_writable($jobDir)) {
    printer_bad('The print job directory is not writable. Check the container volume permissions for data/print-jobs.');
}

$originalName = $_FILES['pdf_file']['name'] ?? 'document.pdf';
$safeName = preg_replace('/[^a-zA-Z0-9_.-]/', '_', strtolower($originalName));
if ($safeName === '' || $safeName === null) {
    $safeName = 'document.pdf';
}

$targetPath = rtrim($jobDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . uniqid('print_', true) . '_' . $safeName;

if (!@move_uploaded_file($_FILES['pdf_file']['tmp_name'], $targetPath)) {
    printer_bad('Failed to store the uploaded PDF.');
}

$tray = $_POST['tray'] ?? ($settings['printer_default_tray'] ?? 'main');
$duplex = $_POST['duplex'] ?? ($settings['printer_default_duplex'] ?? 'single');
$resolution = $_POST['resolution'] ?? ($settings['printer_default_resolution'] ?? '600dpi');
$density = (int) ($_POST['density'] ?? ($settings['printer_default_density'] ?? '5'));
$pages = trim((string) ($_POST['pages'] ?? ''));

if (
    !in_array($tray, ['main', 'mp'], true)
    || !in_array($duplex, ['single', 'double'], true)
    || !in_array($resolution, ['600dpi', '1200dpi'], true)
    || $density < 1
    || $density > 10
) {
    @unlink($targetPath);
    printer_bad('One or more printer options are invalid.');
}

if ($pages !== '' && preg_match('/^[0-9]+(?:-[0-9]+)?(?:,[0-9]+(?:-[0-9]+)?)*$/', $pages) !== 1) {
    @unlink($targetPath);
    printer_bad('Pages must use a format like 1-3,5.');
}

/*
 * Samsung ProXpress / Gutenprint PPD detected values:
 *
 * PageSize:
 *   A4
 *
 * InputSlot:
 *   Standard         = default / safest main source
 *   Manual           = manual feed
 *   MultiPurpose     = Tray 1
 *   Upper            = Tray 2
 *
 * Duplex:
 *   None
 *   DuplexNoTumble   = long edge
 *   DuplexTumble     = short edge
 *
 * Resolution:
 *   301x300dpi
 *   150dpi
 *   300dpi
 *   600dpi
 *
 * Important:
 * - Do not use InputSlot=Upper as "main"; that means Tray 2 and can leave the printer waiting.
 * - Do not use JCLResolution; this PPD exposes Resolution.
 * - Do not send Density; this PPD does not expose a Density option.
 */

$sides = $duplex === 'double' ? 'two-sided-long-edge' : 'one-sided';
$ppdDuplex = $duplex === 'double' ? 'DuplexNoTumble' : 'None';

$inputSlotMap = [
    'main' => 'Standard',
    'mp' => 'Manual',
];

$resolutionMap = [
    '600dpi' => '600dpi',
    '1200dpi' => '600dpi',
];

$inputSlot = $inputSlotMap[$tray];
$resolutionValue = $resolutionMap[$resolution];

$cupsSocket = trim((string) getenv('PRINTER_SOCKET_PATH'));
if ($cupsSocket === '') {
    $cupsSocket = '/run/cups/cups.sock';
}

$command = [
    'lp',
    '-h', $cupsSocket,
    '-d', $queue,
    '-t', basename($safeName),

    '-o', 'PageSize=A4',
    '-o', 'media=A4',

    '-o', 'sides=' . $sides,
    '-o', 'Duplex=' . $ppdDuplex,

    '-o', 'InputSlot=' . $inputSlot,
    '-o', 'Resolution=' . $resolutionValue,

    '-o', 'number-up=1',
];

if ($pages !== '') {
    $command[] = '-o';
    $command[] = 'page-ranges=' . $pages;
}

$command[] = $targetPath;

$result = run_printer_command($command, $settings);

@unlink($targetPath);

if ($result['exitCode'] !== 0) {
    activity_log_event($conn, 'PRINTER', 'printer', 'Print submission failed', [
        'queue' => $queue,
        'file' => $originalName,
        'exitCode' => $result['exitCode'],
        'stderr' => $result['stderr'],
        'stdout' => $result['stdout'],
    ]);

    $detail = htmlspecialchars(
        $result['stderr'] ?: $result['stdout'] ?: 'Unknown print failure',
        ENT_QUOTES,
        'UTF-8'
    );

    printer_bad("Print submission failed.<br><small>$detail</small>");
}

$detail = htmlspecialchars(
    "Queue=$queue, Duplex=$ppdDuplex, Sides=$sides, InputSlot=$inputSlot, Resolution=$resolutionValue, Density=$density ignored by current PPD, Pages=" . ($pages ?: 'all'),
    ENT_QUOTES,
    'UTF-8'
);

activity_log_event($conn, 'PRINTER', 'printer', 'PDF job sent to printer', [
    'queue' => $queue,
    'file' => $originalName,
    'duplex' => $ppdDuplex,
    'inputSlot' => $inputSlot,
    'resolution' => $resolutionValue,
    'pages' => $pages ?: 'all',
]);

printer_ok("Job sent to the printer.<br><small>$detail</small>");
?>
