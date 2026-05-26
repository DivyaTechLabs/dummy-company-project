<?php
/**
 * @version     2.6.2
 * @package     Sellacious.Product
 * @subpackage  Layout
 *
 * @copyright   Copyright (C) 2005 - 2019 Open Source Matters, Inc. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Saurabh Sabharwal <hello@codeacious.tech> - https://www.codeacious.tech
 */
defined('_JEXEC') or die;

use Joomla\Registry\Registry;

/**
 * Note: This will now be only called by the modules, products list is now independent of this
 *
 * @var   array     $displayData
 * @var   int       $id
 * @var   stdClass  $items
 * @var   Registry  $params
 * @var   array     $context
 * @var   string    $layout
 * @var   string    $blockLayout
 */
$id          = 0;
$items       = null;
$params      = null;
$context     = null;
$layout      = null;
$blockLayout = null;

extract($displayData, EXTR_IF_EXISTS);

$items = is_array($items) ? $items : array();

try
{
	JLoader::register('ProductsHelper', JPATH_SITE . '/components/com_sellacious/helpers/ProductsHelper.php');

	$configurations = ProductsHelper::addBlockConfigurations($id, $context, $layout, $blockLayout, $params);

	ProductsHelper::addScriptAndStyles($configurations['block_style']);
	ProductsHelper::registerVueTemplates($configurations['block_style']);
	ProductsHelper::addSplCategoryStyles();
}
catch (Exception $e)
{
	$configurations = array();
}

// To be moved to a separate function when ready
include __DIR__ . '/products.php';

/** @var  JDocumentHtml  $doc */
/** @var  stdClass[]     $products */
$doc  = JFactory::getDocument();

$doc->addScriptOptions('sellacious.product.data.module-' . $id, $products);
$doc->addScriptOptions('sellacious.product.params.module-' . $id, $configurations);

$opts = array();

if ($layout === 'carousel')
{
	$opts = array(
		'autoplay'   => (bool) $params->get('autoplay'),
		'pause'      => (bool) $params->get('hover_pause'),
		'speed'      => (int) $params->get('autoplayspeed', 3000),
		'margin'     => (int) $params->get('gutter', 8),
		'responsive' => array(
			0    => $params->get('responsive0to500', 1),
			500  => $params->get('responsive500', 2),
			992  => $params->get('responsive992', 3),
			1200 => $params->get('responsive1200', 3),
			1400 => $params->get('responsive1400', 3),
		),
		'rtl'        => $doc->direction === 'rtl',
	);
	JHtml::_('script', 'com_sellacious/fe.owl.carousel.js', array('version' => S_VERSION_CORE, 'relative' => true));
}
?>
<div class="ctech-wrapper">
	<div class="ctech-container-fluid">
		<div class="ctech-row product-blocks-container product-<?php echo $layout ?>
			<?php echo $layout === 'carousel' ? 'owl-carousel' : '' ?>" data-module="<?php echo $id; ?>"
			<?php if ($layout === 'carousel'): ?> data-owl-carousel="<?php echo htmlspecialchars(json_encode($opts)); ?>"<?php endif; ?>>
			<?php include __DIR__ . '/blocks.vue'; ?>
		</div>
	</div>
</div>
