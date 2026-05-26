<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Sounak Biswas <hello@codeacious.tech> - https://www.codeacious.tech
 */
// No direct access to this file

use Sellacious\Config\ConfigHelper;
use Sellacious\Process\ProcessLock;
use Sellacious\SEO\Indexing\UrlIndexHelper;

defined('_JEXEC') or die('Restricted access');

class DistymanSeoControllerUrlindex extends SellaciousControllerForm
{
	/**
	 * @var		string	The name of the list view related to this
	 *
	 * @since   2.4.4
	 */
	protected $view_list = 'urlindex';

	/**
	 * @var		string	The prefix to use with controller messages
	 *
	 * @since   2.4.4
	 */
	protected $text_prefix = 'COM_DISTYMAN_SEO';

	/**
	 * @var     string
	 *
	 * @since   2.4.4
	 */
	protected $option = 'com_distyman_seo';

	/**
	 * Generate sitemaps action
	 *
	 * @return  void
	 *
	 * @since   2.4.4
	 */
	public function generate()
	{
		try
		{
			$urlIndexHelper = UrlIndexHelper::getInstance();

			if (ConfigHelper::hasCli() && ConfigHelper::hasExec())
			{
				$urlIndexHelper->executeCli(JFactory::getUser()->id);

				echo new JResponseJson(true, JText::_($this->text_prefix . '_URL_INDEXING_STARTED_SUCCESSFULLY'));
			}
			else
			{
				$urlIndexHelper->build(false);

				echo new JResponseJson(true, JText::_($this->text_prefix . '_URL_INDEX_GENERATED_SUCCESSFULLY'));
			}
		}
		catch (Exception $e)
		{
			echo new JResponseJson($e);
		}
	}

	/**
	 * Method to check current cache rebuild status
	 *
	 * @return  void
	 *
	 * @since   2.4.4
	 */
	public function checkRebuildStatus()
	{
		$processLock = new ProcessLock('url-index');

		if ($processLock->check())
		{
			echo new JResponseJson(2, 'Indexer is running');
		}
		else
		{
			echo new JResponseJson(1, 'Indexer is not running');
		}

		jexit();
	}
}
