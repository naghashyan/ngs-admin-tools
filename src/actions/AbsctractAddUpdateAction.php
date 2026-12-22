<?php
/**
 * General parent cms add update action.
 *
 *
 * @author Mikael Mkrtcyan
 * @site https://naghashyan.com
 * @mail mikael.mkrtchyan@naghashyan.com
 * @year 2010-2019
 * @package ngs.AdminTools.actions
 * @version 9.0.0
 *
 */

namespace ngs\AdminTools\actions;

use ngs\AdminTools\dal\dto\AbstractCmsDto;
use ngs\AdminTools\exceptions\NgsValidationException;
use ngs\AdminTools\managers\AbstractCmsManager;
use ngs\AdminTools\managers\MediasManager;
use ngs\AdminTools\managers\LogManager;
use ngs\AdminTools\managers\TranslationManager;
use ngs\AdminTools\util\ValidateUtil;
use ngs\exceptions\DebugException;
use ngs\exceptions\NgsErrorException;

abstract class AbsctractAddUpdateAction extends AbsctractCmsAction
{

    /**
     * return default action manager
     *
     * @return AbstractCmsManager
     */
    public abstract function getManager();

    /**
     * fields that should be set after save request
     *
     * @var array
     */
    private $addEditFieldsMethods = [];
    private $hasNotFilledRequiredFields = false;

    /**
     * sets addEditFieldMethods which are used to fill request data
     * @param array $visibleFieldsMethods
     */
    public function setAddEditFieldsMethods(array $visibleFieldsMethods): void
    {
        $this->addEditFieldsMethods = $visibleFieldsMethods;
    }

    /**
     * returns addEditFieldMethods which are used to fill request data
     * @return array
     */
    public function getAddEditFieldsMethods(): array
    {
        return $this->addEditFieldsMethods;
    }

    /**
     * by using mapArray sets addEditFieldMethods which are used to fill request data
     *
     *
     * @param string $type
     * @param AbstractCmsDto $cmsDto
     */
    public function initializeAddEditFieldsMethods(string $type, $cmsDto = null): void
    {
        if(!$cmsDto) {
            $cmsDto = $this->getManager()->createDto();
        }
        $visibleFieldsMethods = $cmsDto->getAddEditFieldsMethods($type);
        if (count($visibleFieldsMethods)) {
            $this->setAddEditFieldsMethods($visibleFieldsMethods);
        }
    }

    public function onServiceStart() {

    }

    /**
     * @param $params
     * @return mixed
     */
    public function beforeService(array $params): array
    {
        return $params;
    }

    public final function service()
    {
        $this->onServiceStart();
        $action = 'create';
        $userId = NGS()->getSessionManager()->getUser()->getId();
        $tableName = $this->getManager()->getMapper()->getTableName();

        try {
            $manager = $this->getManager();

            $itemDto = null;
            if ($this->args()->id) {
                $action = 'update';

                $currentItem = $manager->getItemById($this->args()->id);
                if($currentItem->getSystem()) {
                    throw new \Exception('cannot edit this item');
                }
                if($this->args()->updated_at && $currentItem->getUpdated() && $this->args()->updated_at != $currentItem->getUpdated() && !$this->args()->confirmed_to_udpate) {
                    throw new NgsErrorException('item updated, do you want to override', -1, ['overrideIssue' => true]);
                }

                $params = $this->getRequestParameters('edit', $currentItem);
                $params = $this->beforeService($params);
                $this->getLogger()->info('update action started', $params);
                $this->loggerActionStart($params, $this->args()->id);
                $itemDto = $manager->updateItem($this->args()->id, $params, false);
                if($manager->hasImage()){
                    $this->updateImagesTitles($itemDto);
                    $this->removeOldImages($itemDto);
                    if(!empty($_FILES)){
                        $this->addNewImages($manager, $itemDto);
                    }
                }

                if($manager->hasAttachedFile() && !empty($_FILES)){
                    $this->addAttachedFile($manager, $itemDto);
                }
                $manager->updateItemRelations($this->args(), $itemDto->getId());
            } else {
                $params = $this->getRequestParameters('add');
                $this->loggerActionStart($params);
                $params = $this->beforeService($params);
                $this->getLogger()->info('create action started', $params);
                $itemDto = $manager->createItem($params, false);
                if ($manager->hasImage() && !empty($_FILES)){
                    $this->addNewImages($manager, $itemDto);
                }
                if($manager->hasAttachedFile() && !empty($_FILES)){
                    $this->addAttachedFile($manager, $itemDto);
                }
                $manager->updateItemRelations($this->args(), $itemDto->getId());
            }

            if($manager->hasImage()) {
                $this->setMainImageFromOldImages($itemDto);
            }


            if($manager->hasTranslations()) {
                $translations = $this->args()->translations ? $this->args()->translations : [];
                $params['translations'] = $translations;
                $this->saveTranslations($itemDto, $translations);
            }



            $this->addParam('afterActionLoad', $this->getAfterActionLoad());
            $this->addParam('itemId', $itemDto->getId());

            $this->addParam('actionType', $action);
            $this->addParam('tableName', $tableName);

            $this->addPagingParameters();

            $this->afterService($itemDto);
            $this->loggerActionEnd($itemDto);
            $this->getLogger()->info('action finished');

            $logManager = LogManager::getInstance();
            $logManager->addLog($userId, $action, json_encode($params, JSON_UNESCAPED_UNICODE), $tableName, true, $itemDto->getId());
        }
        catch(\Exception $exp) {

            if(!isset($params)) {
                $params = $this->getParamsWithoutValidate($action);
            }

            if($manager->hasTranslations()) {
                $translations = $this->args()->translations ? $this->args()->translations : [];
                $params['translations'] = $translations;
            }

            $logManager = LogManager::getInstance();

            if($this->args()->id) {
                $id =  $this->args()->id;
            }else {
                $id = $itemDto ? $itemDto->getId() : null;
            }

            $logManager->addLog($userId, $action, json_encode($params, JSON_UNESCAPED_UNICODE), $tableName, false, $id, $exp->getMessage());

            $this->getLogger()->error('action failed ' . $exp->getMessage());
            $params = [];
            if($exp instanceof NgsErrorException) {
                $params = $exp->getParams();
            }
            throw new NgsErrorException("While " .$action.  " an item, was an error, this is the error text: \n" . $exp->getMessage(), -1, $params);
        }

    }



