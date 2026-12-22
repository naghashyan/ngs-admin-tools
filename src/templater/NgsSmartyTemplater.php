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

namespace ngs\AdminTools\templater;

use ngs\AdminTools\templater\plugins\AbstractSmartyPlugin;
use ngs\AdminTools\templater\plugins\blocks\NgsFormBlockSmartyPlugin;
use ngs\AdminTools\templater\plugins\blocks\NgsFormWithoutContentBlockSmartyPlugin;
use ngs\AdminTools\templater\plugins\blocks\NgsGroupBlockSmartyPlugin;
use ngs\AdminTools\templater\plugins\blocks\NgsPopupFormBlockSmartyPlugin;
use ngs\AdminTools\templater\plugins\blocks\NgsFlexibleHeightFormBlockSmartyPlugin;
use ngs\AdminTools\templater\plugins\blocks\NgsTabbedFormBlockSmartyPlugin;
use ngs\AdminTools\templater\plugins\blocks\NgsTabBlockSmartyPlugin;
use ngs\AdminTools\templater\plugins\blocks\NgsTableBlockSmartyPlugin;
use ngs\AdminTools\templater\plugins\blocks\NgsTableHeaderBlockSmartyPlugin;
use ngs\AdminTools\templater\plugins\blocks\NgsTableBodyBlockSmartyPlugin;

use ngs\AdminTools\templater\plugins\blocks\NgsViewFormBlockSmartyPlugin;
use ngs\AdminTools\templater\plugins\blocks\NgsViewPopupFormBlockSmartyPlugin;
use ngs\AdminTools\templater\plugins\blocks\NgsViewTabbedFormBlockSmartyPlugin;
use ngs\AdminTools\templater\plugins\blocks\NgsViewTabBlockSmartyPlugin;

use ngs\AdminTools\templater\plugins\functions\NgsCheckboxFunctionSmartyPlugin;
use ngs\AdminTools\templater\plugins\functions\NgsAddButtonFunctionSmartyPlugin;
use ngs\AdminTools\templater\plugins\functions\NgsHiddenFunctionSmartyPlugin;
use ngs\AdminTools\templater\plugins\functions\NgsListFunctionSmartyPlugin;
use ngs\AdminTools\templater\plugins\functions\NgsLongTextFunctionSmartyPlugin;
use ngs\AdminTools\templater\plugins\functions\NgsNewLineFunctionSmartyPlugin;
use ngs\AdminTools\templater\plugins\functions\NgsTableBulkActionsFunctionSmartyPlugin;
use ngs\AdminTools\templater\plugins\functions\NgsTableFilterFunctionSmartyPlugin;
use ngs\AdminTools\templater\plugins\functions\NgsTextFunctionSmartyPlugin;
use ngs\AdminTools\templater\plugins\functions\NgsNumberFunctionSmartyPlugin;
use ngs\AdminTools\templater\plugins\functions\NgsSelectFunctionSmartyPlugin;
use ngs\AdminTools\templater\plugins\functions\NgsEmailFunctionSmartyPlugin;
use ngs\AdminTools\templater\plugins\functions\NgsDateFunctionSmartyPlugin;
use ngs\AdminTools\templater\plugins\functions\NgsTimeFunctionSmartyPlugin;
use ngs\AdminTools\templater\plugins\functions\NgsTextareaFunctionSmartyPlugin;
use ngs\AdminTools\templater\plugins\functions\NgsPasswordFunctionSmartyPlugin;
use ngs\AdminTools\templater\plugins\functions\NgsDropzoneFunctionSmartyPlugin;
use ngs\AdminTools\templater\plugins\functions\NgsPaginationFunctionSmartyPlugin;
use ngs\AdminTools\templater\plugins\functions\NgsViewDateFunctionSmartyPlugin;
use ngs\AdminTools\templater\plugins\functions\NgsViewTextareaFunctionSmartyPlugin;

class NgsSmartyTemplater extends \ngs\templater\NgsSmartyTemplater
{

    /** @var list<array{blockName: string, variables: array}> */
    private array $blocksVariables = [];

    /**
     * NgsSmartyTemplater constructor.
     * @param bool $isHtml
     * @throws \Smarty\Exception
     * @throws \ngs\exceptions\DebugException
     */
    public function __construct(bool $isHtml = true)
    {
        parent::__construct($isHtml);
        // Smarty 5 requires explicitly registered PHP modifiers.
        $this->registerPlugin('modifier', 'count', static fn ($value) => is_countable($value) ? count($value) : 0);
        $this->registerPlugin('modifier', 'in_array', 'in_array');
        $this->registerCmsPlugins();
    }


    /** Push a variable scope for a CMS block. */
    public function addPluginVariables(string $blockName, array $variables)
    {
        $this->blocksVariables[] = ['blockName' => $blockName, 'variables' => $variables];
    }

