<?php
/**
 * @version     2.6.2
 * @package     Distyman Breadcrumb module
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Ruchit Parikh <hello@codeacious.tech> - https://www.codeacious.tech
 */

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

JHtml::_('stylesheet', 'mod_distyman_breadcrumbs/title.css', array('relative' => true, 'version' => S_VERSION_CORE));

$title = ModDistymanBreadCrumbsHelper::getTitle();
?>
<div class="breadcrumb-container">
	<?php if ($title): ?>
	<h1 class="breadcrumb-title"><?php echo $title; ?></h1>
	<?php endif; ?>
	<ol itemscope itemtype="https://schema.org/BreadcrumbList" class="breadcrumb">
		<?php if ($params->get('showHere', 1)) : ?>
			<li class="float-start">
				<?php echo Text::_('MOD_DISTYMAN_BREADCRUMBS_HERE'); ?>&#160;
			</li>
		<?php else : ?>
			<li class="float-start">
			</li>
		<?php endif; ?>
	
		<?php
		// Get rid of duplicated entries on trail including home page when using multilanguage
		for ($i = 0; $i < $count; $i++)
		{
			if ($i === 1 && !empty($list[$i]->link) && !empty($list[$i - 1]->link) && $list[$i]->link === $list[$i - 1]->link)
			{
				unset($list[$i]);
			}
		}
	
		// Find last and penultimate items in breadcrumbs list
		end($list);
		$last_item_key   = key($list);
		prev($list);
		$penult_item_key = key($list);
	
		// Make a link if not the last item in the breadcrumbs
		$show_last = $params->get('showLast', 1);
	
		// Generate the trail
		foreach ($list as $key => $item) :
			if ($key !== $last_item_key) :
				if (!empty($item->link)) :
					$breadcrumbItem = '<a itemprop="item" href="' . $item->link . '" class="pathway"><span itemprop="name">' . $item->name . '</span></a>';
				else :
					$breadcrumbItem = '<span itemprop="name">' . $item->name . '</span>';
				endif;
				// Render all but last item - along with separator ?>
				<li itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem" class="breadcrumb-item"><?php echo $breadcrumbItem; ?>
					<meta itemprop="position" content="<?php echo $key + 1; ?>">
				</li>
			<?php elseif ($show_last) :
				$breadcrumbItem = '<span itemprop="name">' . $item->name . '</span>';
				// Render last item if reqd. ?>
				<li itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem" class="breadcrumb-item active"><?php echo $breadcrumbItem; ?>
					<meta itemprop="position" content="<?php echo $key + 1; ?>">
				</li>
			<?php endif;
		endforeach; ?>
	</ol>
</div>
