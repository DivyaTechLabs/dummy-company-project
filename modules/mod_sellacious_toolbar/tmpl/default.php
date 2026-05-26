<?php
/**
 * @version     2.6.2
 * @package     Sellacious Toolbar Module
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */

// no direct access
defined('_JEXEC') or die('Restricted access');

use Sellacious\TestMode\TestModeHelper;

JHtml::_('bootstrap.framework');

$doc = JFactory::getDocument();

JHtml::_('ctech.bootstrap');

if ($options->get('test_mode'))
{
	JHtml::_('stylesheet', 'com_sellacious/util.test_mode.css', array('relative' => true, 'version' => S_VERSION_CORE));
	JHtml::_('stylesheet', 'com_sellacious/field.switch.css', array('relative' => true, 'version' => S_VERSION_CORE));
	JHtml::_('script', 'com_sellacious/field.radioswitch.js', array('relative' => true, 'version' => S_VERSION_CORE));
}

JHtml::_('stylesheet', 'mod_sellacious_toolbar/default.css', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('script', 'mod_sellacious_toolbar/default.js', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('stylesheet', 'com_sellacious/font-awesome.min.css', array('version' => S_VERSION_CORE, 'relative' => true));
?>
<div class="mod-sellacious-toolbar <?php echo $bar_position . ' ' . $class_sfx; ?>" data-user="<?php echo $user->id; ?>" data-interval="<?php echo $unread_check_interval; ?>">
	<div class="ctech-wrapper">
		<div class="toolbar">
			<div class="toolbar-inner">
				<ul class="toolbar-nav">
					<?php if ($logo = $options->get('logo')): ?>
						<li>
							<a class="brand" href="<?php echo $siteurl; ?>" name="top">
								<img class="logo-icon" src="<?php echo $logo ?>" alt="<?php echo htmlspecialchars($sitename) ?>">
							</a>
						</li>
					<?php endif; ?>

					<?php if ($dashboardUrl = $options->get('dashboard_url')): ?>
						<li class="dashboard-menu"><a target=_blank href="<?php echo $dashboardUrl; ?>"><i class="fa fa-tachometer-alt"></i>
								<span><?php echo $options->get('dashboard_title'); ?></span></a></li>
						<li class="divider-vertical"></li>
					<?php endif; ?>

					<?php if ($ordersUrl = $options->get('orders_url')): ?>
						<li>
							<a target=_blank href="<?php echo $ordersUrl; ?>"><i class="fa fa-paperclip"></i>
								<span><?php echo JText::_('MOD_SELLACIOUS_TOOLBAR_MENU_ORDERS'); ?></span>
								<?php if ($options->exists('new_orders')): ?>
									<sup class="notifications"><?php echo $options->get('new_orders'); ?></sup>
								<?php endif; ?>
							</a>
						</li>
						<li class="divider-vertical"></li>
					<?php endif; ?>

					<?php if ($options->exists('product_urls')): ?>
						<li class="ctech-dropdown">
							<a class="ctech-dropdown-toggle" data-toggle="ctech-dropdown" href="javascript:void"><i class="fa fa-book"></i>
								<span><?php echo JText::_('MOD_SELLACIOUS_TOOLBAR_MENU_PRODUCTS'); ?></span></a>
							<ul class="ctech-dropdown-menu">
								<?php if ($addProductUrl = $options->get('product_urls.create')): ?>
									<li><a target=_blank href="<?php echo $addProductUrl; ?>"><i
													class="fa fa-plus"></i> <?php echo JText::_('MOD_SELLACIOUS_TOOLBAR_MENU_ADD_PRODUCT'); ?></a>
									</li>
								<?php endif; ?>
								<?php if ($productsUrl = $options->get('product_urls.list')): ?>
									<li><a target=_blank href="<?php echo $productsUrl; ?>"><i
													class="fa fa-book"></i> <?php echo JText::_('MOD_SELLACIOUS_TOOLBAR_MENU_PRODUCT_CATALOG'); ?>
										</a></li>
								<?php endif; ?>
							</ul>
						</li>
						<li class="divider-vertical"></li>
					<?php endif; ?>

					<?php if ($buyNowBtnUrl = $options->get('buy_now_button_url')): ?>
						<li><a target=_blank href="<?php echo $buyNowBtnUrl; ?>"><i class="fa fa-plus"></i>
								<span><?php echo JText::_('MOD_SELLACIOUS_TOOLBAR_MENU_BTN_BUY_NOW'); ?></span></a></li>
						<li class="divider-vertical"></li>
					<?php endif; ?>

					<?php if ($editProductUrl = $options->get('edit_product_url')): ?>
						<li><a target=_blank href="<?php echo $editProductUrl; ?>"><i class="fa fa-pen"></i>
								<span><?php echo JText::_('MOD_SELLACIOUS_TOOLBAR_MENU_EDIT_PRODUCT'); ?></span></a></li>
						<li class="divider-vertical"></li>
					<?php endif; ?>

					<?php if ($messagesUrl = $options->get('messages_url')): ?>
						<li><a target=_blank href="<?php echo $messagesUrl; ?>"><i class="fa fa-envelope"></i>
								<span><?php echo JText::_('MOD_SELLACIOUS_TOOLBAR_MENU_MESSAGES'); ?></span><sup
										class="notifications unread-message-count"><?php echo $options->get('unread_messages'); ?></sup></a></li>
						<li class="divider-vertical"></li>
					<?php endif; ?>
					<?php if ($questionsUrl = $options->get('questions_url')): ?>
						<li><a target=_blank href="<?php echo $questionsUrl; ?>"><i class="fa fa-question-circle"></i>
								<span><?php echo JText::_('MOD_SELLACIOUS_TOOLBAR_MENU_QUESTIONS'); ?></span><sup
										class="notifications unanswered-questions-count"><?php echo $options->get('unanswered_questions'); ?></sup></a></li>
						<li class="divider-vertical"></li>
					<?php endif; ?>
					<?php if ($options->exists('usermenu.online')): ?>
						<li class="ctech-dropdown ctech-float-right profile-menu">
							<a class="ctech-btn ctech-dropdown-toggle" data-toggle="ctech-dropdown" href="#">
								<span><?php echo JText::sprintf('MOD_SELLACIOUS_TOOLBAR_MENU_USER_GREETING', $user->get('name')); ?></span>
								<?php echo $options->get('usermenu.online.avatar'); ?>
							</a>
							<ul class="ctech-dropdown-menu">
								<li class="mobile-user-login">
									<a href="javascript:void">
										<i class="icon-user"></i>
										<?php echo JText::sprintf('MOD_SELLACIOUS_TOOLBAR_MENU_USER_GREETING', $user->get('name')); ?></span>
									</a>
								</li>
								<?php if ($options->get('usermenu.online.profile.can_edit')) : ?>
									<li>
										<a target="_blank" href="<?php echo $options->get('usermenu.online.profile_url'); ?>">
											<i class="icon-pencil"></i>
											<?php echo JText::_('MOD_SELLACIOUS_TOOLBAR_MENU_EDIT_PROFILE'); ?>
										</a>
									</li>
								<?php endif; ?>
								<li>
									<form action="<?php echo JRoute::_('index.php', true); ?>" method="post" name="toolbar-logout-form"
										  class="form-vertical toolbar-logout-form">
										<a href="#" class="logout-link">
											<i class="fa fa-share"></i>
											<span class="logout-button">
										<input type="submit" name="Submit" class="ctech-btn" value="<?php echo JText::_('JLOGOUT'); ?>"/>
									</span>
										</a>
										<input type="hidden" name="option" value="com_users"/>
										<input type="hidden" name="task" value="user.logout"/>
										<input type="hidden" name="return" value="<?php echo $returnurl; ?>"/>
										<?php echo JHtml::_('form.token'); ?>
									</form>
								</li>
							</ul>
						</li>
					<?php endif; ?>
					<?php if ($options->get('usermenu.guest')): ?>
						<li class="ctech-float-right toolbar-login-button">
							<a href="#">
								<span><?php echo JText::_('JLOGIN'); ?></span> <i class="fa fa-user"></i>
							</a>
							<div class="login-menu">
								<form action="<?php echo JRoute::_('index.php?option=com_users&task=user.login'); ?>" method="post"
									  class="form-validate">
									<input type="text" placeholder="Username" name="username">
									<input type="password" placeholder="Password" name="password">
									<input type="submit" value="<?php echo JText::_('JLOGIN'); ?>">
									<input type="hidden" name="return" value="<?php echo $returnurl; ?>"/>
									<?php if ($register_link = $options->get('usermenu.register_link')): ?>
										<a href="<?php echo $register_link; ?>" class="register-link"><?php echo JText::_('JREGISTER'); ?></a>
									<?php endif; ?>

									<?php echo JHtml::_('form.token'); ?>
								</form>
							</div>
						</li>
						<?php if ($sell_with_us = $options->get('usermenu.sell_with_us_link')): ?>
							<li class="ctech-float-right">
								<a href="<?php echo $sell_with_us; ?>">
									<span><?php echo JText::_('MOD_SELLACIOUS_TOOLBAR_MENU_SELL_WITH_US_LINK'); ?> <i class="fa fa-money-bill-alt"></i></span>
								</a>
							</li>
						<?php endif; ?>
					<?php endif; ?>

					<?php if ($options->get('test_mode')):
						$test_mode = TestModeHelper::isActive();
						?>
						<li class="ctech-float-right test_mode_section">
							<div class="btn-header">
								<label class="switch test-mode-switch">
									<input class="switch-input switch_test_mode_ui" name="switch_test_mode" type="checkbox" value="1" <?php echo $test_mode ? '' : 'checked'; ?>/>
									<span class="switch-label" data-on="<?php echo JText::_('MOD_SELLACIOUS_TOOLBAR_LIVE_MODE');?>" data-off="<?php echo JText::_('MOD_SELLACIOUS_TOOLBAR_TEST_MODE');?>"></span>
									<span class="switch-handle"></span>
								</label>
							</div>
						</li>
					<?php endif; ?>
				</ul>
			</div>
			<!--/.navbar-inner -->
		</div>
		<!--/.navbar -->
	</div>
</div>