    /** Update the innermost active scope for a named block. */
    public function updatePluginVariables(string $blockName, array $variables)
    {
        $index = $this->findPluginScope($blockName);
        if ($index === null) {
            return false;
        }
        $this->blocksVariables[$index]['variables'] = $variables;
        return true;
    }

    /** Remove the innermost scope without changing its parent. */
    public function deletePluginVariables(string $blockName)
    {
        $index = $this->findPluginScope($blockName);
        if ($index !== null) {
            array_splice($this->blocksVariables, $index, 1);
        }
    }

    /** @return array|null The innermost scope, when active. */
    public function getPluginVariables(string $blockName)
    {
        $index = $this->findPluginScope($blockName);
        return $index === null ? null : $this->blocksVariables[$index]['variables'];
    }

    /** Merge active scopes so child values override parent values. */
    public function getVariables()
    {
        $variables = [];
        foreach ($this->blocksVariables as $scope) {
            $variables = array_merge($variables, $scope['variables']);
        }
        return $variables;
    }

    private function findPluginScope(string $blockName): ?int
    {
        for ($index = count($this->blocksVariables) - 1; $index >= 0; $index--) {
            if ($this->blocksVariables[$index]['blockName'] === $blockName) {
                return $index;
            }
        }
        return null;
    }

    /** Register a CMS plugin with Smarty. */
    public function registerNgsPlugin($className)
    {
        if (!is_subclass_of($className, AbstractSmartyPlugin::class)) {
            throw new \InvalidArgumentException('Expected an Admin Tools Smarty plugin class');
        }
        $plugin = new $className($this);
        $this->registerPlugin($plugin->getType(), $plugin->getPluginName(), [$plugin, 'handler']);
    }


    /**
     * add all CMS necessary plugins
     */
    private function registerCmsPlugins()
    {
        $this->registerNgsPlugin(NgsFormBlockSmartyPlugin::class);
        $this->registerNgsPlugin(NgsFormWithoutContentBlockSmartyPlugin::class);
        $this->registerNgsPlugin(NgsPopupFormBlockSmartyPlugin::class);
        $this->registerNgsPlugin(NgsFlexibleHeightFormBlockSmartyPlugin::class);
        $this->registerNgsPlugin(NgsTabbedFormBlockSmartyPlugin::class);
        $this->registerNgsPlugin(NgsGroupBlockSmartyPlugin::class);
        $this->registerNgsPlugin(NgsTabBlockSmartyPlugin::class);
        $this->registerNgsPlugin(NgsTableBlockSmartyPlugin::class);
        $this->registerNgsPlugin(NgsTableHeaderBlockSmartyPlugin::class);
        $this->registerNgsPlugin(NgsTableBodyBlockSmartyPlugin::class);
        $this->registerNgsPlugin(NgsViewFormBlockSmartyPlugin::class);
        $this->registerNgsPlugin(NgsViewPopupFormBlockSmartyPlugin::class);
        $this->registerNgsPlugin(NgsViewTabbedFormBlockSmartyPlugin::class);
        $this->registerNgsPlugin(NgsViewTabBlockSmartyPlugin::class);


        $this->registerNgsPlugin(NgsAddButtonFunctionSmartyPlugin::class);
        $this->registerNgsPlugin(NgsCheckboxFunctionSmartyPlugin::class);
        $this->registerNgsPlugin(NgsTextFunctionSmartyPlugin::class);
        $this->registerNgsPlugin(NgsLongTextFunctionSmartyPlugin::class);
        $this->registerNgsPlugin(NgsNewLineFunctionSmartyPlugin::class);
        $this->registerNgsPlugin(NgsHiddenFunctionSmartyPlugin::class);
        $this->registerNgsPlugin(NgsListFunctionSmartyPlugin::class);
        $this->registerNgsPlugin(NgsTableBulkActionsFunctionSmartyPlugin::class);
        $this->registerNgsPlugin(NgsTableFilterFunctionSmartyPlugin::class);
        $this->registerNgsPlugin(NgsNumberFunctionSmartyPlugin::class);
        $this->registerNgsPlugin(NgsSelectFunctionSmartyPlugin::class);
        $this->registerNgsPlugin(NgsEmailFunctionSmartyPlugin::class);
        $this->registerNgsPlugin(NgsDateFunctionSmartyPlugin::class);
        $this->registerNgsPlugin(NgsTimeFunctionSmartyPlugin::class);
        $this->registerNgsPlugin(NgsTextareaFunctionSmartyPlugin::class);
        $this->registerNgsPlugin(NgsPasswordFunctionSmartyPlugin::class);
        $this->registerNgsPlugin(NgsDropzoneFunctionSmartyPlugin::class);
        $this->registerNgsPlugin(NgsPaginationFunctionSmartyPlugin::class);
        $this->registerNgsPlugin(NgsViewDateFunctionSmartyPlugin::class);
        $this->registerNgsPlugin(NgsViewTextareaFunctionSmartyPlugin::class);
      
    }
}
