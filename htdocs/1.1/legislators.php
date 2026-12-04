<?php

declare(strict_types=1);

// Legislators listing JSON
// PURPOSE: Emits JSON with legislator basics; optional year filters incumbents.
require_once $_SERVER['DOCUMENT_ROOT'] . '/includes/settings.inc.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/includes/functions.inc.php';
require_once __DIR__ . '/functions.inc.php';

header('Content-type: application/json');

$db = api_db();

$year = filter_input(INPUT_GET, 'year', FILTER_VALIDATE_REGEXP, [
    'options' => ['regexp' => '/^\d{4}$/']
]);
if ($year === false) {
    api_json_error(400, 'Invalid year', 'Parameter year must be a 4-digit year if provided.');
}

// Each legislator's term: the one they were serving on January 1 of that year, if a year is given
// (and only those who were serving then), or else their current term, or their latest.
$date = $year === null ? 'CURDATE()' : '"' . $year . '-01-01"';
$sql = 'SELECT people.id, people.shortname, people.name,
		terms.name_formatted, terms.place, terms.chamber,
		terms.party, terms.date_started, terms.date_ended,
		districts.number AS district
		FROM people' . Legislator::termJoin('people.id', $date) . '
		LEFT JOIN districts
			ON terms.district_id=districts.id
		WHERE terms.id IS NOT NULL ';
if ($year !== null) {
    $sql .= 'AND terms.date_started <= ' . $date . '
        AND (terms.date_ended >= ' . $date . ' OR terms.date_ended IS NULL) ';
}
$sql .= 'ORDER BY people.name COLLATE utf16_unicode_ci ASC';

$result = mysqli_query($db, $sql);
if ($result !== false && mysqli_num_rows($result) > 0) {
    $legislators = [];

    while ($legislator = mysqli_fetch_array($result, MYSQLI_ASSOC)) {
        $legislator = array_map('api_stripslashes', $legislator);

        if ($legislator['date_started'] == '0000-00-00') {
            unset($legislator['date_started']);
        }
        if ($legislator['date_ended'] == '0000-00-00') {
            unset($legislator['date_ended']);
        }

        $legislator['site_url'] = 'https://www.richmondsunlight.com/legislator/'
            . $legislator['shortname'] . '/';

        $legislator['id'] = $legislator['shortname'];
        unset($legislator['shortname']);

        $legislator['district'] = (string) $legislator['district'];
        $legislator['chamber'] = strtolower($legislator['chamber']);
        $legislator['party'] = strtoupper($legislator['party']);

        $legislators[] = $legislator;
    }

    api_json_success($legislators);
}

api_json_error(404, 'No Legislators Found', 'Richmond Sunlight has no record of any legislators.');
