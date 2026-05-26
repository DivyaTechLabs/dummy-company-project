<?php
/**
 * @version     __DEPLOY_VERSION_
 * @package     Sellacious Toolbar Module
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */

// no direct access
use Joomla\Registry\Registry;
use Sellacious\Access\AccessHelper;
use Sellacious\Config\ConfigHelper;
use Sellacious\Media\Image\ImageHelper;
use Sellacious\TestMode\TestModeHelper;
use Sellacious\User\User;

defined('_JEXEC') or die('Restricted access');

/**
 * @package  Sellacious
 *
 * @since    1.7.0
 */
class ModSellaciousToolbarHelper
{
	/**
	 * Get toolbar options
	 *
	 * @param   Registry  $params  Module parameters
	 *
	 * @return  Registry
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public static function loadOptions(Registry $params)
	{
		$user    = User::getInstance();
		$allowed = AccessHelper::getAllowed('com_sellacious', $user->id);
		$options = new Registry();

		$siteurl       = JUri::root();
		$sellaciousUrl = $siteurl . JPATH_SELLACIOUS_DIR . '/';

		if ($user->id)
		{
			$backendAccess = $user->authorise('app.login');

			$options->set('logo', $params->get('logo', ''));
			$options->set('test_mode', TestModeHelper::isAllowed());

			if ($params->get('show_orders_menu', 1))
			{
				$ordersUrl = $backendAccess ? $sellaciousUrl . 'index.php?option=com_sellacious&view=orders' : JRoute::_('index.php?option=com_sellacious&view=orders', false);
				$options->set('orders_url', $ordersUrl);

				if ($backendAccess)
				{
					$unread_orders_setting = $params->get('unread_orders_setting', '');
					$unread_orders_setting = is_array($unread_orders_setting) ? array_filter($unread_orders_setting) : array_filter(explode(',', $unread_orders_setting));
					$new_orders            = static::getNewOrders($unread_orders_setting);

					$options->set('new_orders', $new_orders);
				}
			}

			if ($allowed->some(array('product.create', 'product.list', 'product.list.own')))
			{
				$add_product     = $params->get('show_add_product_menu', 1);
				$product_catalog = $params->get('show_product_catalog_menu', 1);

				if ($add_product && $allowed->get('product.create'))
				{
					$options->set('product_urls.create', $sellaciousUrl . 'index.php?option=com_sellacious&task=product.add');
				}

				if ($product_catalog && $allowed->some(array('product.list', 'product.list.own')))
				{
					$options->set('product_urls.list', $sellaciousUrl . 'index.php?option=com_sellacious&view=products');
				}
			}

			if ($params->get('show_buy_now_menu', 1) && $allowed->get('productbutton.create'))
			{
				$options->set('buy_now_button_url', $sellaciousUrl . 'index.php?option=com_sellacious&task=productbutton.add');
			}

			if ($params->get('show_edit_product_menu', 1) && $allowed->some(array('product.edit', 'product.edit.own')))
			{
				$options->set('edit_product_url', static::getEditProductLink());
			}

			$config = ConfigHelper::getInstance('com_sellacious');

			if ($params->get('show_messages_menu', 1) && $config->get('enable_fe_messages', 0))
			{
				$options->set('messages_url', JRoute::_('index.php?option=com_sellacious&view=messages', false));
				$options->set('unread_messages', static::getUnreadMessages());
			}

			if ($params->get('show_questions_menu', 1) && $allowed->some(array('question.list', 'question.list.own')))
			{
				$options->set('questions_url', $sellaciousUrl . 'index.php?option=com_sellacious&view=questions');
				$options->set('unanswered_questions', static::getUnansweredQuestions());
			}

			if ($params->get('usermenu', 1))
			{
				$profileUrl = $backendAccess ? $sellaciousUrl . 'index.php?option=com_sellacious&view=profile' : JRoute::_('index.php?option=com_sellacious&view=profile', false);
				$avatar     = ImageHelper::getImage('user', $user->id, 'avatar');
				$avatar     = $avatar ? '<img class="user-avatar" src="' . $avatar->getUrl() . '" alt="">' : JHtml::_('image', 'mod_sellacious_toolbar/no-profile-image.png', '', 'class="user-avatar"', true);
				$canEdit    = $allowed->some(array('user.edit', 'user.edit.own'));

				$options->set('usermenu.online.avatar', $avatar);
				$options->set('usermenu.online.profile.can_edit', $canEdit);
				$options->set('usermenu.online.profile_url', $profileUrl);
			}

			if ($backendAccess)
			{
				if ($params->get('show_dashboard_menu', 1))
				{
					$options->set('dashboard_url', $sellaciousUrl . 'index.php?option=com_sellacious&view=dashboard');

					if ($user->authorise('app.admin'))
					{
						$dashboard = JText::_('MOD_SELLACIOUS_TOOLBAR_MENU_ADMIN_DASHBOARD');
					}
					elseif ($user->authorise('app.manage'))
					{
						$dashboard = JText::_('MOD_SELLACIOUS_TOOLBAR_MENU_STAFF_DASHBOARD');
					}
					else
					{
						$dashboard = JText::_('MOD_SELLACIOUS_TOOLBAR_MENU_SELLER_DASHBOARD');
					}

					$options->set('dashboard_title', $dashboard);
				}
			}
		}
		else
		{
			if ($params->get('usermenu', 1))
			{
				$options->set('usermenu.guest', 1);
				$options->set('usermenu.register_link', $params->get('register_link'));
				$options->set('usermenu.sell_with_us_link', $params->get('sell_with_us_link'));
			}
		}

		return $options;
	}

	/**
	 * Checks if the current page is product detail page and gets the edit link
	 *
	 * @return  bool
	 * @throws  \Exception
	 * @since   1.7.0
	 */
	public static function getEditProductLink()
	{
		$app    = JFactory::getApplication();
		$user   = JFactory::getUser();
		$helper = SellaciousHelper::getInstance();
		$option = $app->input->getString('option', '');
		$view   = $app->input->getString('view', '');
		$code   = $app->input->getString('p', '');

		$productLink = '';

		if ($option == 'com_sellacious' && $view == 'product' && !empty($code))
		{
			$helper->product->parseCode($code, $product_id, $variant_id, $seller_uid);

			if ($product_id && $seller_uid == $user->id)
			{
				$productLink = JUri::root() . JPATH_SELLACIOUS_DIR . '/index.php?option=com_sellacious&task=product.edit&id=' . $product_id . ':' . $seller_uid;
			}
		}

		return $productLink;
	}

