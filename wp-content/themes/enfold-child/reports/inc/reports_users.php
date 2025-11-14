<?php

/**
 * reports_users.php
 *
 * Access Controll for Users
 *
 *
 * @author fnsch
 * @version 0.1 2016-06-02
 * @since
 *
 *
 */

// Include allowed user ids
include_once ($_SERVER['DOCUMENT_ROOT'] . '/wp-content/themes/enfold-child/reports/inc/allowed_user_ids.php');

$current_user_id = get_current_user_id();

$_allowed_user = UserIdsGroups::$ReportingAllowedUserIds;

if ( empty( $current_user_id ) ) {
	header('Location: /');
	exit;
}


if ( !in_array($current_user_id, $_allowed_user)) {
	echo ('not logged in');
	header('Location: /');
	exit;
}

?>