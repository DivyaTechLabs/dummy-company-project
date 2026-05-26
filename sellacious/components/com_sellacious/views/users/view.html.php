<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */

// no direct access
use Sellacious\Access\AccessHelper;
use Sellacious\Toolbar\Button\CustomButton;
use Sellacious\Toolbar\Button\StandardButton;
use Sellacious\Toolbar\ButtonGroup;
use Sellacious\Toolbar\Toolbar;

defined('_JEXEC') or die;

/**
 * View class for a list of Sellacious users.
 *
 * @since   1.2.0
 */
class SellaciousViewUsers extends SellaciousViewList
{
	/**
	 * @var  string
	 *
	 * @since   1.2.0
	 */
	protected $action_prefix = 'user';

	/**
	 * @var  string
	 *
	 * @since   1.2.0
	 */
	protected $view_item = 'user';

	/**
	 * @var  string
	 *
	 * @since   1.2.0
	 */
	protected $view_list = 'users';

	/**
	 * Add the page title and toolbar.
	 *
	 * @since   1.2.0
	 */
	protected function addToolbar()
	{
		$state   = $this->get('State');
		$allowed = AccessHelper::getAllowed('com_sellacious');

		if ($this->helper->access->check($this->action_prefix . '.create'))
		{
			JToolBarHelper::addNew($this->view_item . '.add', 'JTOOLBAR_NEW');
		}

		if (count($this->items))
		{
			$filter_state = $state->get('filter.state');
			$profile_type = $state->get('filter.profile_type');

			$toolbar = Toolbar::getInstance();
			$gState  = new ButtonGroup('state', 'COM_SELLACIOUS_BUTTON_GROUP_BULK_OPTIONS');
			$toolbar->appendGroup($gState);

			if ($this->helper->access->check($this->action_prefix . '.edit.state'))
			{
				if (!is_numeric($filter_state) || $filter_state != '1')
				{
					$gState->appendButton(new StandardButton('publish', 'COM_SELLACIOUS_USERS_ACTIVE', $this->view_list . '.publish', true));
				}

				if (!is_numeric($filter_state) || $filter_state != '0')
				{
					$gState->appendButton(new StandardButton('unpublish', 'COM_SELLACIOUS_USERS_BLOCK', $this->view_list . '.unpublish', true));
				}

				$gState->appendButton(new StandardButton('refresh', 'COM_SELLACIOUS_USERS_RESEND_VERIFICATION', $this->view_list . '.resendActivationMail', true));
				$gState->appendButton(new StandardButton('lock', 'COM_SELLACIOUS_USERS_RESET_PASSWORD_MAIL', $this->view_list . '.resetPasswordMail', true));
			}

			if (in_array($profile_type, ['seller', 'mfr']))
			{
				if ($profile_type == 'mfr')
				{
					$profile_type = 'manufacturer';
				}

				$profile_state = $state->get('filter.' . $profile_type . '_state');

				if (!is_numeric($profile_state) || $profile_state != '1')
				{
					$gState->appendButton(new StandardButton('eye-open', 'COM_SELLACIOUS_PROFILE_USER_FIELD_SHOW', $this->view_list . '.show' . ucfirst($profile_type), true));
				}

				if (!is_numeric($profile_state) || $profile_state != '0')
				{
					$gState->appendButton(new StandardButton('eye-blocked', 'COM_SELLACIOUS_PROFILE_USER_FIELD_HIDE', $this->view_list . '.hide' . ucfirst($profile_type), true));
				}
			}

			// We can allow direct 'delete' implicitly for if so permitted, *warning* User table does not support trash.
			if ($allowed->get($this->action_prefix . '.delete'))
			{
				if ($profile_type === 'manufacturer')
				{
					$gDelete    = new ButtonGroup('delete', 'JTOOLBAR_DELETE', 'btn btn-danger btn-manufacturers-delete');
					$dataDelAll = [
						'iconClass' => 'delete',
						'btnClass'  => 'button-delete-all-mfr btn btn-small btn-danger',
						'task'      => $this->view_list . '.delete',
						'text'      => 'COM_SELLACIOUS_USERS_DELETE_MANUFACTURERS_WITH_PRODUCTS'
					];
					$dataDel    = [
						'iconClass' => 'delete',
						'btnClass'  => 'button-delete-mfr btn btn-small btn-danger',
						'task'      => $this->view_list . '.deletewop',
						'text'      => 'COM_SELLACIOUS_USERS_DELETE_MANUFACTURERS_WITHOUT_PRODUCTS'
					];

					$toolbar->appendGroup($gDelete);

					$del   = new CustomButton(JLayoutHelper::render('sellacious.toolbar.custom_noaction', $dataDelAll));
					$delWp = new CustomButton(JLayoutHelper::render('sellacious.toolbar.custom_noaction', $dataDel));

					$gDelete->appendButton($del);
					$gDelete->appendButton($delWp);
				}
				else
				{
					JToolBarHelper::custom($this->view_list . '.delete', 'delete.png', 'delete.png', 'JTOOLBAR_DELETE');
				}
			}
		}

		if ($this->is_nested && $this->helper->access->check('user.list'))
		{
			JToolBarHelper::custom($this->view_list . '.rebuild', 'refresh.png', 'refresh_f2.png', 'JTOOLBAR_REBUILD', false);
		}

		if (AccessHelper::allow('app.admin'))
		{
			if ($this->items && $profile_type == 'manufacturer')
			{
				JToolBarHelper::custom($this->view_list . '.buildMfrAliases', 'refresh.png', 'refresh_f2.png', 'COM_SELLACIOUS_USERS_BUILD_MANUFACTURERS_ALIASES', false);
				JToolBarHelper::custom($this->view_list . '.refreshManufacturers', 'refresh.png', 'refresh_f2.png', 'COM_SELLACIOUS_USERS_REFRESH_MANUFACTURERS', false);
			}

			if ($this->items && $profile_type == 'seller')
			{
				JToolBarHelper::custom($this->view_list . '.buildSellerAliases', 'refresh.png', 'refresh_f2.png', 'COM_SELLACIOUS_USERS_BUILD_SELLERS_ALIASES', false);
				JToolBarHelper::custom($this->view_list . '.refreshSellers', 'refresh.png', 'refresh_f2.png', 'COM_SELLACIOUS_USERS_REFRESH_SELLERS', false);
			}
		}

		// Let toolbar title use filter
		$uri     = JUri::getInstance();
		$filters = $uri->getVar('filter');

		$filters['profile_type'] = $this->state->get('filter.profile_type');

		$uri->setVar('filter', $filters);

		$this->setPageTitle();

		$uri->setVar('filter', $filters);
	}
}
