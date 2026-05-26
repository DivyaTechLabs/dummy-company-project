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
use Sellacious\Media\Image\ImageHelper;

defined('_JEXEC') or die;

/** @var SellaciousViewProduct $this */
JHtml::_('jquery.framework');

JHtml::_('script', 'sellacious/owl.carousel.js', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('stylesheet', 'sellacious/owl.carousel.min.css', array('version' => S_VERSION_CORE, 'relative' => true));

JHtml::_('stylesheet', 'com_sellacious/owl.theme.default.css', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('stylesheet', 'com_sellacious/util.detail.image.css', array('version' => S_VERSION_CORE, 'relative' => true));

$config = ConfigHelper::getInstance('com_sellacious');

if ($config->get('image_gallery_enable') || $this->item->get('primary_video_url'))
{
	JHtml::_('script', 'com_sellacious/jquery.fancybox-plus.js', array('version' => S_VERSION_CORE, 'relative' => true));
	JHtml::_('stylesheet', 'com_sellacious/jquery.fancybox-plus.css', array('version' => S_VERSION_CORE, 'relative' => true));
}

JHtml::_('script', 'com_sellacious/jquery.ez-plus.js', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('script', 'com_sellacious/product.detail.js', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('script', 'com_sellacious/fe.view.product.images.js', array('version' => S_VERSION_CORE, 'relative' => true));

$imW = $config->getInt('product_img_width', 270);
$imH = $config->getInt('product_img_height', 270);
$imA = $config->get('image_slider_size_adjust', 'contain');

$pvUrl   = '';
$pvImage = '';
$playBtn = JHtml::_('image', 'com_sellacious/play-btn.png', null, null, true, 1);;

if ($this->item->get('primary_video_url')):
	$pvUrl   = $this->helper->media->generateVideoEmbedUrl($this->item->get('primary_video_url'));
	$pvImage = $this->helper->media->generateVideoThumb($this->item->get('primary_video_url'));
endif;

$image_size = $config->get('product_img_size_adjust');

$iz_gallery_enable    = $config->getInt('image_gallery_enable', 1);
$iz_navigation_enable = $config->getInt('image_navigation_enable', 1);

$iz_enable       = $config->getInt('image_zoom_enable', 1);
$iz_type         = $config->get('image_zoom_type', 'lens');
$iz_border_width = $config->getInt('image_zoom_border_width', 8);
$iz_border_color = $config->get('image_zoom_border_color', 'rgba(0, 0, 0, 0.1)');

$iz_lens_size = $config->getInt('image_zoom_lens_size', 200);

$iz_window_width          = $config->getInt('image_zoom_window_width', 400);
$iz_window_height         = $config->getInt('image_zoom_window_height', 400);
$iz_lens_border_width     = $config->getInt('image_zoom_lens_border_width', 1);
$iz_lens_border_color     = $config->get('image_zoom_lens_border_color', 'rgba(0, 0, 0, 0.1)');
$iz_lens_background_color = $config->get('image_zoom_lens_background_color', 'rgba(255, 255, 255, 0.4)');
$iz_easing_enable         = $config->getBool('image_zoom_easing_enable', true);

$iz_type_mobile      = $config->get('image_zoom_type_mobile', 'lens');
$iz_lens_size_mobile = $config->getInt('image_zoom_lens_size_mobile', '180');

$ezOptions = array();

$ezOptions['borderColour'] = $iz_border_color;
$ezOptions['borderSize']   = $iz_border_width;
$ezOptions['easing']       = $iz_easing_enable;
$ezOptions['zoomType']     = $iz_type;

if ($iz_gallery_enable):
	$ezOptions['gallery']  = 'detail-gallery';
	$ezOptions['cursor']   = 'pointer';
endif;

if ($iz_type == 'lens'):
	$ezOptions['lensShape'] = 'round';
	$ezOptions['lensSize']  = $iz_lens_size;
else:
	$ezOptions['zoomWindowHeight']  = $iz_window_height;
	$ezOptions['zoomWindowWidth']   = $iz_window_width;
	$ezOptions['zoomWindowFadeIn']  = 300;
	$ezOptions['zoomWindowFadeOut'] = 300;

	$ezOptions['lensBorderColour'] = $iz_lens_border_color;
	$ezOptions['lensBorderSize']   = $iz_lens_border_width;
	$ezOptions['lensColour']       = $iz_lens_background_color;
	$ezOptions['lensOpacity']      = 1;
endif;

$ezOptions['lensFadeIn']  = 300;
$ezOptions['lensFadeOut'] = 300;
$ezOptions['enabled']     = $iz_enable ? true : false;
$ezOptions['zIndex']      = 92;
$ezOptions['responsive']  = true;
$ezOptions['zoomContainerAppendTo'] = '#product-images-container > .productdetail-img > .image-detail';

if ($iz_type_mobile == 'lens') :
	$ezOptions['respond']          	  = array(
		array('range' => '0-991', 'zoomType' => 'lens', 'lensShape' => 'round', 'lensSize' => $iz_lens_size_mobile),
	);
else:
	$ezOptions['respond']          	  = array(
		array('range' => '0-991', 'enabled' => false, 'showLens' => false),
	);
endif;


$jsEzOptions = json_encode($ezOptions);
?>
<style>
<?php if($iz_type == 'lens'):?>
.zoomContainer {
	overflow: hidden;
}
<?php endif; ?>
.image-detail .product-img,
.image-detail .product-vid {
	min-width: <?php echo $imW ?>px;
	width: 100%;
	height: <?php echo $imH ?>px;
	background-size: <?php echo $imA ?>;
	position: relative !important;
}
.owl-carousel .owl-item img.play-btn {
	position: absolute;
	left: 25%;
	width: 50%;
	top: 25%;
}
.product-img img.play-btn {
	position: absolute;
	left: 35%;
	width: 30%;
	top: 50%;
}
</style>

<div id="product-images-container" data-fancybox="<?php echo (int) $iz_gallery_enable; ?>" data-playbtn="<?php echo $playBtn; ?>" data-ezoptions="<?php echo htmlspecialchars(json_encode($ezOptions)) ?>">
	<div class="productdetail-img">
		<?php $images = $this->item->get('images'); ?>
		<?php $image  = reset($images) ?>
        <?php if (!$image):
	        $image = !$pvImage ? ImageHelper::getBlank('products', 'images')->getUrl() : $pvImage;
        endif; ?>
		<div class="image-detail">
			<div class="product-img" style="background-image: url('<?php echo $image ?>'); background-size: <?php echo $image_size; ?>" <?php echo count($images) ? "data-zoom-image='{$image}'" : '' ?>
				 data-src="<?php echo htmlspecialchars($image) ?>">
                <?php echo ($image == $pvImage) ? "<img class='play-btn' src='{$playBtn}'>" : '' ?>
			</div>

			<?php if (((count($images) > 1 && !$pvImage) || (count($images) && $pvImage)) && $iz_navigation_enable): ?>
			<div class="slidecontrol">
				<a href="javascript:void(0);" class="prevslide"><i class="fa fa-angle-left"></i></a>
				<a href="javascript:void(0);" class="nextslide"><i class="fa fa-angle-right"></i></a>
			</div>
			<?php endif; ?>
		</div>
		<?php if (count($images) || $pvUrl): ?>
		<div id="detail-gallery"  class="products-slider-detail owl-carousel owl-theme">
			<?php foreach ($images as $i => $image): ?>
				<?php
				$anchorClass = $i == 0 ? 'current' : ''; ?>

				<a href="#" rel="nofollow" class="<?php echo $anchorClass; ?>" data-fbplus-type="image" data-zoom-image="<?php echo $image ?>">
					<span class="thumb-img" style="background-image: url('<?php echo $image ?>');"
						  data-zoom-image="<?php echo $image ?>" data-src="<?php echo htmlspecialchars($image) ?>">
					</span>
				</a>
			<?php endforeach; ?>
			<?php if (!count($images) || $pvUrl): ?>
			<a href="#" rel="nofollow" class="product-vid" data-fbplus-type="iframe" data-video-url="<?php echo $pvUrl ?>" data-zoom-image="<?php echo $pvImage ?>">
					<span class="thumb-img" style="background-image: url('<?php echo $pvImage ?>');"
						  data-zoom-image="<?php echo $pvImage ?>" data-src="<?php echo htmlspecialchars($pvImage) ?>">
						<img class="play-btn" src="<?php echo $playBtn ?>">
					</span>
			</a>
			<?php endif; ?>
		</div>
		<?php endif; ?>
	</div>
</div>
