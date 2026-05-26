<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
defined('_JEXEC') or die;

use Sellacious\Config\ConfigHelper;

$catId      = $this->state->get('filter.category_id');
$config     = ConfigHelper::getInstance('com_sellacious');
$showBanner = $config->getBool('show_category_banner');

if ($showBanner && $catId > 1)
{
	$showCatBnr = $this->helper->category->getCategoryParam($catId, 'banners_on_product_listing');
	$banners    = $showCatBnr ? $this->helper->category->getBanners($catId, false) : null;

	if ($banners)
	{
		$catBannerH = $config->getInt('category_banner_height', 300);
		$style      = ".category-banner .cat-banner { min-height: <?php echo $catBannerH; ?>px; }";

		$this->document->addStyleDeclaration($style);
		?>
		<div class="category-banner">
		<span class="cat-banner bg-rollover" style="background-image: url('<?php echo reset($banners) ?>')"
			  data-rollover="<?php echo htmlspecialchars(json_encode($banners)) ?>"></span>
		</div>
		<?php
	}
}
