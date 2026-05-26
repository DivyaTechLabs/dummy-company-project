<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Ruchit Parikh <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Sellacious\SEO\Google\TagManager\Triggers\AbstractTrigger;

defined('_JEXEC') or die;

/** @var  array  $displayData */
$field = (object) $displayData;

/** @var AbstractTrigger[] $triggers */
$triggers = $field->triggers;
?>

<div class=bg-color-white">
    <table class="<?php echo $field->class ?> table-striped table-bordered jff-radiomatrix">
        <thead>
        <tr>
            <th></th>
            <th><span class="heading"><?php echo JText::_('COM_DISTYMAN_SEO_CONFIG_FIELD_CONNECTOR_TAG_MANAGER_TRIGGER_TABLE_TITLE_TRIGGER') ?></span></th>
            <th class="center">
                <span class="heading"><?php echo JText::_('COM_DISTYMAN_SEO_CONFIG_FIELD_CONNECTOR_TAG_MANAGER_TRIGGER_TABLE_TITLE_TAGS') ?></span>
            </th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($triggers as $key => $trigger): ?>
            <tr data-row="<?php echo $key; ?>">
                <th>
                    <div class="jff-matrix-radioswitch">
                        <label for="triggers-<?php echo $key; ?>_ui" class="radio-switch">
                            <input type="checkbox" id="triggers-<?php echo $key; ?>_ui" value="1" data-trigger="<?php echo $key; ?>" <?php echo $trigger->isEnabled() ? 'checked' : ''; ?> class="jff-matrix-radioswitch-ui" />
                            <span></span>
                        </label>
                        <input type="hidden" name="triggers[<?php echo $key; ?>]" id="triggers-<?php echo $key; ?>" value="<?php echo (int) $trigger->isEnabled(); ?>"/>
                    </div>
                </th>
                <th>
                    <span class="heading"><?php echo $trigger->getLabel(); ?></span>
                </th>
                <td class="center">
                    <div class="jff-matrix-select2" <?php echo $trigger->isEnabled() ? '' : 'style="display:none"' ?>>
                        <input type="hidden"
                               name="triggers[<?php echo $key; ?>][tags]"
                               id="triggers-<?php echo $key; ?>-tags"
                               value="<?php echo htmlspecialchars(implode(',', $trigger->getTags()), ENT_COMPAT, 'utf-8') ?>"
                               class="ajaxgtmtags <?php echo $field->class ?>"
                               data-tag-ajax-url="index.php?option=com_distyman_seo&amp;task=gtm.tags&amp;format=json"
                               data-tag-info-url="index.php?option=com_distyman_seo&amp;task=gtm.tagInfo&amp;format=json"
                               data-hint="<?php echo JText::sprintf('COM_DISTYMAN_SEO_CONFIG_FIELD_CONNECTOR_TAG_MANAGER_TRIGGER_TAG_HINT') ?>"
                               data-default-options="<?php echo htmlspecialchars(json_encode($field->tagOptions)); ?>"
                        />
                    </div>
                    <span class="heading" <?php echo $trigger->isEnabled() ? 'style="display:none"' : ''?>>
                        <i class="fa fa-info-circle hasTooltip" title="<?php echo JText::sprintf('COM_DISTYMAN_SEO_TAG_MANAGER_TRIGGER_TAG_NOT_SUPPORTED'); ?>"></i>
                    </span>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot>
            <tr>
                <td colspan="3">
                    <button type="button" class="btn btn-success publish" >
                        <?php echo JText::sprintf('COM_DISTYMAN_SEO_TAG_MANAGER_PUBLISH_WORKSPACE');  ?>
                    </button>
                </td>
            </tr>
        </tfoot>
    </table>
    <div class="alert-text"></div>
</div>
