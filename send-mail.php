<?php
// Emails appointment and contact form submissions to the hospital.
// Change these two addresses if needed. FROM must be a mailbox on this domain
// (create it in MilesWeb cPanel > Email Accounts) or mail may be rejected as spam.
$TO   = 'book@suryahospitalhyd.com';
$FROM = 'no-reply@suryahospitalhyd.com';

function back($ok) {
    $page = 'index.html';
    $ref  = $_SERVER['HTTP_REFERER'] ?? '';
    if ($ref && parse_url($ref, PHP_URL_HOST) === $_SERVER['HTTP_HOST']) {
        $path = basename(parse_url($ref, PHP_URL_PATH) ?: '');
        if (preg_match('/^[a-z0-9-]+\.html$/i', $path)) $page = $path;
    }
    header('Location: ' . $page . '?sent=' . ($ok ? '1' : '0'));
    exit;
}

function field($key, $max = 200) {
    $v = trim((string)($_POST[$key] ?? ''));
    $v = str_replace(["\r", "\n"], ' ', $v);
    return mb_substr($v, 0, $max);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') back(false);
if (!empty($_POST['website'])) back(true); // honeypot: bots fill the hidden field

$name  = field('name', 100);
$phone = field('phone', 20);
$email = field('email', 150);
if ($name === '' || !preg_match('/^[0-9+\-\s()]{7,20}$/', $phone)) back(false);
if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) $email = '';

$kind = field('form_type', 20) === 'contact' ? 'Contact Enquiry' : 'Appointment Request';
$rows = [
    'Name'       => $name,
    'Phone'      => $phone,
    'Email'      => $email,
    'Department' => field('department'),
    'Doctor'     => field('doctor'),
    'Date'       => field('date', 20),
    'Time Slot'  => field('time', 50),
];
$body = "New $kind from the website\n\n";
foreach ($rows as $label => $value) {
    if ($value !== '') $body .= str_pad($label . ':', 13) . $value . "\n";
}
$message = trim(mb_substr((string)($_POST['message'] ?? ''), 0, 2000));
if ($message !== '') $body .= "\nMessage:\n$message\n";

$headers  = "From: Surya Hospital Website <$FROM>\r\n";
if ($email !== '') $headers .= "Reply-To: $email\r\n";
$headers .= "Content-Type: text/plain; charset=UTF-8\r\n";

$ok = mail($TO, "$kind - $name", $body, $headers, "-f$FROM");
back($ok);
