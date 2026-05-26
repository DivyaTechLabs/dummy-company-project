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
use Sellacious\Config\ConfigHelper;

defined('_JEXEC') or die;

/** @var  SellaciousViewProduct  $this */
/** @var  stdClass[]  $tplData */
$items  = $tplData;
$config = ConfigHelper::getInstance('com_sellacious');
$detail = $config->getBool('product_detail_page');
?>
<div class="packages-items">
	<?php
	foreach ($items as $item):

		$path = $this->helper->product->getImage($item->product_id, $item->variant_id);

		if ($detail)
		{
			$code = $this->helper->product->getCode($item->product_id, $item->variant_id, $this->item->get('seller_uid'));
			$url  = JRoute::_('index.php?option=com_sellacious&view=product&p=' . $code);
		}
		?>
		<div class="product-box">
			<div class="image-box">
				<a href="<?php echo $url ?? 'javascript:void(0);' ?>">
					<img src="<?php echo $path ?>" title="<?php echo htmlspecialchars($item->product_title) ?>" alt=""/>
				</a>
			</div>
			<div class="product-info-box">
				<h3 class="product-title">
					<a href="<?php echo $url ?? 'javascript:void(0);' ?>">
						<?php echo $item->product_title;
						echo $item->variant_title ? ' - <small>' . $item->variant_title . '</small>' : ''; ?></a>
				</h3>
				<ul>
				<?php
				$features = json_decode($item->product_features);
				foreach ($features as $feature) {
                        echo '<li>' . $feature . "</li> ";
				}
				?>
				</ul>
			</div>
			<div class="ctech-clearfix"></div>
		</div><?php
	endforeach; ?>
</div>
