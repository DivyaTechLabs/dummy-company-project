<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty (https://www.codeacious.tech) <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @ref         administrator/components/com_rsfirewall/views/folders/view.html.php
 */

// No direct access.
defined('_JEXEC') or die('Restricted access');

use Distyman\RSFirewall\Helper\RSFHelper;

/**
 * View to select files/folders
 *
 * @since  2.4.0
 */
class Distyman_RsFirewallViewFolders extends SellaciousView
{
	/**
	 * @var   string[]
	 *
	 * @since  2.4.0
	 */
	protected $elements;

	/**
	 * @var   array
	 *
	 * @since  2.4.0
	 */
	protected $folders;

	/**
	 * @var   array
	 *
	 * @since  2.4.0
	 */
	protected $files;

	/**
	 * @var   integer
	 *
	 * @since  2.4.0
	 */
	protected $allowFolders;

	/**
	 * @var   integer
	 *
	 * @since  2.4.0
	 */
	protected $allowFiles;

	/**
	 * @var  string
	 *
	 * @since  2.4.0
	 */
	protected $name;

	/**
	 * @var  string
	 *
	 * @since  2.4.0
	 */
	protected $previous;

	/**
	 * @var  string
	 *
	 * @since  2.4.0
	 */
	protected $path;

	/**
	 * Display the view
	 *
	 * @param   string  $tpl  The name of the template file to parse; automatically searches through the template paths.
	 *
	 * @return  mixed
	 *
	 * @since    2.4.0
	 */
	public function display($tpl = null)
	{
		if (!RSFHelper::isEnabled())
		{
			$this->app->enqueueMessage(JText::_('COM_DISTYMAN_RSFIREWALL_NOT_INSTALLED'), 'error');
			$this->app->redirect(JRoute::_('index.php?option=com_sellacious&view=setting&subcontext=security', false));

			return false;
		}

		$user = JFactory::getUser();

		if (!$user->authorise('core.admin', 'com_rsfirewall'))
		{
			$app = JFactory::getApplication();

			$app->enqueueMessage(JText::_('JERROR_ALERTNOAUTHOR'), 'error');
			$app->redirect(JRoute::_('index.php?option=com_sellacious&view=setting&subcontext=security', false));

			return false;
		}

		/** @var RsfirewallModelFolders $model */
		$model = JModelLegacy::getInstance('Folders', 'RsfirewallModel');

		$this->name     = $model->getName();
		$this->elements = $model->getElements();
		$this->previous = $model->getPrevious();
		$this->folders  = $model->getFolders();
		$this->files    = $model->getFiles();
		$this->path     = $model->getPath();

		$this->allowFolders = $model->getAllowFolders();
		$this->allowFiles   = $model->getAllowFiles();

		return parent::display($tpl);
	}

	/**
	 * Add the page title and toolbar.
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function addToolbar()
	{
		$this->app->input->set('tmpl', 'component');
	}
}
