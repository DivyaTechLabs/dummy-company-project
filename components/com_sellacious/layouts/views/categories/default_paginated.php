<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Sounak Biswas <hello@codeacious.tech> - https://www.codeacious.tech
 */
// No direct access
defined('_JEXEC') or die;

JHtml::_('jquery.framework');
JHtml::_('script', 'com_sellacious/fe.view.sellacious.js', array('version' => S_VERSION_CORE, 'relative' => true));
?>

<div class="ctech-wrapper">
	<div class="sell-cols-row">
		<?php
		$opts = array(
			'items'   => $this->items,
			'id'      => 'categoriesList',
			'context' => array('categories'),
			'layout'  => 'grid'
		);

		echo JLayoutHelper::render('sellacious.categories.default', $opts);
		?>
	</div>
	<div class="clearfix"></div>

	<?php
	/** @var JPagination $pagination */
	$pagination = $this->pagination;

	if ($pagination->total > $pagination->limit):
		echo JLayoutHelper::render('com_sellacious.pagination.links', ['pagination' => $pagination]);
	endif;
	?>
</div>
