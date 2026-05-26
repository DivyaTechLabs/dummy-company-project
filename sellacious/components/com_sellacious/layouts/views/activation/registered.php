<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
defined('_JEXEC') or die;

/** @var  SellaciousViewActivation  $this */
JHtml::_('behavior.keepalive');
JHtml::_('jquery.framework');
JHtml::_('bootstrap.tooltip');
JHtml::_('stylesheet', 'com_sellacious/view.activation.default.css', array('version' => S_VERSION_CORE, 'relative' => true));

$tmpl = $this->app->input->get('tmpl');
$link = JRoute::_('index.php?option=com_sellacious&view=activation&layout=register' . ($tmpl ? '&tmpl=' . $tmpl : ''));
?>
<div class="row">

	<div class="col-sm-12">

		<div class="well well-light padding-20">

			<div class="center"><img src="templates/sellacious/images/sellacious-logo-large.png" alt="" width="180px"></div>

			<div class="padding-20">

				<!-- Enter license key -->
				<?php echo $this->loadTemplate('info'); ?>
				<!-- Enter license key -->

			</div>
		</div>

	</div>

</div>
