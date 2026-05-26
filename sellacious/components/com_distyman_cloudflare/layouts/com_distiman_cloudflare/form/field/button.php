<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Ruchit Parikh <hello@codeacious.tech>
 */
// no direct access
defined('_JEXEC') or die;

/** @var array $displayData */
extract($displayData);

JHtml::_('jquery.framework');

/**
 * @var stdClass $field
 */
?>
<script type="text/javascript">
  jQuery(document).ready(function ($) {
    $("#<?php echo $id; ?>").on('click', function (e) {
      e.preventDefault();

      let msg = "<?php echo $field->confirmMsg ? \JText::sprintf($field->confirmMsg) : ''; ?>";
      let $this = $(this);
      let form = document.adminForm;
      let task = $this.data('task');
      let query = new URLSearchParams(task);

      form.setAttribute('action', task);
      form[Joomla.getOptions('csrf.token')] = 1;

      if (msg !== '') {
        if (confirm(msg)) {
          Joomla.submitform(query.get('task'), form, 0);
        }
      } else {
        Joomla.submitform(query.get('task'), form, 0);
      }

      return false;
    });
  })
</script>
<button <?php echo $field->disabled ? 'disabled' : ''; ?> type="button" id="<?php echo $id; ?>" class="jff-button jff-submit-button <?php echo $class ?>" data-task="<?php echo JRoute::_($field->taskUrl); ?>">
	<?php echo JText::sprintf($field->btnLabel); ?>
</button>
<br />
<span class="text-warning"><?php echo $field->message; ?></span>
