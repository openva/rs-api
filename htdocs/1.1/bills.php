<?php

declare(strict_types=1);

// Bills listing JSON
// PURPOSE: Accepts a year and emits JSON listing bills introduced that year.
// TODO: Cache the output.

// Includes
require_once $_SERVER['DOCUMENT_ROOT'] . '/includes/settings.inc.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/includes/functions.inc.php';
require_once __DIR__ . '/functions.inc.php';

header('Content-type: application/json');

// Connect
$db = api_db();

// Localize variables
$year = filter_input(
    INPUT_GET,
    'year',
    FILTER_VALIDATE_REGEXP,
    ['options' => ['regexp' => '/^\d{4}$/']]
);
if ($year === false || $year === null) {
    api_json_error(400, 'Invalid year', 'Parameter year must be a 4-digit year.');
}

$stmt = $db->prepare(
    'SELECT bills.number, bills.chamber, bills.date_introduced, bills.status, bills.outcome,
        bills.catch_line AS title, terms.name_formatted AS patron,
        people.shortname AS patron_id
        FROM bills
        LEFT JOIN people
            ON bills.chief_patron_id = people.id'
        . Legislator::termJoin('bills.chief_patron_id', 'bills.date_introduced', 'bills.chamber') . '
        LEFT JOIN sessions
            ON bills.session_id = sessions.id
        WHERE sessions.year = ?
        ORDER BY bills.chamber DESC,
        SUBSTRING(bills.number FROM 1 FOR 2) ASC,
        CAST(LPAD(SUBSTRING(bills.number FROM 3), 4, "0") AS unsigned) ASC'
);
if ($stmt === false) {
    api_json_error(500, 'Database error');
}

$stmt->bind_param('i', $year);
$result = $stmt->execute();
if ($result === false) {
    api_json_error(500, 'Database error');
}

$result = $stmt->get_result();
if ($result === false || $result->num_rows === 0) {
    api_json_error(404, 'No Bills Found', 'No bills for ' . $year);
}

$bills = [];

while ($bill = mysqli_fetch_array($result, MYSQLI_ASSOC)) {
    $bill = array_map('api_stripslashes', $bill);

    $bill['number'] = strtolower($bill['number']);
    $bill['chamber'] = strtolower($bill['chamber']);

    $patron = [
        'name' => $bill['patron'],
        'id' => $bill['patron_id'],
    ];

    unset($bill['patron'], $bill['patron_id']);
    $bill['patron'] = $patron;

    $bills[] = $bill;
}

// Send the JSON.
api_json_success($bills);
