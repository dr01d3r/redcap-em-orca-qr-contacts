<?php
// Set the namespace defined in your config file
namespace ORCA\OrcaQrContacts;

// The next 2 lines should always be included and be the same in every module
use ExternalModules\AbstractExternalModule;
use ExternalModules\ExternalModules;

require_once 'traits/ModuleUtils.php';
require_once 'traits/REDCapUtils.php';
require_once 'traits/RequestHandlers.php';
require_once 'vendor/autoload.php';

/**
 * Class OrcaQrContacts
 * @package ORCA\OrcaQrContacts
 */
class OrcaQrContacts extends AbstractExternalModule {
    use ModuleUtils;
    use REDCapUtils;
    use RequestHandlers;
}