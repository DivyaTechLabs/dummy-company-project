<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Ruchit Parikh <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

defined('_JEXEC') or die;

use Sellacious\SEO\Google\GoogleTagManager;
use Sellacious\SEO\Google\TagManager\WorkspaceHelper;

/**
 * Gtm api handler class
 *
 * @since  2.5.3
 */
class DistymanSeoControllerGtm extends SellaciousControllerBase
{
	/**
	 * Publish current active workspace
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.5.3
	 */
	public function publishWorkspace()
	{
		try
		{
			JSession::checkToken('request') or jexit(JText::_('JINVALID_TOKEN'));
			$data = $this->input->get('jform', array(), 'array');

			$account    = isset($data['tagmanager']['account_id']) ? $data['tagmanager']['account_id'] : '';
			$container  = isset($data['tagmanager']['container_id']) ? $data['tagmanager']['container_id'] : '';
			$workspace  = isset($data['tagmanager']['workspace_id']) ? $data['tagmanager']['workspace_id'] : '';
			$tagManager = GoogleTagManager::getInstance();

			$res = $tagManager->publishWorkspace($workspace);

			WorkspaceHelper::setActiveWorkspace($account, $container, $res['newWorkspacePath']);

			$this->app->setUserState('newWorkspace', $res['newWorkspacePath']);
			$this->setRedirect(JRoute::_('index.php?option=com_distyman_seo&view=config', false), JText::sprintf('COM_DISTYMAN_SEO_TAG_MANAGER_WORKSPACE_PUBLISH_SUCCESS'));
		}
		catch (Exception $e)
		{
			$this->setRedirect(JRoute::_('index.php?option=com_distyman_seo&view=config', false), $e->getMessage(), 'error');
		}
	}
}
