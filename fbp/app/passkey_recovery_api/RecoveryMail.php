<?php
require_once __DIR__.'/../passkey/PasskeyRecoveryMail.php';
/** Compatibility entry; recovery belongs to the framework passkey module. */
final class RecoveryMail extends PasskeyRecoveryMail {}
