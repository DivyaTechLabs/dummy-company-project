<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Ruchit Parikh <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Sellacious\SEO\Google\TagManager;

use Joomla\Utilities\ArrayHelper;
use Sellacious\SEO\Google\GoogleTagManager;
use Exception;
use Sellacious\Config\ConfigHelper;

/**
 * Workspace handler class
 *
 * @since   2.5.3
 */
class WorkspaceHelper
{
	/**
	 * Get all registered stored trigger configurations for active workspace
	 *
	 * @return  array
	 *
	 * @since   2.5.3
	 */
	public static function getGTMTriggersConfigurations()
	{
		$config = ConfigHelper::getInstance('com_distyman_seo', 'tagmanager');

		if ($config->get('active.account_id') && $config->get('active.container_id') && $config->get('active.workspace_id'))
		{
			$key = sprintf('accounts.%s.containers.%s.workspaces.%s.triggers', $config->get('active.account_id') , $config->get('active.container_id'), $config->get('active.workspace_id'));

			return ArrayHelper::fromObject($config->get($key, []));
		}

		return [];
	}

	/**
	 * Get created GTM trigger information from database
	 *
	 * @param   string  $accountPath    The account path
	 * @param   string  $containerPath  The container path
	 * @param   string  $workspacePath  The workspace path
	 * @param   string  $trigger        The trigger key which needs to be searched
	 *
	 * @return  array
	 *
	 * @throws  Exception
	 *
	 * @since   2.5.3
	 */
	public static function getTriggerTags($accountPath, $containerPath, $workspacePath, $trigger)
	{
		$config = ConfigHelper::getInstance('com_distyman_seo', 'tagmanager');

		return ArrayHelper::fromObject($config->get(sprintf('accounts.%s.containers.%s.workspaces.%s.triggers.%s.tags', $accountPath, $containerPath, $workspacePath, $trigger), []));
	}

	/**
	 * Store created GTM trigger information in database
	 *
	 * @param   string  $accountPath    The account path
	 * @param   string  $containerPath  The container path
	 * @param   string  $workspacePath  The workspace path
	 * @param   string  $trigger        The trigger key which needs to be stored
	 * @param   array   $gtmConfigs     The gtm configs that are created for given trigger
	 *
	 * @return  boolean
	 *
	 * @throws  Exception
	 *
	 * @since   2.5.3
	 */
	public static function storeTrigger($accountPath, $containerPath, $workspacePath, $trigger, $gtmConfigs)
	{
		$config = ConfigHelper::getInstance('com_distyman_seo', 'tagmanager');
		$key    = sprintf('accounts.%s.containers.%s.workspaces.%s.triggers.%s', $accountPath, $containerPath, $workspacePath, $trigger);

		$config->set($key, ['path' => $gtmConfigs['path'], 'tags' => []]);
		$config->store();

		return true;
	}

	/**
	 * Sync tags in triggers
	 *
	 * @param   string  $accountPath    The account path
	 * @param   string  $containerPath  The container path
	 * @param   string  $workspacePath  The workspace path
	 * @param   string  $trigger        The trigger key which needs to be updated
	 * @param   array   $tags           List of tag paths that needs to be added
	 *
	 * @return  boolean
	 *
	 * @throws  Exception
	 *
	 * @since   2.5.3
	 */
	public static function syncTagsWithTrigger($accountPath, $containerPath, $workspacePath, $trigger, $tags)
	{
		$config = ConfigHelper::getInstance('com_distyman_seo', 'tagmanager');
		$key    = sprintf('accounts.%s.containers.%s.workspaces.%s.triggers.%s', $accountPath, $containerPath, $workspacePath, $trigger);

		if ($config->get($key))
		{
			$config->set($key . '.tags', $tags);
			$config->store();

			return true;
		}

		return false;
	}

	/**
	 * Remove GTM trigger from database
	 *
	 * @param   string  $accountPath    The account path
	 * @param   string  $containerPath  The container path
	 * @param   string  $workspacePath  The workspace path
	 * @param   string  $trigger        The trigger key which needs to be deleted
	 *
	 * @return  boolean
	 *
	 * @throws  Exception
	 *
	 * @since   2.5.3
	 */
	public static function removeTrigger($accountPath, $containerPath, $workspacePath, $trigger)
	{
		$config = ConfigHelper::getInstance('com_distyman_seo', 'tagmanager');
		$key    = sprintf('accounts.%s.containers.%s.workspaces.%s.triggers.%s', $accountPath, $containerPath, $workspacePath, $trigger);

		if ($config->get($key))
		{
			$config->getParams()->remove($key);
			$config->store();

			return true;
		}

		return false;
	}

	/**
	 * Set new active workspace
	 *
	 * @param   string  $accountPath    The account path
	 * @param   string  $containerPath  The container path
	 * @param   string  $workspacePath  The workspace path
	 *
	 * @return  boolean
	 *
	 * @throws  Exception
	 *
	 * @since   2.5.3
	 */
	public static function setActiveWorkspace($accountPath, $containerPath, $workspacePath)
	{
		$config = ConfigHelper::getInstance('com_distyman_seo', 'tagmanager');

		$config->set(sprintf('accounts.%s.containers.%s.workspaces.%s', $accountPath, $containerPath, $workspacePath), ['triggers' => []]);

		$triggers = ArrayHelper::fromObject($config->get(sprintf('accounts.%s.containers.%s.workspaces.%s.triggers', $config->get('active.account_id'), $config->get('active.container_id'), $config->get('active.workspace_id'))));

		foreach ($triggers as $key => $trigger)
		{
			$key = sprintf('accounts.%s.containers.%s.workspaces.%s.triggers.%s', $accountPath, $containerPath, $workspacePath, $key);

			$config->set($key . '.path', str_replace($config->get('active.workspace_id'), $workspacePath, $trigger['path']));

			foreach ($trigger['tags'] as $tagId => $tag)
			{
				$config->set(sprintf($key . '.tags.%s', $tagId), str_replace($config->get('active.workspace_id'), $workspacePath, $tag));
			}
		}

		$config->set('active', ['account_id' => $accountPath, 'container_id' => $containerPath, 'workspace_id' => $workspacePath]);
		$config->store();

		$container = GoogleTagManager::getInstance()->getResource($containerPath);

		if (isset($container['publicId']))
		{
			$config = ConfigHelper::getInstance('com_distyman_seo', 'tagmanager');

			$config->set(sprintf('accounts.%s.containers.%s.gtmcode', $accountPath, $containerPath), $container['publicId']);

			$config->store();
		}

		return true;
	}
}