    /**
     * called after service function, gets in parameter deleted item DTO
     *
     * @param AbstractCmsDto $itemDto
     */
    public function afterService($itemDto): void
    {

    }

    protected function addPagingParameters()
    {
        $pageParams = [];
        if ($this->args()->pageParams && is_array($this->args()->pageParams)) {
            foreach ($this->args()->pageParams as $key => $pageParam) {
                if ($pageParam === 'null') {
                    continue;
                }
                $pageParams[$key] = $pageParam;
            }
        }
        $this->addParam('afterActionParams', $pageParams);
    }

    /**
     * returns load which will called after action
     * @return string
     */
    public function getAfterActionLoad(): ?string
    {
        return '';
    }

    /**
     * returns request parameters array formater as ['db_field_name' => value]
     *
     * @param string $type
     * @return array
     * @throws NgsErrorException
     * @throws NgsValidationException
     * @throws DebugException
     */
    public function getRequestParameters(string $type, $dto = null, ?array $requestData = null): array
    {
        $requestData = $this->getManager()->getRequestParameters($type, $this->getAdditionalValidators(), $dto, $this->args(), $requestData);
        $this->hasNotFilledRequiredFields = $requestData['hasNotFilledRequiredFields'];

        return $requestData['data'];
    }

    /**
     * returns additional validators for fields
     *
     * @return array
     */
    public function getAdditionalValidators() :array {
        return [];
    }


    /**
     * @return array
     */
    public function getAdditionalParams(): array
    {
        return [];
    }

    /**
     * @return mixed
     */
    protected function getHasNotFilledRequiredFields()
    {
        return $this->hasNotFilledRequiredFields;
    }


    /**
     * save dto translations
     *
     * @param $dto
     * @param array $translations
     * @return bool
     */
    private function saveTranslations($dto, array $translations) {
        if(!$translations) {
            return true;
        }

        $translationManager = TranslationManager::getInstance();
        return $translationManager->saveDtoTranslations($dto, $translations);
    }

    /**
     * this function is for getting params that was sent from ui just to log them to ngs_logs table
     * @return array
     */
    private function getParamsWithoutValidate($action) :array {
        $fields = $this->getManager()->createDto()->getAddEditFields($action);

        $res = [];

        foreach ($fields as $fieldName => $field) {
            if($field['action_type'] === 'password') {
                continue;
            }
            if($field['action_type'] === 'checkbox') {
                if(!$this->args()->$fieldName) {
                    $res[$fieldName] = 0;
                }else {
                    $res[$fieldName] = 1;
                }
            }else {
                if(is_string($this->args()->$fieldName)) {
                    $res[$fieldName] = trim($this->args()->$fieldName);
                }else {
                    $res[$fieldName] = $this->args()->$fieldName;
                }

                $res[$fieldName] = is_string($this->args()->$fieldName)? trim($this->args()->$fieldName) : $this->args()->$fieldName;
            }
        }

        return array_merge($res, $this->getAdditionalParams());
    }

