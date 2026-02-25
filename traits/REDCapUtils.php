<?php
/** @var \ORCA\OrcaQrContacts\OrcaQrContacts $this */

namespace ORCA\OrcaQrContacts;

trait REDCapUtils {

    private $timers = [];
    private $_dataDictionary = [];

    public function addTime($key = null) {
        if ($key == null) {
            $key = "STEP " . count($this->timers);
        }
        $this->timers[] = [
            "label" => $key,
            "value" => microtime(true)
        ];
    }

    public function outputTimerInfo($showAll = false) {
        $initTime = null;
        $preTime = null;
        $curTime = null;
        foreach ($this->timers as $index => $timeInfo) {
            $curTime = $timeInfo;
            if ($preTime == null) {
                $initTime = $timeInfo;
            } else {
                $calcTime = round($curTime["value"] - $preTime["value"], 4);
                if ($showAll) {
                    echo "<p><i>{$timeInfo["label"]}: {$calcTime}</i></p>";
                }
            }
            $preTime = $curTime;
        }
        $calcTime = round($curTime["value"] - $initTime["value"], 4);
        echo "<p><i>Total Processing Time: {$calcTime} seconds</i></p>";
    }

    public function comma_delim_to_key_value_array($value) {
        $arr = explode(', ', trim($value));
        $sliced = array_slice($arr, 1, count($arr) - 1, true);
        return array($arr[0] => implode(', ', $sliced));
    }

    public function array_flatten($array) {
        $return = array();
        foreach ($array as $key => $value) {
            if (is_array($value)) {
                $return = $return + $this->array_flatten($value);
            } else {
                $return[$key] = $value;
            }
        }
        return $return;
    }

    public function flatten_type_values($value) {
        $split = explode('|', $value);
        $mapped = array_map(function ($value) {
            return $this->comma_delim_to_key_value_array($value);
        }, $split);
        return $this->array_flatten($mapped);
    }

    public function getDataDictionary($format = 'array') {
        if (!array_key_exists($format, $this->_dataDictionary)) {
            $this->_dataDictionary[$format] = \REDCap::getDataDictionary($format);
        }
        return $this->_dataDictionary[$format];
    }

    public function getDictionaryValuesFor($key) {
        // TODO consider using $this->getChoiceLabels()
        return $this->flatten_type_values($this->getDataDictionary()[$key]['select_choices_or_calculations']);
    }

    /**
     * Truncate text to a specified limit.  The ellipsis '...' length is factored into the limit.
     * @param $value mixed can be string or array. If array, all values will be truncated if needed
     * @param $limit int the total maximum length for the text
     * @return mixed the value after truncation
     */
    public function truncate($value, $limit = 60) {
        if (is_array($value)) {
            foreach ($value as $k => $v) {
                $value[$k] = $this->truncate($v);
            }
        } else {
            // account for rich text editor or multi-line labels
            $v = preg_split("/\r\n|\n|<br>|<br \/>/", strip_tags($value, '<br>'));
            $value = $v[0];
            if (strlen($value) > ($limit - 3)) {
                $value = substr($value, 0, ($limit - 3)) . "...";
            }
        }
        return $value;
    }

    public function preout($content): void
    {
        if (is_array($content) || is_object($content)) {
            echo "<pre>" . print_r($content, true) . "</pre>";
        } else {
            echo "<pre>$content</pre>";
        }
    }

    /**
     * Outputs the module directory folder name into the page footer, for easy reference.
     * @return void
     */
    public function outputModuleVersionJS(): void
    {
        $module_info = $this->getModuleName() . " (" . $this->VERSION . ")";
        echo "<script>$(function() { $('div#south table tr:first td:last, #footer').prepend('<span>$module_info</span>&nbsp;|&nbsp;'); });</script>";
    }

    public function generateTempFileName($timestampXmin=0): string
    {
        $xMinFromNow = date("YmdHis", mktime(date("H"),date("i")+$timestampXmin,date("s"),date("m"),date("d"),date("Y")));
        return APP_PATH_TEMP . $xMinFromNow . "_" . substr(sha1(rand()), 0, 10);
    }
}