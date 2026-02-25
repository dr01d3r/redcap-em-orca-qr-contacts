<?php
/** @var \ORCA\OrcaQrContacts\OrcaQrContacts $this */

namespace ORCA\OrcaQrContacts;

use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Label\Label;
use Endroid\QrCode\Logo\Logo;
use Endroid\QrCode\RoundBlockSizeMode;
use Endroid\QrCode\Writer\PngWriter;
use setasign\Fpdi\Fpdi;
use Exception;

enum QrCodeReturnType: string
{
    case FilePath = "filepath";
    case DataUri = "datauri";
}

trait ModuleUtils
{
    private $_module_config = null;
    private $_default_config = [
        "label_template" => null,
        "date_field" => null,
        "attrs" => [
            "fn"    => [ "enabled" => true, "field" => null, ],
            "org"   => [ "enabled" => false, "field" => null, ],
            "title" => [ "enabled" => false, "field" => null, ],
            "tel1"   => [ "enabled" => false, "field" => null, ],
            "tel2"   => [ "enabled" => false, "field" => null, ],
            "tel3"   => [ "enabled" => false, "field" => null, ],
            "email1" => [ "enabled" => false, "field" => null, ],
            "email2" => [ "enabled" => false, "field" => null, ],
            "url1"   => [ "enabled" => false, "field" => null, ],
            "url2"   => [ "enabled" => false, "field" => null, ],
        ],
    ];

    private $_attr_metadata = [
        "fn"     => [ "required" => true,  "format" => "FN:%s",                  "label" => "Full Name" ],
        "org"    => [ "required" => false, "format" => "ORG:%s",                 "label" => "Organization" ],
        "title"  => [ "required" => false, "format" => "TITLE:%s",               "label" => "Job Title" ],
        "tel1"   => [ "required" => false, "format" => "TEL;WORK,VOICE:%s",      "label" => "Phone Number (Work)" ],
        "tel2"   => [ "required" => false, "format" => "TEL;CELL,VOICE:%s",      "label" => "Phone Number (Mobile)" ],
        "tel3"   => [ "required" => false, "format" => "TEL;HOME,VOICE:%s",      "label" => "Phone Number (Home)" ],
        "email1" => [ "required" => false, "format" => "EMAIL;INTERNET,WORK:%s", "label" => "Email Address (Work)" ],
        "email2" => [ "required" => false, "format" => "EMAIL;INTERNET,HOME:%s", "label" => "Email Address (Home)" ],
        "url1"   => [ "required" => false, "format" => "URL;WORK:%s",            "label" => "Website URL (1/Work)" ],
        "url2"   => [ "required" => false, "format" => "URL;HOME:%s",            "label" => "Website URL (2/Home)" ],
    ];

    private $_date_validation_types = [
        "date"                 => "Y-m-d",
        "date_ymd"             => "Y-m-d",
        "date_mdy"             => "Y-m-d",
        "date_dmy"             => "Y-m-d",
        "datetime"             => "Y-m-d H:i",
        "datetime_ymd"         => "Y-m-d H:i",
        "datetime_mdy"         => "Y-m-d H:i",
        "datetime_dmy"         => "Y-m-d H:i",
        "datetime_seconds"     => "Y-m-d H:i:s",
        "datetime_seconds_ymd" => "Y-m-d H:i:s",
        "datetime_seconds_mdy" => "Y-m-d H:i:s",
        "datetime_seconds_dmy" => "Y-m-d H:i:s",
    ];

    function getModuleConfig($project_id) {
        if ($this->_module_config === null) {
            $this->_module_config = json_decode($this->getProjectSetting("module-config", $project_id) ?? "{}", true);
            if (empty($this->_module_config)) {
                $this->_module_config = $this->_default_config;
            }
        }
        return $this->_module_config;
    }

    function handleInitializeDashboard($project_id)
    {
        $proj = new \Project($project_id);
        $module_config = $this->getModuleConfig($project_id);
        $fields = [];
        $date_fields = [];
        foreach ($proj->metadata as $field_name => $f) {
            // ignore fields we don't care about
            if ($proj->isFormStatus($field_name)
                || $field_name === $proj->table_pk
                || !in_array($f["element_type"], [
                    "text",
                    "calc",
                    "select",
                    "radio",
                    "sql"
                ])) continue;

            // split date fields into their own list
            if ($f["element_type"] === "text" && isset($this->_date_validation_types[$f["element_validation_type"]])) {
                $date_fields[] = [
                    "field_name" => $f["field_name"],
                    "element_label" => $this->truncate($f["element_label"] ?? "[{$f["field_name"]}]"),
                    "element_type" => $f["element_type"],
                ];
            } else {
                $fields[] = [
                    "field_name" => $f["field_name"],
                    "element_label" => $this->truncate($f["element_label"] ?? "[{$f["field_name"]}]"),
                    "element_type" => $f["element_type"],
                ];
            }
        }
        return [
            "attributes" => $this->_attr_metadata,
            "templates" => [
                "avery-8160" => "Avery 1\"x2 5/8\" (#8160)",
                "avery-82822" => "Avery 2\"x3\" (#82822)",
                "R011_SI-LABEL-LS-0302" => "Spartan Industrial 2\"x3\""
            ],
            "config" => $module_config,
            "fields" => $fields,
            "date_fields" => $date_fields
        ];
    }

