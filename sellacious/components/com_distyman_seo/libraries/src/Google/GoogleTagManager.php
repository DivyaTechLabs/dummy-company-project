<?php

/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Ruchit Parikh <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Sellacious\SEO\Google;

use Exception;
use JText;
use Sellacious\SEO\Google\TagManager\Triggers\AbstractTrigger;
use JCache;
use JFactory;
use Sellacious\Media\File\MediaFileHelper;

/**
 * Handle all api communications of google tag manager
 *
 * @since   2.5.3
 */
class GoogleTagManager
{
	const CACHE_ID = 'com_distyman_seo.gtm';

	/**
	 * @var     JCache
	 *
	 * @since   2.5.3
	 */
	protected $cache;

	/**
	 * @var   AuthorizedGoogleClient
	 *
	 * @since   2.5.3
	 */
	protected AuthorizedGoogleClient $client;

	/**
	 * @var   static
	 *
	 * @since   2.5.3
	 */
	protected static $instance;

	/**
	 * Get singleton instance
	 *
	 * @return  static
	 *
	 * @since   2.5.3
	 */
	public static function getInstance()
	{
		if (static::$instance)
		{
			return static::$instance;
		}

		return static::$instance = new static;
	}

	/**
	 * @since   2.5.3
	 */
	private function __construct()
	{
		$keys         = MediaFileHelper::getFiles('com_distyman_seo/config', '1', 'api_keys');
		$this->client = new AuthorizedGoogleClient(new KeyManager('com_distyman_seo.google.expired', $keys));

		$jcf = JFactory::getConfig();

		if ($jcf->get('caching') >= 1)
		{
			$this->cache = JCache::getInstance('output', array('caching' => true));
		}
	}

	/**
	 * Get cur user's accounts list
	 *
	 * @param   int  $page  The page token in pagination
	 *
	 * @return  array
	 *
	 * @throws   \Exception
	 *
	 * @since   2.5.3
	 */
	public function getAccounts($page = 0)
	{
		$params = array();

		if ($page !== 0)
		{
			$params = array('pageToken' => $page);
		}

		$accounts = $this->client
			->setScopes(['https://www.googleapis.com/auth/tagmanager.edit.containers'])
			->get('/tagmanager/v2/accounts', $params);

		return $accounts ?: ['account' => []];
	}

	/**
	 * Get cur user's any accessible item resource based on full path
	 *
	 * @param   string  $path  The path to retrieve resource
	 *
	 * @return  array
	 *
	 * @throws   \Exception
	 *
	 * @since   2.5.3
	 */
	public function getResource($path)
	{
		if ($this->cache && $this->cache->get($path, static::CACHE_ID))
		{
			return $this->cache->get($path, static::CACHE_ID);
		}

		$data = $this->client
			->setScopes(['https://www.googleapis.com/auth/tagmanager.edit.containers'])
			->get('/tagmanager/v2/' . $path);

		if ($this->cache)
		{
			$this->cache->store($data, $path, static::CACHE_ID);
		}

		return $data;
	}

	/**
	 * Get given account's containers list
	 *
	 * @param   string  $accountPath  The account path
	 * @param   int     $page         The page token in pagination
	 *
	 * @return  array
	 *
	 * @throws   \Exception
	 *
	 * @since   2.5.3
	 */
	public function getContainers($accountPath, $page = 0)
	{
		$params = array();

		if ($page !== 0)
		{
			$params = array('pageToken' => $page);
		}

		$containers = $this->client
			->setScopes(['https://www.googleapis.com/auth/tagmanager.edit.containers'])
			->get("/tagmanager/v2/$accountPath/containers", $params);

		return $containers ?: ['container' => []];
	}

	/**
	 * Get list of workspaces for given container
	 *
	 * @param   string  $containerPath  The container path
	 * @param   int     $page           The page token in pagination
	 *
	 * @return  array
	 *
	 * @throws   \Exception
	 *
	 * @since   2.5.3
	 */
	public function getWorkspaces($containerPath, $page = 0)
	{
		$params = array();

		if ($page !== 0)
		{
			$params = array('pageToken' => $page);
		}

		$workspaces = $this->client
			->setScopes(['https://www.googleapis.com/auth/tagmanager.edit.containers'])
			->get("/tagmanager/v2/$containerPath/workspaces", $params);

		return $workspaces ?: ['workspace' => []];
	}

	/**
	 * Get list of tags for given workspace
	 *
	 * @param   string  $workspacePath  The workspace path
	 * @param   int     $page           The page token in pagination
	 *
	 * @return  array
	 *
	 * @throws   \Exception
	 *
	 * @since   2.5.3
	 */
	public function getTags($workspacePath, $page = 0)
	{
		$params = array();

		if ($page !== 0)
		{
			$params = array('pageToken' => $page);
		}

		$tags = $this->client
			->setScopes(['https://www.googleapis.com/auth/tagmanager.edit.containers'])
			->get("/tagmanager/v2/$workspacePath/tags", $params);

		return $tags ?: ['tag' => []];
	}

