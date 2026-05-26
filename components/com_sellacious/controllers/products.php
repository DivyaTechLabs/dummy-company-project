<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access.
defined('_JEXEC') or die;

/**
 * Categories list controller class
 */
class SellaciousControllerProducts extends SellaciousControllerBase
{
	/**
	 * @var		string	The prefix to use with controller messages.
	 * @since	1.6
	 */
	protected $text_prefix = 'COM_SELLACIOUS_PRODUCTS';

	/**
	 * Method to get a model object, loading it if required.
	 *
	 * @param   string  $name    The model name. Optional.
	 * @param   string  $prefix  The class prefix. Optional.
	 * @param   array   $config  Configuration array for model. Optional.
	 *
	 * @return  object  The model.
	 *
	 * @since   12.2
	 */
	public function getModel($name = 'Product', $prefix = 'SellaciousModel', $config = null)
	{
		return parent::getModel($name, $prefix, array('ignore_request' => true));
	}

	public function search()
	{
		$q   = $this->input->getString('q', '');
		$cid = $this->input->getInt('category_id');

		$link = 'index.php?option=com_sellacious&view=products&layout=search';

		if ($cid)
		{
			$link .= '&category_id=' . (int) $cid;
		}

		$routed = JRoute::_($link);

		if ($q !== '')
		{
			$routed = $routed . ((strpos($routed, '?') === false) ? '?' : '&') . 'q=' . urlencode($q);
		}

		$this->app->redirect($routed);
	}

	/**
	 * Method to create a filter URL for the list pages/models, and then redirect to respective target page
	 *
	 * @return  void
	 *
	 * @since   2.6.0
	 */
	public function filter()
	{
		$this->checkToken();

		$uri    = new JUri($this->app->input->getString('target', JRoute::_('index.php?option=com_sellacious&view=products')));
		$search = $this->input->get('q', null, 'string');
		$filter = $this->input->get('filter', [], 'array');
		$order  = $this->input->get('filter_order', '', 'string');
		$dir    = $this->input->get('filter_order_Dir', '', 'string');

		$uri->delVar('q');
		$uri->delVar('filter');
		$uri->delVar('filter_order');
		$uri->delVar('filter_order_Dir');
		$uri->delVar('order');
		$uri->delVar('dir');

		if ($search !== null && $search !== '')
		{
			$uri->setVar('q', urlencode($search));
		}

		if ($filter)
		{
			array_walk_recursive($filter, function (&$v)
			{
				if ($v === null)
				{
					$v = '';
				}
				elseif (is_bool($v))
				{
					$v = $v ? '1' : '0';
				}
				elseif (is_scalar($v))
				{
					$v = urlencode($v);
				}
			});

			$uri->setVar('filter', $filter);
		}

		if ($order)
		{
			$uri->setVar('order', $order);

			if (strtolower($dir) === 'desc')
			{
				$uri->setVar('dir', $dir);
			}
		}

		$this->setRedirect($uri->toString());
	}
}
