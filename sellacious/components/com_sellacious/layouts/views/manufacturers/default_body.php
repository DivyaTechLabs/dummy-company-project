<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
defined('_JEXEC') or die;

use Sellacious\Access\AccessHelper;
use Sellacious\Media\Image\ImageHelper;

JHtml::_('script', 'com_sellacious/view.manufacturers.js', array('relative' => true, 'version' => S_VERSION_CORE));
JHtml::_('stylesheet', 'com_sellacious/view.manufacturers.css', array('relative' => true, 'version' => S_VERSION_CORE));

$canDo = AccessHelper::getAllowed('com_sellacious');
$aAll  = $canDo->get('manufacturer.alias');
$aOwn  = $canDo->get('manufacturer.alias.own');
$uid   = $this->state->get('manufacturer.alias_uid');

$bLogo = ImageHelper::getBlank('manufacturers', 'logo');

$this->document->addStyleDeclaration('#s2id_list_seller_uid { min-width: 270px; }');

foreach ($this->items as $item)
{
	?>
	<tr role="row">
		<td class="nowrap">
			<?php $image = ImageHelper::getImage('manufacturers', $item->id, 'logo'); ?>
			<img src="<?php echo $image ? $image->getUrl() : $bLogo->getUrl() ?>" alt="" width="40px" height="40px"/>
		</td>
		<td class="nowrap">
			<?php echo $this->escape($item->title); ?>
		</td>
		<td class="nowrap mfr-editor" data-id="<?php echo (int) $item->user_id ?>" data-uid="<?php echo $uid ?>">
			<div class="mfr-editor-tags"><?php
				foreach ($item->names as $name):
					?><span class="mfr-editor-tag">
						<?php echo $this->escape($name) ?>
						<span class="remove-tag" data-key="<?php echo $this->escape($name) ?>"><i class="fa fa-times"></i></span>
					</span><?php
				endforeach;
			?></div>
			<?php if ($aAll || $aOwn): ?>
			<div class="btn-group btn-wrapper input-append mfr-editor-form">
					<span class="pull-left">
						<input type="text" class="mfr-tag-input" title=""
							   placeholder="<?php echo JText::_('COM_SELLACIOUS_MANUFACTURER_TAG_HINT') ?>"/>
					</span>
				<button type="button" class="btn btn-primary btn-tag-add">
					<i class="fa fa-plus fa-xs"></i>
				</button>
			</div>
			<?php endif; ?>
		</td>
		<?php if ($uid): ?>
			<td class="nowrap">
				<div class="jff-radioswitch" style="margin-left: 50%; margin-top: 5px; transform: translateX(-50%);">
					<label for="state_<?php echo $item->id ?>_ui" class="radio-switch">
						<input type="checkbox" id="state_<?php echo $item->id ?>_ui" <?php echo $item->is_selling ? 'checked' : '' ?>
							   class="jff-radioswitch-ui state-switch" value="1"
							   data-mid="<?php echo $item->user_id ?>"  data-uid="<?php echo $uid ?>" data-true="1" data-false="0"/>
						<span></span>
					</label>
					<input type="hidden" id="state_<?php echo $item->id ?>" value="<?php echo $item->is_selling ?>"/>
				</div>
			</td>
			<td class="nowrap">
				<div class="jff-radioswitch" style="margin-left: 50%; margin-top: 5px; transform: translateX(-50%);">
					<label for="authorised_<?php echo $item->id ?>_ui" class="radio-switch">
						<input type="checkbox" id="authorised_<?php echo $item->id ?>_ui" <?php echo $item->is_authorised ? 'checked' : '' ?>
							   class="jff-radioswitch-ui authorised-switch" value="1"
							   data-mid="<?php echo $item->user_id ?>"  data-uid="<?php echo $uid ?>" data-true="1" data-false="0"/>
						<span></span>
					</label>
					<input type="hidden" id="authorised_<?php echo $item->id ?>" value="<?php echo $item->is_authorised ?>"/>
				</div>
			</td>
		<?php endif; ?>
		<td class="center hidden-phone">
			<span><?php echo (int) $item->id; ?></span>
		</td>
	</tr>
	<?php
}
