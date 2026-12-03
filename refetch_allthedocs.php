<?php

    // 1. get csv
    // 2. replace links.csv
    // 3. if /backups/links.csv is older than 24 hours, replace that file
    $allthedocs_readonly_sheet_csv_url = "https://docs.google.com/spreadsheets/d/e/2PACX-1vTHWNaPPmlZsXwsyFRxl8zlw9Hd0har2_EJ5OwK5D13epy_T1TJ2ZQr8zjoiFgWi2oJAQxwREBAMZ0t/pub?gid=1972701881&single=true&output=csv";

    $tmp = __DIR__ . '/links.csv.tmp';
    $fp = fopen($tmp, 'wb');
    $ch = curl_init($allthedocs_readonly_sheet_csv_url);
    curl_setopt_array($ch, [CURLOPT_FILE => $fp, CURLOPT_FOLLOWLOCATION => true, CURLOPT_TIMEOUT => 5]);
    $ok = curl_exec($ch);

    if ($ok === false) {
        $timed_out = curl_errno($ch) === CURLE_OPERATION_TIMEDOUT;
        curl_close($ch);
        fclose($fp);
        @unlink($tmp);
        if ($timed_out) {
            // emit message back to google sheets
            http_response_code(408); // timeout
            exit;
        }

        http_response_code(502);
        exit;
    }

    curl_close($ch);
    fclose($fp);
    rename($tmp, __DIR__ . '/links.csv');

    http_response_code(200);

    $backup_file = "backup_from_yesterday/links.csv";
    $last_modified = file_exists($backup_file) ? filemtime($backup_file) : 0;
    $file_age_seconds = time() - $last_modified;
    // 24 hours
    if ($file_age_seconds > 3600 * 24) {
        copy(__DIR__ . '/links.csv', $backup_file);
    }

?>