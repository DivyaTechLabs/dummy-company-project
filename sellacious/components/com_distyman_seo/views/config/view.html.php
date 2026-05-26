<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Sounak Biswas <hello@codeacious.tech> - https://www.codeacious.tech
 */
// No direct access
defined('_JEXEC') or die;

use Sellacious\Config\ConfigHelper;
use Sellacious\Process\ProcessLock;
use Sellacious\Toolbar\Toolbar;
use Sellacious\Toolbar\Button\CustomButton;

/**
 * View to edit
 *
 * @since  2.4.3
 */
class DistymanSeoViewConfig extends SellaciousViewForm
{
	/**
	 * @var  string
	 *
	 * @since   2.4.3
	 */
	protected $action_prefix = 'config';

	/**
	 * @var  string
	 *
	 * @since   2.4.3
	 */
	protected $view_item = 'config';

	/**
	 * @var  string
	 *
	 * @since   2.4.3
	 */
	protected $_option = 'com_distyman_seo';

	/**
	 * @var  string
	 *
	 * @since   2.4.3
	 */
	protected $view_list = null;

	/**
	 * Method to prepare data/view before rendering the display.
	 * Child classes can override this to alter view object before actual display is called.
	 *
	 * @return  void
	 *
	 * @since   2.4.3
	 */
	protected function prepareDisplay()
	{
		$this->setLayout('edit');

		$this->addToolbar();
	}

	/**
	 * Add the page title and toolbar.
	 *
	 * @since   2.4.3
	 */
	protected function addToolbar()
	{
		$this->setPageTitle();

		JToolBarHelper::apply('config.save');
	}

	/**
	 * To set the document page title based on appropriate logic.
	 *
	 * @throws  RuntimeException
	 *
	 * @since   2.4.3
	 */
	protected function setPageTitle()
	{
		JToolBarHelper::title(JText::_('COM_DISTYMAN_SEO_CONFIG_PAGE_TITLE'), 'list-alt');

		$bar = Toolbar::getInstance();

		$processLock = new ProcessLock('url-index');

		if ($processLock->check())
		{
			$button = new CustomButton('<button id="build_url_index" data-state="1" disabled
			type="button" class="btn btn-light btn-small btn-restore hasTooltip" title="Generate">
				<i class="fa fa-spin fa-refresh"></i>
				<span class="hidden-xs">' . JText::_('COM_DISTYMAN_SEO_BUTTON_BUILDING_URL_INDEX_LABEL') . '</span>
			</button>'
			);
		}
		else
		{
			$button = new CustomButton('<button id="build_url_index" data-state="0"
			type="button" class="btn btn-default btn-small btn-restore hasTooltip" title="Generate">
				<i class="fa fa-refresh"></i>
				<span class="hidden-xs">' . JText::_('COM_DISTYMAN_SEO_BUTTON_BUILD_URL_INDEX_LABEL') . '</span>
			</button>'
			);
		}

		$bar->appendButton($button);

		$config = ConfigHelper::getInstance('com_distyman_seo');

		if ($config->getBool('sitemaps.enable_sitemap', true))
		{
			$bar->appendButton(new CustomButton('<button id="generate_sitemap"
			type="button" class="btn btn-default btn-small btn-restore hasTooltip" title="Generate">
				<i class="fa fa-refresh"></i>
				<span class="hidden-xs">' . JText::_('COM_DISTYMAN_SEO_BUTTON_GENERATE_SITEMAP_LABEL') . '</span>
			</a>'));
		}

		$bar->appendButton(new CustomButton('<button id=\"reset_config\" 
			onclick="if (confirm(\'Are you sure you want to reset the configuration. This action can not be undone\')) { Joomla.submitbutton(\'config.reset\'); }"
			type="button" class="btn btn-default btn-small btn-restore hasTooltip" title=\"Generate\">
			<i class=\"fa fa-refresh\"></i>
			<span class=\"hidden-xs\">' . JText::_('COM_DISTYMAN_SEO_BUTTON_RESET_CONFIG_SITEMAP_LABEL') . '</span>
			</button>'));
	}
}
