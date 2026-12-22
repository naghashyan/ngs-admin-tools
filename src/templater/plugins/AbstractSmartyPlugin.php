<?php
/**
 * NGS predefined templater class
 * handle smarty and json responses
 *
 * @author Levon Naghashyan <levon@naghashyan.com>
 * @site http://naghashyan.com
 * @package ngs.framework.templater
 * @version 4.0.0
 * @year 2010-2020
 *
 * This file is part of the NGS package.
 *
 * @copyright Naghashyan Solutions LLC
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace ngs\AdminTools\templater\plugins;


use ngs\AdminTools\managers\LanguageManager;
use ngs\AdminTools\dal\dto\AbstractCmsDto;
use ngs\AdminTools\managers\TranslationManager;
use ngs\AdminTools\templater\NgsSmartyTemplater;
use ngs\AdminTools\util\StringUtil;

abstract class AbstractSmartyPlugin
{
    private NgsSmartyTemplater $ngsSmartyTemplater;

    public final function __construct(NgsSmartyTemplater $ngsSmartyTemplater)
    {
        $this->ngsSmartyTemplater = $ngsSmartyTemplater;
    }

    /**
     * returns type of the plugin
     * @return string
     */
    abstract public function getType(): string;

    /**
     * returns plugin name
     *
     * @return string
     */
    abstract public function getPluginName(): string;


    /**
     * returns instance of ngs smarty templater
     *
     * @return null
     */
    protected function getSmartyTemplater(): NgsSmartyTemplater
    {
        return $this->ngsSmartyTemplater;
    }


    /**
     * add new variables to templater
     *
     * @param array $variables
     * @param string $pluginName
     */
    protected function addPluginVariables(array $variables, string $pluginName = '')
    {
        if (!$pluginName) {
            $pluginName = $this->getPluginName();
        }

        $this->getSmartyTemplater()->addPluginVariables($pluginName, $variables);
    }


    /**
     * update plugin variables in templater
     *
     * @param array $variables
     * @param string $pluginName
     *
     * @return bool
     */
    protected function updatePluginVariables(array $variables, string $pluginName = '')
    {
        if (!$pluginName) {
            $pluginName = $this->getPluginName();
        }
        return $this->getSmartyTemplater()->updatePluginVariables($pluginName, $variables);
    }


    /**
     * remove plugin variables from templater
     *
     * @param string $pluginName
     */
    protected function deletePluginVariables(string $pluginName = '')
    {
        if (!$pluginName) {
            $pluginName = $this->getPluginName();
        }
        $this->getSmartyTemplater()->deletePluginVariables($pluginName);
    }


    /**
     * returns plugin variables
     *
     * @param $pluginName
     * @return array
     */
    protected function getPluginVariables(string $pluginName = '')
    {
        if (!$pluginName) {
            $pluginName = $this->getPluginName();
        }
        return $this->getSmartyTemplater()->getPluginVariables($pluginName);
    }


    /**
     * returns all variables from templater
     *
     * @return array
     */
    protected function getVariables()
    {
        return $this->getSmartyTemplater()->getVariables();
    }


    /**
     * returns dto from variables
     *
     * @return AbstractCmsDto|null
     */
    protected function getDtoFromVariables()
    {
        $variables = $this->getVariables();
        return isset($variables['dto']) ? $variables['dto'] : null;
    }

    /**
     * all help texts of current dto
     * @return mixed|null
     */
    protected function getHelpTextsFromVariables()
    {
        $variables = $this->getVariables();
        return isset($variables['helpTexts']) ? $variables['helpTexts'] : null;
    }


    /**
     * all default values of current dto
     * @return mixed|null
     */
    protected function getAllDefaultValuesFromVariables()
    {
        $variables = $this->getVariables();
        return isset($variables['defaultValues']) ? $variables['defaultValues'] : null;
    }


    /**
     * returns underline separated text as camel case
     * TODO: need to be moved in stringUtil
     *
     * @param $string
     * @param bool $capitalizeFirstCharacter
     *
     * @param bool $divideWithSpaces
     * @return string|string[]
     */
    protected function underlinesToCamelCase($string, $capitalizeFirstCharacter = true, $divideWithSpaces = false)
    {
        return StringUtil::underlinesToCamelCase($string, $capitalizeFirstCharacter, $divideWithSpaces);
    }

    protected final function getDisplayName($name)
    {
        return ucwords(str_replace('_', ' ', $name));
    }


    /** Encode a plain value for HTML text or a quoted HTML attribute. */
    protected function escapeMarkupValue(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /** Render attributes with dynamic values. Inline event handlers belong in static templates. */
    protected function renderMarkupAttribute(string $name, mixed $value): string
    {
        if (!preg_match('/\A[A-Za-z_:][A-Za-z0-9_:.\-]*\z/', $name) || str_starts_with(strtolower($name), 'on')) {
            return '';
        }
        return ' ' . $name . '="' . $this->escapeMarkupValue($value) . '" ';
    }

    /** Render translated fields using the same names and hooks as the primary field. */
    protected function getTranslateInputsForField($ngsPluginType, $params)
    {
        if (!in_array($ngsPluginType, ['ngsText', 'ngsTextarea', 'ngsLongText'], true)) {
            return '';
        }

        $languages = LanguageManager::getInstance()->getLanguagesList();
        $translations = TranslationManager::getInstance()->getItemsAllTranslations($this->getDtoFromVariables());
        $field = $params['field_name'];
        $label = $params['display_name'] ?? $this->getDisplayName($field);
        $viewMode = $params['is_view_mode'] ?? false;
        $isText = $ngsPluginType === 'ngsText';
        $isRichText = $ngsPluginType === 'ngsLongText';

        $syncIcon = '';
        if (!empty($params['sync_icon_should_be'])) {
            $syncIcon .= '<i class="icon-sage-logo-svg syncable-field-icon"><div class="tooltip">Sage field</div></i>';
        }
        if (!empty($params['sync_h2_icon_should_be'])) {
            $syncIcon .= '<i class="icon-sage-logo-svg syncable-field-icon"><div class="tooltip">Catalog master field</div></i>';
        }

        $html = '';
        foreach ($languages as $languageId => $language) {
            $fields = json_decode($translations[$languageId]['value'] ?? '{}', true);
            $value = $this->escapeMarkupValue($fields[$field] ?? '');
            $languageAttribute = ' language-id="' . $this->escapeMarkupValue($languageId) . '"';
            $inputId = $field . '-' . strtolower($language['name']) . '-translate';
            $placeholder = $label . ' (' . $language['name'] . ')';
            $name = 'translations[' . $languageId . '][' . $field . ']';
            $attributes = ' id="' . $this->escapeMarkupValue($inputId) . '"'
                . ' name="' . $this->escapeMarkupValue($name) . '"'
                . ' placeholder="' . $this->escapeMarkupValue($placeholder) . '"';
            $translationClass = 'f_translatable-field is_hidden';

            if ($isRichText) {
                $html .= '<div' . $languageAttribute . ' class="' . $translationClass . '">'
                    . '<label>' . $this->escapeMarkupValue($label) . '</label>' . $syncIcon
                    . '<textarea class="f_tinymce"' . $attributes . '>' . $value . '</textarea></div>';
            } elseif ($viewMode) {
                $viewClass = $isText ? 'view-text' : 'view-textarea';
                $html .= '<span' . $languageAttribute . ' class="' . $viewClass . ' f_form-item-view-mode '
                    . $translationClass . '">' . $value . '</span>';
            } elseif ($isText) {
                $html .= '<input type="text"' . $languageAttribute . $attributes
                    . ' class="' . $translationClass . '" value="' . $value . '">';
            } else {
                $html .= '<textarea' . $languageAttribute . $attributes
                    . ' class="' . $translationClass . '">' . $value . '</textarea>';
            }
        }

        return $html;
    }
}
