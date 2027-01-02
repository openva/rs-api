<?php

declare(strict_types=1);

// Legislator detail JSON
// PURPOSE: Accepts a legislator shortname and emits basic specs for that legislator.

// Includes
require_once $_SERVER['DOCUMENT_ROOT'] . '/includes/settings.inc.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/includes/functions.inc.php';
require_once __DIR__ . '/functions.inc.php';

header('Content-type: application/json');

// LOCALIZE VARIABLES
$shortname = filter_input(
    INPUT_GET,
    'shortname',
    FILTER_VALIDATE_REGEXP,
    ['options' => ['regexp' => '/^[a-z0-9-]{3,30}$/']]
);
if ($shortname === false || $shortname === null) {
    api_json_error(404, 'Invalid legislator ID', 'Shortname must be 3-30 lowercase letters, numbers, or dashes.');
}

// The legislator comes from Legislator::record(), in the includes that are copied from
// richmondsunlight.com, whose legislators' pages use it, too. So a field added there is published here.
$legislator = Legislator::record($shortname);
if ($legislator === null) {
    api_json_error(404, 'Legislator not found', 'No legislator found with ID ' . $shortname . '.');
}

// We publicly call the shortname the "ID," so swap them out.
$legislator['rs_id'] = $legislator['id'];
$legislator['id'] = $legislator['shortname'];

api_json_success($legislator);
