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
use Sellacious\SEO\Google\TagManager\TriggersCollection;
use Sellacious\SEO\Google\TagManager\WorkspaceHelper;

/**
 * Gtm api handler class
 *
 * @since  2.5.3
 */
class DistymanSeoControllerGtm extends SellaciousControllerBase
{
	/**
	 * Get list of accounts from Google tag manager for cur connected user
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.5.3
	 */
	public function accounts()
	{
		$tagManager = GoogleTagManager::getInstance();
		$page       = $this->input->getString('page');

		$data     = $tagManager->getAccounts($page);
		$accounts = array_map(
			function ($account)
			{
				return array('id' => $account['path'], 'title' => $account['name']);
			},
			$data['account']
		);

		echo new JResponseJson(array('collection' => $accounts, 'page' => isset($data['nextPageToken']) ? $data['nextPageToken'] : ''));

		$this->app->close();
	}

	/**
	 * Get account info from Google tag manager for cur connected user
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.5.3
	 */
	public function accountInfo()
	{
		$path = $this->input->getString('id');
		$data = GoogleTagManager::getInstance()->getResource($path);

		echo new JResponseJson(array('id' => $data['path'], 'title' => $data['name']));

		$this->app->close();
	}

	/**
	 * Get list of containers from Google tag manager for cur selected account
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.5.3
	 */
	public function containers()
	{
		$tagManager  = GoogleTagManager::getInstance();
		$accountPath = $this->input->getString('account');
		$page        = $this->input->getString('page');

		$data     = $tagManager->getContainers($accountPath, $page);
		$containers = array_map(
			function ($container)
			{
				return array('id' => $container['path'], 'title' => $container['publicId']);
			},
			$data['container']
		);

		echo new JResponseJson(array('collection' => $containers, 'page' => isset($data['nextPageToken']) ? $data['nextPageToken'] : ''));

		$this->app->close();
	}

	/**
	 * Get container info from Google tag manager for cur connected user
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.5.3
	 */
	public function containerInfo()
	{
		$path = $this->input->getString('id');
		$data = GoogleTagManager::getInstance()->getResource($path);

		echo new JResponseJson(array('id' => $data['path'], 'title' => $data['publicId']));

		$this->app->close();
	}

	/**
	 * Get list of workspaces from Google tag manager for cur selected container
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.5.3
	 */
	public function workspaces()
	{
		$tagManager    = GoogleTagManager::getInstance();
		$containerPath = $this->input->getString('container');
		$page          = $this->input->getString('page');

		$data       = $tagManager->getWorkspaces($containerPath, $page);
		$workspaces = array_map(
			function ($workspace)
			{
				return array('id' => $workspace['path'], 'title' => $workspace['name']);
			},
			$data['workspace']
		);

		echo new JResponseJson(array('collection' => $workspaces, 'page' => isset($data['nextPageToken']) ? $data['nextPageToken'] : ''));

		$this->app->close();
	}

	/**
	 * Get workspace info from Google tag manager for cur connected container
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.5.3
	 */
	public function workspaceInfo()
	{
		$path = $this->input->getString('id');
		$data = GoogleTagManager::getInstance()->getResource($path);

		echo new JResponseJson(array('id' => $data['path'], 'title' => $data['name']));

		$this->app->close();
	}

	/**
	 * Get tags info from Google tag manager for cur connected workspace
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.5.3
	 */
	public function tags()
	{
		$tagManager    = GoogleTagManager::getInstance();
		$workspacePath = $this->input->getString('workspace');
		$page          = $this->input->getString('page');

		$data = $tagManager->getTags($workspacePath, $page);
		$tags = array_map(
			function ($tag)
			{
				return array('id' => $tag['path'], 'title' => $tag['name']);
			},
			$data['tag']
		);

		echo new JResponseJson(array('collection' => $tags, 'page' => isset($data['nextPageToken']) ? $data['nextPageToken'] : ''));

		$this->app->close();
	}

	/**
	 * Get tag info from Google tag manager for cur connected workspace
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.5.3
	 */
	public function tagInfo()
	{
		$paths = $this->input->getString('ids');

		$data = array_map(
			function ($path)
			{
				$tag = GoogleTagManager::getInstance()->getResource($path);

				return array('id' => $tag['path'], 'title' => $tag['name']);
			},
			$paths
		);

		echo new JResponseJson(['collection' => array_filter($data)]);

		$this->app->close();
	}

	/**
	 * Enable/disable GTM Trigger
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.5.3
	 */
	public function updateTrigger()
	{
		JSession::checkToken('request') or jexit(JText::_('JINVALID_TOKEN'));

		$account    = $this->input->getString('account');
		$container  = $this->input->getString('container');
		$workspace  = $this->input->getString('workspace');
		$triggerKey = $this->input->getString('trigger');
		$toEnable   = $this->input->getBool('enabled');
		$tagManager = GoogleTagManager::getInstance();
		$trigger    = TriggersCollection::getInstance()->findByKey($triggerKey);

		if ($toEnable)
		{
			$res = $tagManager->createTrigger($workspace, $trigger);

			WorkspaceHelper::storeTrigger($account, $container, $workspace, $triggerKey, $res);
		}
		else
		{
			if (!$trigger->isEnabled())
			{
				throw new Exception(JText::sprintf('COM_DISTYMAN_SEO_TAG_MANAGER_TRIGGER_NOT_FOUND', $trigger->getLabel()));
			}

			$tagManager->deleteTrigger($trigger);

			WorkspaceHelper::removeTrigger($account, $container, $workspace, $triggerKey);
		}

		echo new JResponseJson(array('message' => JText::sprintf('COM_DISTYMAN_SEO_TAG_MANAGER_TRIGGER_UPDATE_SUCCESS', $trigger->getLabel())));

		$this->app->close();
	}

	/**
	 * Update GTM Tag
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.5.3
	 */
	public function updateTags()
	{
		JSession::checkToken('request') or jexit(JText::_('JINVALID_TOKEN'));

		$account    = $this->input->getString('account');
		$container  = $this->input->getString('container');
		$workspace  = $this->input->getString('workspace');
		$triggerKey = $this->input->getString('trigger');
		$trigger    = TriggersCollection::getInstance()->findByKey($triggerKey);
		$tagKeys    = array_filter(explode(',', $this->input->getString('tags')));
		$tagManager = GoogleTagManager::getInstance();
		$tagsInDb   = WorkspaceHelper::getTriggerTags($account, $container, $workspace, $triggerKey);

		foreach (array_diff($tagKeys, $tagsInDb) as $tagKey)
		{
			$tagManager->addTriggerInTag($tagKey, $trigger);
		}

		foreach (array_diff($tagsInDb, $tagKeys) as $tagKey)
		{
			$tagManager->removeTriggerFromTag($tagKey, $trigger);
		}

		WorkspaceHelper::syncTagsWithTrigger($account, $container, $workspace, $triggerKey, $tagKeys);

		$this->app->close();
	}
}
