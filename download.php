<?php
/** @var \ORCA\OrcaQrContacts\OrcaQrContacts $module */
try {
    $module->handleDoRun($_GET["pid"], "file", isset($_GET["bypass"]));
} catch (\Exception $ex) {
    echo $ex->getMessage();
}