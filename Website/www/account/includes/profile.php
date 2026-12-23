<?php

$database = BeaconCommon::Database();
$results = $database->Query('SELECT generate_username() AS username;');
$suggested_username = $results->Field('username');

?><div class="visual-group">
	<h3>Change Username</h3>
	<form id="change_username_form" action="" method="post">
		<div class="floating-label">
			<input type="text" class="text-field" id="username_field" placeholder="New Username">
			<label for="username_field">New Username</label>
		</div>
		<p><span class="smaller">How about <a href="#" id="suggested-username-link" class="username-suggestion" beacon-username="<?php echo htmlentities($suggested_username); ?>"><?php echo htmlentities($suggested_username); ?></a>? Or maybe <a href="#" id="new-suggestion-link">another suggestion</a>?</span></p>
		<p class="text-right"><input type="submit" id="username_action_button" value="Save Username" disabled></p>
	</form>
</div>
<div class="visual-group">
	<h3>Change Email Address</h3>
	<form id="change_email_form" action="" method="post">
		<div class="floating-label">
			<input type="text" class="text-field" id="email_field" placeholder="New Email">
			<label for="email_field">New Email</label>
		</div>
		<p class="text-right"><input type="submit" id="email_action_button" value="Save Email" disabled></p>
	</form>
</div>
<div class="visual-group">
	<h3>Delete Account</h3>
	<?php
	$bulletpoints = [
		'Your account will remain fully functional until deletion.',
		'Once the account is deleted, there is no possibility of recovery.',
		'Purchases remain associated to the account email address. A new account created with the same email address will have access to purchased licenses.',
		'As a reminder, Beacon does not store personally identifiable information. IP addresses are anonymized, and email addresses are hashed.',
	];

	if ($user->IsDeletePending()) {
		$deleteTime = new DateTime('@' . $user->ExpectedDelete());

		echo '<p>Your account is scheduled for deletion. The expected time of deletion is <time datetime="' . htmlentities($deleteTime->format('c')) . '">' . htmlentities($deleteTime->format('Y-m-d')) . ' at ' . htmlentities($deleteTime->format('H:i:s')) . ' UTC</time>.</p>' . PHP_EOL;
	} else {
		$bulletpoints = array_merge([
			'Your account will be scheduled for deletion during the daily cleanup process after a waiting period of no less than 20 days.',
			'You will be informed of your exact deletion time.',
		], $bulletpoints);
		echo '<p>You can close your Beacon account using the button below. Here&apos;s what will happen:</p>' . PHP_EOL;
	}

	echo '<ul>' . PHP_EOL;
	foreach ($bulletpoints as $bulletpoint) {
		echo '<li>' . htmlentities($bulletpoint) . '</li>' . PHP_EOL;
	}
	echo '</ul>' . PHP_EOL;

	echo '<p class="text-center">';
	if ($user->IsDeletePending()) {
		echo '<button id="account-delete-button" class="green" beacon-cancel="true">Cancel</button>';
	} else {
		echo '<button id="account-delete-button" class="red">Delete My Beacon Account</button>';
	}
	echo '</p>' . PHP_EOL;

	?>
</div>