    function handleSaveModuleConfig($project_id, $payload): array
    {
        $response = [
            "errors" => []
        ];
        try {
            // save the entire payload
            $this->setProjectSetting("module-config", json_encode($payload), $project_id);
        } catch (Exception $ex) {
            $response["errors"][] = $ex->getMessage();
        }
        // return the response
        return $response;
    }

    /**
     * @throws Exception
     */
    function handleDoTest($payload): string
    {
        return $this->makeQrCode(
            data: $this->makeCardString($payload["data"], $payload["attrs"]),
            useLogo: true,
            labelText: $payload["data"][$payload["attrs"]["fn"]["field"]],
            size: 500,
            logoSize: 150,
            returnType: QrCodeReturnType::DataUri
        );
    }

    /**
     * @throws Exception
     */
    function handleDoRun($project_id, $mode, $bypass = false)
    {
        $proj = new \Project($project_id);
        $module_config = $this->getModuleConfig($project_id);
        if ($mode === "image") {
            return $this->getQRCodes($project_id, useLogo: true, useLabel: true, returnType: QrCodeReturnType::DataUri);
        } else if ($mode === "file") {
            $template = $module_config['label_template'];
            if (in_array($template, [
                'avery-8160',
                'avery-82822',
                'R011_SI-LABEL-LS-0302'
            ])) {
                $qr_codes = $this->getQRCodes($project_id, useLogo: true, useLabel: true, bypass: $bypass);
                if (!empty($qr_codes) && count($qr_codes) > 0) {
                    if ($this->saveQrCodesToPDF(array_values($qr_codes), $template, true)) {
                        // update
                        if (!empty($module_config["date_field"])) {
                            $date_field = $module_config["date_field"];
                            $date_field_validation = $proj->metadata[$date_field]["element_validation_type"];
                            $timestamp = date($this->_date_validation_types[$date_field_validation], strtotime("now"));
                            $save_data = array_fill_keys(array_keys($qr_codes), [
                                $proj->firstEventId => [
                                    $date_field => $timestamp
                                ]
                            ]);
                            $save_result = \REDCap::saveData([
                                "project_id" => $project_id,
                                "dataFormat" => "array",
                                "data" => $save_data
                            ]);
                            if (!empty($save_result["errors"])) {
                                $this->log(json_encode($save_result));
                            }
                        }
                    }
                } else {
                    echo "NOTHING TO PROCESS";
                }
            } else {
                throw new Exception("Invalid or missing Label Template!  A template must be selected in the module configuration before labels can be generated and downloaded.");
            }
        }
    }

    // inches to points
    function pt($in)
    {
        return $in * 72;
    }

    function makeCardString($data, $config): string
    {
        // needs to be dynamic based on enabled attributes
        $lines = [];
        foreach ($config as $ck => $cv) {
            if (!$cv["enabled"]) continue;
            if (empty($cv["field"])) continue;
            if (empty($data[$cv["field"]])) continue;
            $lines[] = sprintf($this->_attr_metadata[$ck]["format"], $data[$cv["field"]]);
        }
        return implode("\r\n", [
            "BEGIN:VCARD",
            "VERSION:3.0",
            ...$lines,
            "END:VCARD"
        ]);
    }

    function getLogoPath()
    {
        return $this->getModulePath() . 'assets/r-only-logo-high-res-copy.png';
    }

    /**
     * @throws Exception
     */
    function getQRCodes($project_id, $useLogo = false, $useLabel = false, QrCodeReturnType $returnType = QrCodeReturnType::FilePath, $bypass = false)
    {
        $proj = new \Project($project_id);

        // need to pull module config
        $module_config = $this->getModuleConfig($project_id);

        $fields = [];
        // get the attrs that are enabled with selected fields
        foreach ($module_config["attrs"] as $fn => $fv) {
            if ($fv["enabled"] === true && !empty($fv["field"])) {
                $fields[] = $fv["field"];
            }
        }
        $filterLogic = null;
        if (!empty($module_config["date_field"]) && !$bypass) {
            $filterLogic = "[{$module_config["date_field"]}] = ''";
        }
        $data = \REDCap::getData([
            "project_id" => $project_id,
            "fields" => [
                $proj->table_pk,
                ...$fields
            ],
            "filterLogic" => $filterLogic
        ]);
        $output = [];
        foreach ($data as $record_id => $record) {
            $record_data = $record[$proj->firstEventId];
            // replace raw values with display values for select/radio
            foreach ($record_data as $fn => $fd) {
                if (!in_array($proj->metadata[$fn]["element_type"], [ "select", "radio" ])) continue;
                $record_data[$fn] = $this->getDictionaryValuesFor($fn)[$fd];
            }

            $vcard = $this->makeCardString($record_data, $module_config["attrs"]);
            $output[$record_data[$proj->table_pk]] = [
                "data" => $vcard,
                "qr" => $this->makeQrCode(
                    data: $vcard,
                    useLogo: $useLogo,
                    labelText: ($useLabel ? $record_data[$module_config["attrs"]["fn"]["field"]] : null),
                    returnType: $returnType
                )
            ];
        }
        ksort($output);
        return $output;
    }

