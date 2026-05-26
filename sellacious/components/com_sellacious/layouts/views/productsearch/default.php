<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access.
use Sellacious\Access\AccessHelper;

defined('_JEXEC') or die;

JHtml::addIncludePath(JPATH_COMPONENT . '/helpers/html');

/** @var   SellaciousViewProductSearch  $this */
JHtml::_('behavior.framework');
JHtml::_('jquery.framework');
JHtml::_('behavior.multiselect');
JHtml::_('bootstrap.tooltip');
JHtml::_('ctech.clipboardjs');

JHtml::_('script', 'com_sellacious/plugin/select2/select2.min.js', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('script', JPATH_SELLACIOUS . '/templates/sellacious/js/sellacious-core.js', array('version' => S_VERSION_CORE, 'relative' => false));
JHtml::_('script', 'com_sellacious/view.productsearch.js', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('stylesheet', 'com_sellacious/view.productsearch.css', array('version' => S_VERSION_CORE, 'relative' => true));

$tOptions  = array('view' => $this, 'options' => array('filtersHidden' => true));
$toolbar   = JLayoutHelper::render('joomla.searchtools.default', $tOptions);
$listOrder = $this->escape($this->state->get('list.ordering'));
$listDirn  = $this->escape($this->state->get('list.direction'));
$search    = $this->state->get('filter.search');

JText::script('COM_SELLACIOUS_PRODUCT_UNIQUE_FIELDS_OPTION_SELECT');
?>
<form action="<?php echo JUri::getInstance()->toString(array('path', 'query', 'fragment')); ?>"
      method="post" name="adminForm" id="adminForm" class="form-horizontal">
	<div class="product-search-form">
		<div class="box-toolbar">

			<div class="pull-left">
				<h1 class="page-title margin-bottom-10">
					<span class="fa fa-lg fa-file"></span>
					<?php echo JText::_('COM_SELLACIOUS_TITLE_PRODUCTS'); ?>
				</h1>
			</div>
			<div class="pull-right">
				<div class="btn-toolbar" role="toolbar" aria-label="Toolbar" id="toolbar">
					<div class="btn-wrapper btn-group" id="toolbar-cancel">
						<button type="button" class="button-cancel btn btn-default btn-small"
						        onclick="window.parent && window.parent.jQuery('.iframe-drawer-close').click();">
							<i class="icon-cancel"></i>
							<span class="hidden-xs"> <?php echo JText::_('JTOOLBAR_CLOSE') ?></span>
						</button>
					</div>
					<div class="clearfix"></div>
				</div>
			</div>

		</div>
		<div class="clearfix"></div>
		<br>
	</div>

	<div class="search-filter-offcanvas">
		<?php echo $toolbar; ?>
	</div>

	<div class="clearfix"></div>

	<div id="component-inner-container">
		<div class="table-responsive">
			<table id="productList" class="w100p table table-striped table-bordered table-hover">
				<thead>
				<?php echo $this->loadTemplate('head'); ?>
				</thead>
				<tbody>
				<?php echo $this->loadTemplate('body'); ?>
				</tbody>
				<?php if (isset($this->pagination) && $this->pagination instanceof JPagination): ?>
					<tfoot>
					<tr>
						<td colspan="100" class="center">
							<?php echo $this->pagination->getListFooter(); ?><br/>
							<?php
							if ($this->pagination->total)
							{
								echo $this->pagination->getResultsCounter();
								?>
								<div class="footer-guide">
									<span class="guide_full_match">&nbsp;</span>&nbsp;
									<?php echo JText::_('COM_SELLACIOUS_PRODUCTSEARCH_GUIDE_FULL_MATCH'); ?>
								</div>
								<?php
							}
							elseif (empty($search))
							{
								echo JText::_('COM_SELLACIOUS_PRODUCTSEARCH_SEARCH_FIELD_EMPTY');
							}
							else
							{
								$canDo = AccessHelper::getAllowed('com_sellacious');

								if ($canDo->some(array('product.create', 'product.create.own')))
								{
									$createText = JText::_('COM_SELLACIOUS_PRODUCTSEARCH_RECORDS_CREATE_PRODUCT');
									$createLink = JHtml::link('index.php?option=com_sellacious&task=product.add', $createText, array('target' => '_blank'));

									echo JText::sprintf('COM_SELLACIOUS_PRODUCTSEARCH_RECORDS_NOT_FOUND_CREATE', $createLink);
								}
								else
								{
									echo JText::_('COM_SELLACIOUS_PRODUCTSEARCH_RECORDS_NOT_FOUND');
								}
							}
							?>
						</td>
					</tr>
					</tfoot>
				<?php endif; ?>
			</table>
		</div>
	</div>
	<input type="hidden" name="task" value=""/>
	<input type="hidden" name="boxchecked" value="0"/>
	<input type="hidden" name="filter_order" value="<?php echo $listOrder; ?>"/>
	<input type="hidden" name="filter_order_Dir" value="<?php echo $listDirn; ?>"/>
	<?php echo JHtml::_('form.token'); ?>
</form>
<script>
    jQuery($ => {
        $(document).ready(function () {
            $('select#filter_product_unique_fields').select2({
                placeholder: Joomla.JText._('COM_SELLACIOUS_PRODUCT_UNIQUE_FIELDS_OPTION_SELECT')
            });
        });

        if (window.parent !== window) {
			<?php if ($this->app->input->get('layout') === 'close'): ?>
            window.parent.jQuery('.iframe-drawer-close').click();
			<?php endif; ?>
        } else {
			<?php
			$url = 'index.php?option=com_sellacious&&view=products';
			?>
            window.parent.location.href = "<?php echo $url ?>";
        }
        document.getElementById('adminForm').onsubmit = () => Joomla.loadingLayer('show');
    });
</script>
