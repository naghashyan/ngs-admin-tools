<?php

/**
 * text function plugin for smarty
 */

namespace ngs\AdminTools\templater\plugins\functions;

class NgsTextareaFunctionSmartyPlugin extends AbstractFunctionSmartyPlugin
{

    /**
     * returns plugin name
     *
     * @return string
     */
    public function getPluginName(): string
    {
        return 'ngsTextarea';
    }


    /**
     * main function which will be called when plugin used in frontend
     * @param $params
     * @param $template
     * @return string
     * @throws \ngs\exceptions\DebugException
     * @throws \Exception
     */
    public function index($params, $template): string
    {
        $helpText = $this->getHelpText($params);
        $innerText = "";
        $classToFormItem = isset($params['class_form_item']) ? " " .$params['class_form_item'] : " ";
        $classToInputField = isset($params['class_input_field']) ? " " .$params['class_input_field'] : " ";
        $containerId = isset($params['id']) ? 'id="' . $this->escapeMarkupValue($params['id']) .'" ' : " ";

        $isTranslatable = ($this->isFieldTranslatable($params['name']));
        $translateInputs = "";
        if($isTranslatable){
            $paramsForTranslations = [
                'field_name' => $params['name'],
                'display_name' => $params['display_name'] ?? $this->getDisplayName($params['name']),
                'is_view_mode' => false
            ];
            $translateInputs = $this->getTranslateInputsForField('ngsTextarea', $paramsForTranslations);
        }

        $dto = $this->getDtoFromVariables();

        if(!$dto->hasReadAccess($params['name'])){
            return "";
        }

        $fieldGetter = 'get' . $this->underlinesToCamelCase($params['name']);
        if(($dto->getId() || $dto->getTempId())) {
            $innerText = $dto->$fieldGetter();
        }
        $templateParams = [
            'name' => $params['name'],
            'sage_sync' => isset($params['sync_with_sage']) && $params['sync_with_sage'],
            'h2_sync' => isset($params['sync_with_h2']) && $params['sync_with_h2'],
            'display_name' => isset($params['display_name']) ? $params['display_name'] : $this->getDisplayName($params['name']),
            'innerText' => $innerText,
            'helpText' => $helpText,
            'class_to_form_item' => $classToFormItem,
            'class_to_input_field' => $classToInputField,
            'container_id' => $containerId,
            'element_id' => $dto->getTableName() . '_' . $params['name'] . '_input',
            'isTranslatable' => $isTranslatable,
            'translations' => $translateInputs
        ];

        return $this->getFunctionTemplate($templateParams);
    }


    /**
     * this function should returns string which will be used in function plugin
     *
     * @param array $params
     * @return string
     */
    protected function getFunctionTemplate(array $params): string
    {
        $syncSage = $params['sage_sync'] ? '<i class="icon-sage-logo-svg syncable-field-icon"><div class="tooltip">Sage field</div></i>' : '';
        $syncSage .= $params['h2_sync'] ? '<i class="icon-master-icon master-field-icon"><div class="tooltip">Catalog master field</div></i>' : '';
        $originalLanguage = $params['isTranslatable']? ' language-id="original" ' : ' ';


        return '<div '.$params['container_id'].' class="form-item' .$this->escapeMarkupValue($params['class_to_form_item']) .'">
                    <div class="input-field date-box col s6' . $this->escapeMarkupValue($params['class_to_input_field']) . '">
                        
                        <label for="'. $this->escapeMarkupValue($params['element_id']) .'">'. $this->escapeMarkupValue($params['display_name']) . '</label>' . $syncSage . '
                            <textarea' . $originalLanguage . 'id="' . $this->escapeMarkupValue($params['element_id']) . '"
                               name="' . $this->escapeMarkupValue($params['name']) . '"
                               placeholder="' . $this->escapeMarkupValue($params['display_name']) . '">' . $this->escapeMarkupValue($params['innerText']) . '</textarea>'
                            . $params['translations'] .
                    '</div>
                    <div class="icons-box">
                        ' .$params['helpText']. '
                    </div>
                </div>';
    }
}
