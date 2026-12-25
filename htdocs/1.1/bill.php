<?php

declare(strict_types=1);

// Create Bill JSON
// PURPOSE: Accepts a year and bill number and emits JSON specs for that bill.
// NOTES: Not intended for browser viewing; JSON only.
// TODO: Add identical bills list and full status history.

// Includes
require_once $_SERVER['DOCUMENT_ROOT'] . '/includes/settings.inc.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/includes/functions.inc.php';
require_once __DIR__ . '/functions.inc.php';

header('Content-type: application/json');

// Connect to the database.
$db = api_db();

// Localize variables.
$year = filter_input(INPUT_GET, 'year', FILTER_VALIDATE_REGEXP, [
    'options' => ['regexp' => '/^\d{4}$/']
]);
$bill = filter_input(INPUT_GET, 'bill', FILTER_VALIDATE_REGEXP, [
    'options' => ['regexp' => '/^[hsrbj]{1,3}\d{1,4}$/']
]);
if ($year === false || $bill === false || $year === null || $bill === null) {
    api_json_error(400, 'Invalid bill', 'Parameters year and bill must be provided.');
}

// Everything but the bill's changes to the law comes from Bill2::record(), in the includes that are copied
// from richmondsunlight.com, whose bill pages use it, too. So a field added there is published here.
$record = Bill2::record($year, $bill);
if ($record === null) {
    api_json_error(404, 'Bill not found', 'No bill found for ' . $bill . ' in ' . $year . '.');
}

// Get a list of changes.
$bill2 = new Bill2();
$bill2->text = $record['full_text'];
$changes = $bill2->list_changes();
if ($changes !== false) {
    $record['changes'] = $changes;
}

api_json_success($record);
