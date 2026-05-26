<?php
/**
 * @version     2.6.2
 * @package     com_sellaciousreporting
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */

defined('_JEXEC') or die;

$html = array(
	'toolbar' => JLayoutHelper::render('joomla.searchtools.default', array('view' => $this)),
	'head'    => $this->loadTemplate('head'),
	'body'    => $this->loadTemplate('body'),
	'batch'   => '<input type="hidden" name="report_id" value="' . $this->reportId . '">'
);

$data = $this->getProperties();

$data['name']      = $this->getName();
$data['view']      = &$this;
$data['html']      = &$html;
$data['view_item'] = 'sreports';

$options = array('client' => 2, 'debug' => 0);

echo $this->handler->getRenderedSummary();

?><div style="overflow-x: auto"><?php
echo JLayoutHelper::render('com_sellacious.view.list', $data, '', $options);
?></div><br>
<?php $url = 'index.php?option=' . $this->_option . '&view=report&layout=products&tmpl=component'; ?>
<div id="all-products-preview">
	<iframe
	    id="all-products-preview-iframe"
	    style="width: 100%; height: 100%;"
	    src="<?php echo $url; ?>"
	    frameborder="0"
	    allowfullscreen>
	</iframe>
	<button class="button-cancel btn-close-drawer">
        <i class="icon-cancel"></i>
        <span class="hidden-xs">Close</span>
    </button>
</div>
<div class="preview-backdrop"></div>