    /**
     * @throws Exception
     */
    function makeQrCode($data, $useLogo = false, $labelText = null, $size = 300, $logoSize = 80,
                        QrCodeReturnType $returnType = QrCodeReturnType::FilePath): string
    {
        $logo = null;
        $label = null;
        $temp_path = $this->generateTempFileName(5) . ".png";
        // generate QR code
        $writer = new PngWriter();
        // create QR code
        $qrCode = new QrCode(
            data: $data,
            encoding: new Encoding('UTF-8'),
            errorCorrectionLevel: ErrorCorrectionLevel::High,
            size: $size,
            margin: 10,
            roundBlockSizeMode: RoundBlockSizeMode::Margin
        );
        if ($useLogo) {
            // create generic logo
            $logo = new Logo(
                path: $this->getLogoPath(),
                resizeToWidth: $logoSize,
                resizeToHeight: $logoSize,
                punchoutBackground: true
            );
        }
        if (!empty($labelText)) {
            // create generic label
            $label = new Label(
                text: $labelText
            );
        }

        // render the result
        $result = $writer->write($qrCode, $logo, $label);
        if ($returnType === QrCodeReturnType::FilePath) {
            // save to file and return the filepath
            $result->saveToFile($temp_path);
            return $temp_path;
        } else if ($returnType === QrCodeReturnType::DataUri) {
            return $result->getDataUri();
        } else {
            throw new Exception("Invalid QcCodeReturnType");
        }
    }

    function addPageToPDF($pdf, $template_path): void
    {
        $pdf->AddPage('P', [
            612,
            792
        ]);
        $pdf->setSourceFile($template_path);
        $tpl = $pdf->importPage(1);
        // width & height must be aligned with the page otherwise content will not align with labels!
        $pdf->useTemplate($tpl, 0, 0, 612, 792);
    }

    /**
     * @throws Exception
     */
    function saveQrCodesToPDF($qr_codes, $template, $download = true)
    {
        // FPDI to import PDF and add QR codes
        $pdf = new Fpdi();

        $template_path = $this->getModulePath() . "assets/{$template}.pdf";

        // Constants for layout
        $cols = 0;
        $rows = 0;
        $labelHeight = 0;
        $labelWidth = 0;
        $leftMargin = 0;
        $topMargin = 0;
        $hPitch = 0;
        $vPitch = 0;
        $qrWidth = 0;
        $qrHeight = 0;

        switch ($template) {
            case 'avery-8160':
                $cols = 3;
                $rows = 10;
                $labelHeight = $this->pt(1);
                $labelWidth = $this->pt(2.625);
                $leftMargin = $this->pt(0.1875);
                $topMargin = $this->pt(0.5);
                $hPitch = $this->pt(2.75);
                $vPitch = $this->pt(1);
                $qrWidth = $this->pt(0.9);
                $qrHeight = $this->pt(0.9);
                break;
            case 'avery-82822':
                $cols = 2;
                $rows = 4;
                $labelHeight = $this->pt(2);
                $labelWidth = $this->pt(3);
                $leftMargin = $this->pt(0.85);
                $topMargin = $this->pt(1.31);
                $hPitch = $this->pt(3.875);
                $vPitch = $this->pt(2.125);
                $qrWidth = $this->pt(1.8);
                $qrHeight = $this->pt(1.8);
                break;
            case 'R011_SI-LABEL-LS-0302':
                $cols = 2;
                $rows = 5;
                $labelHeight = $this->pt(2);
                $labelWidth = $this->pt(3);
                $leftMargin = $this->pt(1.25);
                $topMargin = $this->pt(0.25);
                $hPitch = $this->pt(3.125);
                $vPitch = $this->pt(2.125);
                $qrWidth = $this->pt(1.8);
                $qrHeight = $this->pt(1.8);
                break;
        }

        $cxOffset = (floor($labelWidth / 2) - floor($qrWidth / 2));
        $cyOffset = (floor($labelHeight / 2) - floor($qrHeight / 2));

        $i = 0;
        while (count($qr_codes) > 0) {
            $pos = $i % ($rows * $cols);
            $qr = array_shift($qr_codes);
            if ($i % ($rows * $cols) === 0) {
                $this->addPageToPDF($pdf, $template_path);
            }

            $col = $pos % $cols;
            $row = floor($pos / $cols);
            $x = $leftMargin + ($col * $hPitch);
            $y = $topMargin + ($row * $vPitch);

            $cx = $x + $cxOffset;
            $cy = $y + $cyOffset;

            $pdf->Image($qr["qr"], $cx, $cy, $qrWidth, $qrHeight);
            $i++;
        }

        if ($download === true) {
            $pdf->Output('D', 'Orca QR Contact Labels.pdf');
        } else {
            $pdf_path = $this->generateTempFileName(30) . ".pdf";
            $pdf->Output('F', $pdf_path);
            return $pdf_path;
        }
        return true;
    }
}