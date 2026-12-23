<?php

require(dirname(__FILE__, 3) . '/framework/loader.php');
header('Cache-Control: no-cache, no-store, must-revalidate');

$session = BeaconCommon::GetSession();
if (is_null($session)) {
	BeaconCommon::Redirect('/account/login/?return=' . urlencode($_SERVER['REQUEST_URI']));
	exit;
}

$callback = filter_var($_GET['callback'] ?? '', FILTER_VALIDATE_URL, FILTER_NULL_ON_FAILURE);
$expectedVerifier = $_GET['verifier'] ?? '';
if (empty($callback) || empty($expectedVerifier)) {
	echo 'Missing callback or verifier values.';
	exit;
}

$details = parse_url($callback);
$scheme = $details['scheme'] ?? '';
$host = $details['host'] ?? '';
if (empty($scheme) || empty($host)) {
	echo 'Callback is missing scheme or host';
	exit;
}
switch ($scheme) {
case 'https':
	$host = filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME);
	if ($host === false || strtolower($host) === 'localhost') {
		echo 'Host must be a fully qualified domain when using HTTPS';
		exit;
	}
	break;
case 'http':
	$host = filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_IPV6 | FILTER_FLAG_NO_RES_RANGE | FILTER_FLAG_NO_PRIV_RANGE);
	if ($host === false) {
		echo 'Host must be a public IPv4 or IPv6 address when using HTTP';
		exit;
	}
	break;
default:
	echo 'The URL scheme is not allowed';
	exit;
}

$curl = curl_init($callback);
curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
curl_setopt($curl, CURLOPT_TIMEOUT, 10);
curl_setopt($curl, CURLOPT_HTTPHEADER, [
	'Accept: application/json',
]);
$response = curl_exec($curl);
$status = curl_getinfo($curl, CURLINFO_HTTP_CODE);

if ($status !== 200) {
	http_response_code(500);
	echo 'Could not contact provider for setup details';
	exit;
}

$details = json_decode($response, true);
if (empty($details)) {
	echo 'Provider did not return JSON data';
	exit;
}

$secret = BeaconCommon::Base64URLDecode($details['secret'] ?? BeaconCommon::Base64UrlEncode(random_bytes(6)));
$computedVerifier = BeaconCommon::Base64UrlEncode(hash_hmac('sha256', $callback, $secret, true));
if ($computedVerifier !== $expectedVerifier) {
	echo 'Request failed verification<br>';
	echo '<a href="https://help.usebeacon.app/hostingapi/quicksetup.html">View the docs</a> for help';
	exit;
}

$tokenInfo = [
	'provider' => 'beaconhostingapi',
	'type' => 'Static',
	'accessToken' => $details['token'] ?? '',
	'providerSpecific' => [
		'tokenName' => $details['name'] ?? '',
		'endpoint' => $details['endpoint'] ?? '',
	],
];

$curl = curl_init('https://127.0.0.1:443/v4/user/tokens');
curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
curl_setopt($curl, CURLOPT_TIMEOUT, 10);
curl_setopt($curl, CURLOPT_HTTPHEADER, [
	'Accept: application/json',
	'Content-Type: application/json',
	'Authorization: Bearer ' . $session->AccessToken(),
	'Host: ' . BeaconCommon::APIDomain(),
]);
curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode($tokenInfo));
curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, 0);
curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, 0);
$response = curl_exec($curl);
$status = curl_getinfo($curl, CURLINFO_HTTP_CODE);

if ($status !== 200) {
	http_response_code($status);
	echo 'Could not save new service to account';
	exit;
}

header('Location: /account/#services');

?>
