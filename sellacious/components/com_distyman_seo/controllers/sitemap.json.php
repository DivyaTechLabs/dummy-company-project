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
use Sellacious\SEO\Sitemap\SitemapBuilder;

defined('_JEXEC') or die('Restricted access');

class DistymanSeoControllerSitemap extends SellaciousControllerForm
{
	/**
	 * @var		string	The name of the list view related to this
	 *
	 * @since   2.4.5
	 */
	protected $view_list = 'sitemap';

	/**
	 * @var		string	The prefix to use with controller messages
	 *
	 * @since   2.4.5
	 */
	protected $text_prefix = 'COM_DISTYMAN_SEO';

	/**
	 * @var     string
	 *
	 * @since   2.4.5
	 */
	protected $option = 'com_distyman_seo';

	/**
	 * Generate sitemaps action
	 *
	 * @return  void
	 *
	 * @since   2.4.5
	 */
	public function generate()
	{
		try
		{
			$builder = SitemapBuilder::getInstance();

			$builder->build();

			echo new JResponseJson(true, JText::_($this->text_prefix . '_SITEMAP_GENERATED_SUCCESSFULLY'));
		}
		catch (Exception $e)
		{
			echo new JResponseJson($e);
		}
	}
}
