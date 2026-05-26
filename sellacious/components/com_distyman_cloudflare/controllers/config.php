<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @copyright   Copyright (C) 2012-2020 Bhartiy Web Technologies. All rights reserved.
 * @license     SPL Sellacious Private License; see http://www.sellacious.com/spl.html
 * @author      Ruchit Parikh <info@bhartiy.com>
 */

use Distyman\CDN\Cloudflare\CloudflareHelper;
use Sellacious\Config\ConfigHelper;

defined('_JEXEC') or die;

/**
 * Config controller class
 *
 * @since   2.5.4
 */
class DistymanCloudflareControllerConfig extends SellaciousControllerForm
{
	/**
	 * @var		string	The prefix to use with controller messages
	 *
	 * @since   2.5.4
	 */
	protected $text_prefix = 'COM_DISTYMAN_CLOUDFLARE_CONFIG';

	/**
	 * Purge all cache in connected cloudflare account for site domain
	 *
	 * @since   2.5.4
	 */
	public function purge()
	{
		JSession::checkToken() or jexit(JText::_('JINVALID_TOKEN'));

		if (!CloudflareHelper::canConnect())
		{
			throw new Exception(JText::sprintf('COM_DISTYMAN_CLOUDFLARE_CONIG_INVALID_CREDENTIALS_ERROR'));
		}

		$config     = ConfigHelper::getInstance('com_sellacious', 'security');
		$cloudflare = CloudflareHelper::getApi();

		$this->setRedirect(JRoute::_('index.php?option=com_sellacious&view=setting&layout=edit&subcontext=security', false));

		try
		{
			$cloudflare->purgeAll();

			$config->set('cloudflare.last_purged_at', JFactory::getDate()->format('F d, Y h:i A T'));
			$config->store();

			$this->setMessage(JText::_('COM_DISTYMAN_CLOUDFLARE_CONIG_PURGE_SUCCESS'));

			return true;
		}
		catch (Exception $e)
		{
			$this->setMessage(JText::sprintf('COM_DISTYMAN_CLOUDFLARE_CONIG_PURGE_FAILED', $e->getMessage()), 'error');

			return false;
		}
	}

	/**
	 * Purge all defined urls cache in connected cloudflare account for site domain
	 *
	 * @since   2.5.4
	 */
	public function purgeByUrl()
	{
		JSession::checkToken() or jexit(JText::_('JINVALID_TOKEN'));

		if (!CloudflareHelper::canConnect())
		{
			throw new Exception(JText::sprintf('COM_DISTYMAN_CLOUDFLARE_CONIG_INVALID_CREDENTIALS_ERROR'));
		}

		$data       = $this->app->input->getString('jform');
		$cloudflare = CloudflareHelper::getApi();

		$this->setRedirect(JRoute::_('index.php?option=com_sellacious&view=setting&layout=edit&subcontext=security', false));

		try
		{
			$urls = preg_split('/[\r\n]+/', $data['cloudflare']['purge_cache_by_url']);

			$cloudflare->purgeUrls(array_filter($urls));

			$this->setMessage(JText::_('COM_DISTYMAN_CLOUDFLARE_CONIG_PURGE_SUCCESS'));

			return true;
		}
		catch (Exception $e)
		{
			$this->setMessage(JText::sprintf('COM_DISTYMAN_CLOUDFLARE_CONIG_PURGE_FAILED', $e->getMessage()), 'error');

			return false;
		}
	}
}
