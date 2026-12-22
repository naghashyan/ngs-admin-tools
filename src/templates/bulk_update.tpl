{block name="cms-bulk-update"}
<div class="edit-box form form-box">
    <form id="addUpdateForm" onsubmit="return false;" class="edit-form">
        {foreach from=$ns.itemIds item=id}
            <input type="hidden" name="item_ids[]" value="{$id|escape}">
        {/foreach}
        <ul class="form-content">
            {foreach from=$ns.fieldsToUpdate item=field key=field_key}
                <li class="form-group">
                    <div class="input-field">
                        <select id="{$field_key|escape}" name="{$field_key|escape}">
                            <option value="">Please select</option>
                            {foreach from=$field["values"] item=value}
                                <option value="{$value["id"]|escape}">{$value["value"]|escape}</option>
                            {/foreach}
                        </select>
{*                        <label for="{$field_key|escape}">{$field["label"]|escape}</label>*}
                    </div>
                </li>
            {/foreach}
            {block name="cms-bulk-update-additional-fields"}{/block}
        </ul>

        <div class="form-action">
            <button class="button outline f_btn cancel f_cancel">
                Cancel
            </button>
            <button id="saveItem" class="button outline basic primary green">
                Save
            </button>
            <div class="clear"></div>
        </div>
    </form>
</div>
{/block}