	/**
	 * Get unread messages
	 *
	 * @return  int
	 * @throws  \Exception
	 * @since   1.7.0
	 */
	public static function getUnreadMessages()
	{
		$user   = JFactory::getUser();
		$helper = SellaciousHelper::getInstance();

		$unread = $helper->message->getUnreadCount($user->id);

		return $unread;
	}

	/**
	 * Get unanswered questions
	 *
	 * @return  int
	 * @throws  \Exception
	 * @since   1.7.0
	 */
	public static function getUnansweredQuestions()
	{
		$user   = JFactory::getUser();
		$helper = SellaciousHelper::getInstance();

		$unread = $helper->product->getUnansweredQuestions($user->id);

		return count($unread);
	}

	/**
	 * Ajax method to get unread message count
	 *
	 * @throws  \Exception
	 * @since   1.7.0
	 */
	public static function getUnreadCountAjax()
	{
		$app    = JFactory::getApplication();
		$helper = SellaciousHelper::getInstance();

		$userId = $app->input->getInt('userId');

		$unread     = $helper->message->getUnreadCount($userId);
		$unanswered = $helper->product->getUnansweredQuestions($userId);

		echo new JResponseJson(array('messages' => $unread, 'questions' => count($unanswered)));

		$app->close();
	}

	/**
	 * Get new orders (or Today's orders)
	 *
	 * @param   int[]  $statuses  Array of orders statuses to selects
	 *
	 * @return  int
	 * @throws  \Exception
	 * @since   1.7.0
	 */
	public static function getNewOrders($statuses = array())
	{
		$user   = JFactory::getUser();
		$helper = SellaciousHelper::getInstance();
		$db     = JFactory::getDbo();

		$filters = array(
			'list.join'  => array(
				array('inner', '#__sellacious_order_items b ON b.order_id = a.id'),
				array('left', '#__sellacious_order_status AS os ON os.order_id = a.id AND os.state = 1 AND os.item_uid = ' . $db->q('')),
				array('left', '#__sellacious_statuses AS ss ON ss.id = os.status')
			),
			'list.where' => array(
				'b.seller_uid = ' . $user->id
			),
			'list.group' => 'a.id',
		);

		if (!empty($statuses))
		{
			$filters['list.where'][] = 'ss.id IN (' . implode(',', $statuses) . ')';
		}

		return $helper->order->count($filters);
	}
}