	/**
	 * Create a new trigger on GTM account
	 *
	 * @param   string           $workspacePath  The workspace path
	 * @param   AbstractTrigger  $trigger        The trigger that needs to be created
	 *
	 * @return  array
	 *
	 * @throws   \Exception
	 *
	 * @since   2.5.3
	 */
	public function createTrigger($workspacePath, AbstractTrigger $trigger)
	{
		return $this->client
			->setScopes(['https://www.googleapis.com/auth/tagmanager.edit.containers'])
			->post("/tagmanager/v2/$workspacePath/triggers", $trigger->getConfigurations());
	}

	/**
	 * Delete a trigger on GTM account
	 *
	 * @param   AbstractTrigger  $trigger  The trigger that needs to be deleted
	 *
	 * @return  boolean
	 *
	 * @throws   \Exception
	 *
	 * @since   2.5.3
	 */
	public function deleteTrigger(AbstractTrigger $trigger)
	{
		foreach ($trigger->getTags() as $tag)
		{
			$this->removeTriggerFromTag($tag, $trigger);
		}

		$this->client
			->setScopes(['https://www.googleapis.com/auth/tagmanager.edit.containers'])
			->delete('/tagmanager/v2/' . $trigger->getGTMId());

		return true;
	}

	/**
	 * Add a trigger in tag for forwarding data
	 *
	 * @param   string           $tagPath  The tag path
	 * @param   AbstractTrigger  $trigger  The trigger to add in tag
	 *
	 * @return  array
	 *
	 * @throws   \Exception
	 *
	 * @since   2.5.3
	 */
	public function addTriggerInTag($tagPath, AbstractTrigger $trigger)
	{
		$tag     = $this->getResource($tagPath);
		$trigger = $this->getResource($trigger->getGTMId());

		$tag['firingTriggerId'][] = $trigger['triggerId'];

		$data = $this->client
			->setScopes(['https://www.googleapis.com/auth/tagmanager.edit.containers'])
			->put('/tagmanager/v2/' . $tagPath, $tag);

		if ($this->cache)
		{
			$this->cache->store($data, $tagPath, static::CACHE_ID);
		}

		return $data;
	}

	/**
	 * Remove a trigger from tag for forwarding data
	 *
	 * @param   string           $tagPath  The tag path
	 * @param   AbstractTrigger  $trigger  The trigger to remove from tag
	 *
	 * @return  array
	 *
	 * @throws   \Exception
	 *
	 * @since   2.5.3
	 */
	public function removeTriggerFromTag($tagPath, AbstractTrigger $trigger)
	{
		$tag     = $this->getResource($tagPath);
		$trigger = $this->getResource($trigger->getGTMId());

		$tag['firingTriggerId'] = array_values(array_filter(
			isset($tag['firingTriggerId']) ? $tag['firingTriggerId'] : [],
			function ($gtmId) use ($trigger)
			{
				return $gtmId != $trigger['triggerId'];
			}
		));

		$data = $this->client
			->setScopes(['https://www.googleapis.com/auth/tagmanager.edit.containers'])
			->put('/tagmanager/v2/' . $tagPath, $tag);

		if ($this->cache)
		{
			$this->cache->store($data, $tagPath, static::CACHE_ID);
		}

		return $data;
	}

	/**
	 * Publish a workspace
	 *
	 * @param   string  $workspacePath  The workspace path
	 *
	 * @return  array
	 *
	 * @throws   \Exception
	 *
	 * @since   2.5.3
	 */
	public function publishWorkspace($workspacePath)
	{
		$workspace = $this->getResource($workspacePath);

		$res = $this->client
			->setScopes(['https://www.googleapis.com/auth/tagmanager.edit.containerversions'])
			->post("/tagmanager/v2/$workspacePath:create_version", array('name' => $workspace['name'], 'notes' => isset($workspace['description']) ? $workspace['description'] : ''));

		if (isset($res['syncStatus']['mergeConflict']) && $res['syncStatus']['mergeConflict'])
		{
			throw new Exception(JText::sprintf('COM_DISTYMAN_SEO_TAG_MANAGER_WORKSPACE_PUBLISH_MERGE_CONFLICTS'));
		}

		$this->client
			->setScopes(['https://www.googleapis.com/auth/tagmanager.publish'])
			->post('/tagmanager/v2/' . $res['containerVersion']['path'] . ':publish', ['name' => $res['containerVersion']['name']]);

		if (!isset($res['newWorkspacePath']))
		{
			// If in case its deleted as not default workspace we need to create new in same manner for seamless experience
			$newWorkspace = $this->client
				->setScopes(['https://www.googleapis.com/auth/tagmanager.edit.containers'])
				->post('/tagmanager/v2/' . $res['containerVersion']['container']['path'] . '/workspaces', ['name' => $workspace['name']]);

			$res['newWorkspacePath'] = $newWorkspace['path'];
		}

		return $res;
	}
}
