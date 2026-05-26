<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
defined('_JEXEC') or die;

use Joomla\CMS\Response\JsonResponse;
use Sellacious\Config\ConfigHelper;
use Sellacious\Search\IndexHelper;

/**
 * Questions list controller class
 *
 * @since   2.4.0
 */
class SellaciousControllerSearch extends SellaciousControllerBase
{
	/**
	 * Start the import job via suitable interface
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function buildIndex()
	{
		try
		{
			if (!$this->checkToken('post', false))
			{
				throw new Exception(JText::_('JINVALID_TOKEN_NOTICE'));
			}

			$tmp = JFactory::getConfig()->get('tmp_path');

			if (file_exists($tmp . '/.index-lock'))
			{
				throw new Exception('Indexing process in already running');
			}

			if (ConfigHelper::hasCli() && ConfigHelper::hasExec())
			{
				$filename = JFactory::getDate()->format('YmdHis');
				$path     = $tmp . '/search-index-' . $filename . '.log';

				$php     = $this->app->get('php_executable');
				$script  = escapeshellarg(JPATH_SELLACIOUS . '/cli/sellacious_indexer.php');
				$command = "{$php} {$script}";

				$this->app->getSession()->set('sellacious.indexer_log', $path);

				IS_WIN ? shell_exec("{$command} --out={$path}") : shell_exec("{$command} > {$path} 2> {$path} & echo \$!");

				echo new JResponseJson(true, 'Indexing started');
			}
			else
			{
				set_time_limit(0);

				IndexHelper::createIndex();

				echo new JResponseJson(true, 'Indexing completed');
			}
		}
		catch (Exception $e)
		{
			echo new JResponseJson($e);
		}

		$this->app->close();
	}

	/**
	 * Start the import job via suitable interface
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function checkIndex()
	{
		$path = $this->app->getSession()->get('sellacious.indexer_log');

		if (!$path)
		{
			echo new JsonResponse(null);

			return;
		}

		$tmp = JFactory::getConfig()->get('tmp_path');

		if (file_exists($tmp . '/.index-lock'))
		{
			echo new JsonResponse(true);

			return;
		}

		if (file_exists($path) && strlen($message = @file_get_contents($path)))
		{
			echo new JsonResponse(false, 'Index building finished');
		}
		else
		{
			echo new JsonResponse(false, 'Index building finished');
		}

		$this->app->getSession()->set('sellacious.indexer_log', null);

		$this->app->close();
	}
}
