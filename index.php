<?php
/** @var \ORCA\OrcaQrContacts\OrcaQrContacts $module */

$module->addTime();
$module->initializeJavascriptModuleObject();
$b = new \Browser();
$cmdKey = ( $b->getPlatform() == "Apple" ? "&#8984;" : "Ctrl" );
?>
    <div id="ORCA_QR_CONTACTS"></div>
    <script>
        const OrcaQrContacts = function() {
            return {
                jsmo: <?=$module->getJavascriptModuleObjectName()?>,
                cmdKey: '<?=$cmdKey?>'
            }
        };
    </script>
    <script type="module" src="<?=$module->getUrl('dist/index.js')?>"></script>
    <link rel="stylesheet" href="<?=$module->getUrl('dist/assets/index.css')?>">
<?php
$module->outputModuleVersionJS();