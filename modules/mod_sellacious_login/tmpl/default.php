<?php
/**
 * @version     2.6.2
 * @package     Sellacious Login Module
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
defined('_JEXEC') or die;

JHtml::_('behavior.keepalive');
JHtml::_('bootstrap.tooltip');
JHtml::_('ctech.bootstrap');

JHtml::_('stylesheet', 'mod_sellacious_login/module.css', array('relative' => true, 'version' => S_VERSION_CORE));
JHtml::_('script', 'mod_sellacious_login/module.js', array('relative' => true, 'version' => S_VERSION_CORE));

JText::script('MOD_SELLACIOUS_LOGIN_PLACEHOLDER_PW');
JText::script('MOD_SELLACIOUS_LOGIN_PLACEHOLDER_OTP');
JText::script('MOD_SELLACIOUS_LOGIN_SENDING_OTP');
JText::script('MOD_SELLACIOUS_LOGIN_OTP_NOT_SENT');
JText::script('MOD_SELLACIOUS_LOGIN_LOGIN_FAILED');
JText::script('MOD_SELLACIOUS_LOGIN_INVALID_INPUT');
JText::script('JGLOBAL_PASSWORD');
JText::script('MOD_SELLACIOUS_LOGIN_OTP');

JFactory::getDocument()->addScriptOptions('mod_sellacious_login.params', $loginOpts);

/** @var JForm $form */
$fields = $form->getFieldset();
?>
<div class="ctech-wrapper">
    <form action="<?php echo JRoute::_('index.php', true, $params->get('usesecure', 0)); ?>" method="post"
          id="msl-login-form" class="form-inline">

        <?php if ($params->get('pretext')): ?>
            <div class="pretext">
                <p><?php echo $params->get('pretext_tr') ? JText::_($params->get('pretext')) : $params->get('pretext'); ?></p>
            </div>
        <?php endif; ?>

        <div class="msl-container <?php echo $loginOpts->get('pw') ? 'msl-use-pw' : 'msl-use-otp'; ?>">

            <div class="ctech-clearfix"></div>
            <div class="ctech-alert msl-message ctech-d-none">

            </div>
            <div class="ctech-clearfix"></div>

	        <div class="ctech-form-group">
		        <?php echo $fields['modslgn_username']->label; ?>
		        <?php echo $fields['modslgn_username']->input; ?>
		        <?php if ($loginOpts->get('otp') && $loginOpts->get('pw')): ?>
			        <a href="#" class="msl-use ctech-text-primary">
				        <span class="msl-use-otp"><?php echo JText::_('MOD_SELLACIOUS_LOGIN_USE_PW'); ?></span>
				        <span class="msl-use-pw"><?php echo JText::_('MOD_SELLACIOUS_LOGIN_USE_OTP'); ?></span>
			        </a>
		        <?php endif; ?>
	        </div>

	        <div class="ctech-form-group">
		        <?php echo $fields['modslgn_passwd']->label; ?>
		        <?php echo $fields['modslgn_passwd']->input; ?>
		        <a class="ctech-text-primary msl-otp-resend msl-use-otp"
		           href="#"><?php echo JText::_('MOD_SELLACIOUS_LOGIN_RESEND_PW'); ?></a>
	        </div>

	        <?php if (isset($fields['mod_sellacious_login_captcha'])): ?>
		        <div class="ctech-form-group">
			        <?php echo $fields['mod_sellacious_login_captcha']->input; ?>
		        </div>
	        <?php endif; ?>

             <div class="ctech-form-group">
                <button type="button" tabindex="0"
                        class="ctech-btn ctech-btn-primary ctech-rounded msl-login-button ctech-btn-sm"><?php echo JText::_('JLOGIN'); ?></button>
			 </div>

            <ul class="unstyled">
                <?php if ($allowClientRegistration) : ?>
                    <li>
                        <a href="<?php echo JRoute::_('index.php?option=com_sellacious&view=register'); ?>">
                            <?php echo JText::_('MOD_SELLACIOUS_LOGIN_REGISTER'); ?> <i class="fa fa-angle-right"></i></a>
                    </li>
                <?php endif; ?>
                <?php if ($allowSellerRegistration) : ?>
                    <li>
                        <a href="<?php echo JRoute::_('index.php?option=com_sellacious&view=seller'); ?>">
                            <?php echo JText::_('MOD_SELLACIOUS_LOGIN_REGISTERATION_FOR_SELLER'); ?>
                        <i class="fa fa-angle-right"></i></a>
                    </li>
                <?php endif; ?>
                <li>
                    <a href="<?php echo JRoute::_('index.php?option=com_users&view=reset'); ?>">
                        <?php echo JText::_('MOD_SELLACIOUS_LOGIN_FORGOT_YOUR_PASSWORD'); ?></a>
                </li>
            </ul>

                <input type="hidden" name="return" value="<?php echo $return; ?>"/>
            <?php echo JHtml::_('form.token'); ?>
        </div>

        <?php if ($params->get('posttext')) : ?>
            <div class="ctech-posttext">
                <p><?php echo $params->get('posttext_tr') ? JText::_($params->get('posttext')) : $params->get('posttext'); ?></p>
            </div>
        <?php endif; ?>

	    <input type="hidden" name="return" value="<?php echo $return; ?>" />
    </form>
</div>
