<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Ruchit Parikh <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

defined('_JEXEC') or die;

/** @var JPaginationObject $item */
$item = $displayData['data'];

$display = $item->text;

if ($displayData['active'])
{
	$cls = '';

	switch ((string) $item->text)
	{
		case JText::_('First') :
			$cls = "first";
			break;

		case $item->text === JText::_('Prev') :
			$item->text = '&laquo;';
			$cls = "previous";
			break;

		case JText::_('Next') :
			$item->text = '&raquo;';
			$cls = "next";
			break;

		case JText::_('Last') :
			$cls = "last";
			break;
	}

	$cls .= ' page-link';
}
else
{
	$cls = (int)$item->text > 0 ? 'active': 'disabled';
	$cls .= ' page-item';
}
?>

<?php if ($displayData['active']) : ?>
	<li class="page-item">
		<a class="<?php echo $cls; ?>" href="<?php echo $item->link; ?>" title="<?php echo $item->text; ?>">
			<?php echo $item->text; ?>
		</a>
	</li>
<?php else: ?>
	<li class="<?php echo $cls; ?>">
		<a class="page-link"><?php echo $item->text; ?></a>
	</li>
<?php endif;