    /**
     * @param $itemDto
     */
    private function updateImagesTitles($itemDto){
        $mediasManager = MediasManager::getInstance();
        $oldDescriptions = [];
        if(isset(NGS()->args()->imageDescriptionText)){
            foreach (NGS()->args()->imageDescriptionText as $index => $description){
                if(substr(NGS()->args()->imageDescriptionId[$index], 0, 3) === 'old'){
                    $oldDescriptions['text'][] = $description;
                    $oldDescriptions['id'][] = substr(NGS()->args()->imageDescriptionId[$index], 4);
                }
            }
            if(isset($oldDescriptions['text']) && $oldDescriptions['text']){
                foreach ($oldDescriptions['text'] as $index => $value){
                    $mediasManager->updateImageTitle(intval($oldDescriptions['id'][$index]), $value);
                }
            }

        }
    }


    /**
     *
     * @param $itemDto
     */
    private function removeOldImages($itemDto) {
        $mediasManager = MediasManager::getInstance();
        $images = $mediasManager->getMapper()->getItemImages($this->args()->id, $itemDto->getTableName());
        $imageIds = [];
        foreach ($images as $image){
            $imageIds[] = $image->getId();
        }
        $oldImages = array_map('intval', explode(',', $this->args()->oldImages));
        foreach ($imageIds as $image) {
            if(!in_array($image, $oldImages)){
                $mediasManager->removeMediaById($image);
            }
        }
    }


    /**
     * @param $manager
     * @param $itemDto
     */
    private function addNewImages($manager, $itemDto){
        $newDescriptions = [];
        if(isset(NGS()->args()->imageDescriptionText)){
            foreach (NGS()->args()->imageDescriptionText as $index => $description){
                if(substr(NGS()->args()->imageDescriptionId[$index], 0, 3) === 'new'){
                    $newDescriptions[] = $description;
                }
            }
        }
        $mediasManager = MediasManager::getInstance();
        foreach ($_FILES['image']['name'] ?? [] as $key => $name){
            $path = $_FILES['image']['tmp_name'][$key] ?? '';
            if (($_FILES['image']['error'][$key] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($path)) {
                continue;
            }
            $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            $image = @getimagesize($path);
            if (!$image || $mediasManager->getTypeByExtension($extension) !== 'image'
                || $image['mime'] !== (MediasManager::CONTENT_TYPES[$extension] ?? null)) {
                continue;
            }
            if(isset($newDescriptions[$key]) && $newDescriptions[$key]){
                $imgDescription = $newDescriptions[$key];
            }else{
                $imgDescription = "";
            }

            $mainImageIndex = null;
            if($this->args()->mainImage) {
                $mainImage = json_decode($this->args()->mainImage, true, 512, JSON_THROW_ON_ERROR);
                if (isset($mainImage['newImageIndex'])) {
                    if($key === $mainImage['newImageIndex']) {
                        $mainImageIndex = $key;
                    }
                }
            }
            if(!$this->args()->mainImage) {
                $mainImageIndex = 0;
            }

            $mediasManager->createMediaFromFile($path, $name, $itemDto->getId(), $itemDto->getTableName(), $imgDescription, $mainImageIndex);
        }
    }

    /**
     * @param $manager
     * @param $itemDto
     */
    private function addAttachedFile($manager, $itemDto){
        $mediasManager = class_exists(\admin\managers\medias\MediasManager::class)
            ? \admin\managers\medias\MediasManager::getInstance()
            : MediasManager::getInstance();
        $allowedTypes = method_exists($manager, 'getAllowedFileTypesToUpload')
            ? $manager->getAllowedFileTypesToUpload()
            : null;
        $fileInfo = new \finfo(FILEINFO_MIME_TYPE);

        foreach ($_FILES['attachedFile']['name'] ?? [] as $key => $name) {
            $path = $_FILES['attachedFile']['tmp_name'][$key] ?? '';
            if (($_FILES['attachedFile']['error'][$key] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($path)) {
                continue;
            }
            if ($allowedTypes !== null && !in_array($fileInfo->file($path), $allowedTypes, true)) {
                continue;
            }
            $mediasManager->createMediaFromFile($path, $name, $itemDto->getId(), $itemDto->getTableName());
        }
    }

    /**
     * if main image is chosen from old images (not new added) this function sets main image
     * @param $itemDto
     * @throws DebugException
     */
    private function setMainImageFromOldImages($itemDto) {

        $mainImage = $this->args()->mainImage;
        if(!$mainImage) {
            //todo: maybe need to set all medias of current item to isMain = (NULL)
            return;
        }else {
            $mainImage = json_decode($mainImage, true, 512, JSON_THROW_ON_ERROR);
            $mediasManager = \admin\managers\medias\MediasManager::getInstance();
            if(isset($mainImage['oldImageId'])) {
                $mediasManager->updateMainImageOfCurrentItem($itemDto->getId(), $itemDto->getTableName(), $mainImage['oldImageId']);
            }
        }
    }
}