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

/**
 * Installer Controller
 *
 * @since   1.0.0
 */
class SellaciousController extends JControllerLegacy
{
	/**
	 * Method to display a view.
	 *
	 * @param   boolean     $cacheable  If true, the view output will be cached
	 * @param   array|bool  $urlparams  An array of safe url parameters and their variable types,
	 *                                  for valid values see {@link JFilterInput::clean()}.
	 *
	 * @return  JControllerLegacy  This object to support chaining.
	 *
	 * @throws  Exception
	 *
	 * @since   1.5
	 */
	public function display($cacheable = false, $urlparams = false)
	{
		jimport('sellacious.loader');

		// Redirect to backoffice if the backoffice and sellacious library are installed
		// Todo: Also check if version is matching for core and extended packages.

		$e = $this->getVersion('pkg_sellacious_extended');
		$c = $this->getVersion('pkg_sellacious');

		if ($e && $c && version_compare($e, $c, 'eq') && class_exists('SellaciousHelper'))
		{
			$app    = JFactory::getApplication();
			$launch = $app->input->getInt('redirect');
			$auto   = $app->input->getInt('auto_redirect');
			$config = ConfigHelper::getInstance('sellacious', 'application');

			if ($auto)
			{
				$config->set('auto_redirect_backoffice', 1);

				$config->store();
			}

			if ($launch === null)
			{
				$launch = $config->get('auto_redirect_backoffice', 0);
			}

			if ($launch)
			{
				$app->redirect(JUri::root(true) . '/' . JPATH_SELLACIOUS_DIR);
			}

			$this->input->set('view', 'install');
			$this->input->set('layout', 'installed');
		}
		elseif ($this->input->getMethod() == 'POST')
		{
			// Convert to GET request method
			$this->setRedirect(JRoute::_('index.php?option=com_sellacious', false));

			return $this;
		}
		else
		{

			$this->input->set('view', 'install');
			$this->input->set('layout', null);
		}

		return parent::display();
	}

	/**
	 * Start downloading file and redirect to install progress page.
	 *
	 * @return  bool
	 *
	 * @since   1.0.0
	 */
	public function install()
	{
		// Build URL to package containing the backoffice and library which are not included in the JED installer.
		if (!file_exists(__DIR__ . '/sellacious.xml'))
		{
			JLog::add('Missing Manifest file. Reinstall Sellacious', JLog::CRITICAL, 'jerror');

			return false;
		}

		$xml = simplexml_load_file(__DIR__ . '/sellacious.xml');

		if ($xml instanceof SimpleXMLElement)
		{
			$ver         = $xml->xpath('/extension/version');
			$version     = (string) reset($ver);
			$install_url = "https://www.sellacious.com/release/installer/pkg_sellacious_extended_v$version.zip";
		}
		else
		{
			JLog::add('Invalid Manifest file. Reinstall Sellacious', JLog::CRITICAL, 'jerror');

			return false;
		}

		// Call the installer directly, we may later copy here to adapt to our need later.
		JModelLegacy::addIncludePath(JPATH_BASE . '/components/com_installer/models');

		/** @var  InstallerModelInstall  $model */
		$model = $this->getModel('install', 'InstallerModel');

		// Load installer language
		JFactory::getLanguage()->load('com_installer', JPATH_ADMINISTRATOR);

		$this->input->set('installtype', 'url');
		$this->input->set('install_url', $install_url);

		set_time_limit(0);

		if ($model->install())
		{
			$this->setMessage(JText::_('COM_SELLACIOUS_INSTALL_INSTALLATION_COMPLETE'), 'success');
			$this->setRedirect(JRoute::_('index.php?option=com_sellacious&view=install&layout=installed', false));
		}
		else
		{
			$this->setRedirect(JRoute::_('index.php?option=com_sellacious&view=install', false));
		}

		return true;
	}

	/**
	 * Method to reset the sellacious installation to its initial state removing any user data and files.
	 *
	 * @return  bool
	 *
	 * @since   1.3.2
	 */
	public function reset()
	{
		JSession::checkToken() or jexit('Invalid Token');

		$this->setRedirect(JRoute::_('index.php?option=com_sellacious', false));

		try
		{
			// Allow only super administrators
			/** @var  $model  SellaciousModelInstall */
			$model  = $this->getModel('Install', 'SellaciousModel');
			$me     = JFactory::getUser();
			$sample = $this->input->post->get('sample_data');

			// Use Joomla access in cms backend
			if (!$me->authorise('core.admin'))
			{
				throw new Exception(JText::_('COM_SELLACIOUS_INSTALL_RESET_DENIED'));
			}

			$model->reset();

			if ($sample)
			{
				$model->installSample($sample);
				$this->setMessage(JText::_('COM_SELLACIOUS_INSTALL_SAMPLE_INSTALL_SUCCESS'), 'success');
			}
			else
			{
				$this->setMessage(JText::_('COM_SELLACIOUS_INSTALL_RESET_SUCCESS'), 'success');
			}
		}
		catch (Exception $e)
		{
			JLog::add($e->getMessage(), JLog::WARNING, 'jerror');

			return false;
		}

		return true;
	}

	/**
	 * Get element version
	 *
	 * @param   string  $element
	 *
	 * @return  string
	 *
	 * @since   1.7.3
	 */
	protected function getVersion($element)
	{
		$table  = JTable::getInstance('Extension');
		$config = array(
			'type'      => 'package',
			'element'   => $element,
			'client_id' => 0,
		);
		$table->load($config);

		if ($table->get('extension_id'))
		{
			$cache = json_decode($table->get('manifest_cache'));

			if (is_object($cache) && isset($cache->version))
			{
				return $cache->version;
			}
		}

		return null;
	}
}
