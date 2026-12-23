<?php

header('Content-Type: application/json');
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');
http_response_code(500);

require(dirname(__FILE__, 4) . '/framework/loader.php');

use BeaconAPI\v4\{Application, Response, User};

$activeSession = BeaconCommon::GetSession();
if (is_null($activeSession)) {
	Response::NewJsonError('Unauthorized', ['code' => 'UNAUTHORIZED'], 401)->Flush();
	exit;
}
if ($activeSession->HasScope(Application::kScopeUsersCredentials) === false) {
	Response::NewJsonError('Forbidden', ['code' => 'FORBIDDEN'], 403)->Flush();;
	exit;
}

$user = $activeSession->User();

if ($user->IsDeletePending()) {
	$user->CancelDelete();
	$response = [
		'message' => 'Deletion cancelled',
	];
} else {
	$identityChallenge = $_POST['identityChallenge'] ?? '';

	if (BeaconCommon::VerifyIdentityChallenge($activeSession, $identityChallenge, 'deleteAccount') === false) {
		Response::NewJsonError('Identity not confirmed.', ['code' => 'INCORRECT_CHALLENGE'], 400)->Flush();
		exit;
	}

	$user->ScheduleDelete();
	$response = [
		'message' => 'Deletion scheduled',
		'after' => $user->DeleteAfter(),
		'expected' => $user->ExpectedDelete(),
	];
}

http_response_code(200);
echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
return;

?>
