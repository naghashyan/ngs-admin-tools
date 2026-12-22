<?php

/**
 *
 * @author Mikael Mkrtchyan
 * @site http://naghashyan.com
 * @mail mkael.mkrtchyan@naghashyan.com
 * @package ngs.AdminTools.templater
 * @version 1.0.0
 * @year 2020
 */

namespace ngs\AdminTools\templater;

class NgsCmsTemplater extends \ngs\templater\NgsTemplater {
    private ?NgsSmartyTemplater $smarty = null;

    public function __construct() {
        parent::__construct();
    }

    public function getCustomHeader() {
        $jsString = '';
        if (NGS()->getSessionManager()->getCustomerId()){
            $jsString .= 'NGS.setUserId(' . NGS()->getSessionManager()->getCustomerId() . ');';
        }
        if (isset(NGS()->getConfig()->APIs->firebase)){
            $jsString .= 'NGS.setFirebaseConfig("' . base64_encode(json_encode(NGS()->getConfig()->APIs->firebase)) . '");';
        }
        $flags = JSON_HEX_TAG | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR;
        $jsString .= 'NGS.setApiHost(' . json_encode((string) NGS()->get('IN_API_HOST'), $flags) . ');';
        $token = NGS()->getSessionManager()->getUserToken();
        if (is_string($token) && $token !== '') {
            $jsString .= 'NGS.setImToken(' . json_encode($token, $flags) . ');';
        }
        return $jsString;
    }


    public function getSmartyTemplater(): NgsSmartyTemplater {
        return $this->smarty ??= new NgsSmartyTemplater();
    }
}
