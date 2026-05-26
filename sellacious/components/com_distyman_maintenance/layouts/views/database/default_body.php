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

JHtml::_('bootstrap.framework');

$this->document->addStyleDeclaration('#databaseList td .lit {color: #d0d0d0; font-size: 11px;}');

foreach ($this->items as $i => $item)
{
	$attrib   = $item['attribute_name'] ?? '';
	$expected = $item['expected'] ?? '';
	$actual   = $item['actual'] ?? '';
	?>
	<tr role="row">
		<td><?php echo $item['extension_name'] ?></td>
		<td><?php echo $item['table_name'] ?></td>
		<td class="text-center"><?php echo JText::_('COM_DISTYMAN_MAINTENANCE_DATABASE_PROBLEM_TYPE_' . $item['mismatch_type']) ?></td>
		<td class="text-center"><?php echo $item['field_name'] ?? '' ?></td>
		<td class="text-center"><?php echo is_scalar($attrib) ? $attrib : implode(', ', $attrib); ?></td>
		<td class="text-center">
			<?php
			if (is_scalar($expected))
			{
				echo $expected;
			}
			else
			{
				foreach ($expected as $ek => $ev)
				{
					if (count($expected) > 1)
					{
						echo $ek . ': ';
					}

					echo ($ev === '' ? '<span class="lit">(empty)</span>' : $ev) . '<br>';
				}
			}
			?>
		</td>
		<td class="text-center">
			<?php
			if (is_scalar($actual))
			{
				echo $actual;
			}
			else
			{
				foreach ($actual as $ek => $ev)
				{
					if (count($actual) > 1)
					{
						echo $ek . ': ';
					}

					echo ($ev === '' ? '<span class="lit">(empty)</span>' : $ev) . '<br>';
				}
			}
			?>
		</td>
	</tr>
	<?php
}
