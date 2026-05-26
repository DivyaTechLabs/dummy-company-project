<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty (https://www.codeacious.tech) <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @ref         administrator/components/com_rsfirewall/views/folders/tmpl/default.php
 */

// No direct access.
defined('_JEXEC') or die('Restricted access');

JHtml::_('stylesheet', 'com_rsfirewall/style.css', array('version' => 'auto', 'relative' => true));
JHtml::_('stylesheet', 'com_rsfirewall/style30.css', array('version' => 'auto', 'relative' => true));

/** @var Distyman_RsFirewallViewFolders $this */
$params = array();

if ($this->name)
{
	$params['name'] = $this->name;
}

if ($this->allowFolders)
{
	$params['allowfolders'] = 1;
}

if ($this->allowFiles)
{
	$params['allowfiles'] = 1;
}

if ($params)
{
	$params = '&' . http_build_query($params);
}
else
{
	$params = '';
}

$canAdd = $this->name && ($this->allowFiles || $this->allowFolders);
?>

<?php if ($this->name) { ?>
	<script type="text/javascript">
        function addFile() {
            if (window.opener) {
                var textbox = window.opener.document.getElementsByName('<?php echo addslashes($this->escape($this->name)); ?>')[0];

                for (var i = 0; i < document.getElementsByName('cid[]').length; i++) {
                    if (document.getElementsByName('cid[]')[i].checked) {
                        var file = document.getElementsByName('cid[]')[i].value;

                        if (textbox.value.length > 0) {
                            textbox.value += '\n' + file;
                        } else {
                            textbox.value = file;
                        }
                    }
                }
            }
        }
	</script>
<?php } ?>

<div id="com-rsfirewall-explorer">
	<p>
		<?php if ($canAdd) { ?>
			<button onclick="addFile();"
			        class="btn btn-primary"><?php echo JText::_('COM_RSFIREWALL_ADD_SELECTED_ITEMS'); ?></button>
		<?php } ?>
		<button onclick="window.close();"
		        class="btn btn-secondary"><?php echo JText::_('COM_RSFIREWALL_CLOSE_FILE_MANAGER'); ?></button>
	</p>
	<div id="com-rsfirewall-explorer-header">
		<strong><?php echo JText::_('COM_RSFIREWALL_CURRENT_LOCATION'); ?></strong>
		<?php foreach ($this->elements as $element) { ?>
			<a href="<?php echo JRoute::_('index.php?option=com_distyman_rsfirewall&view=folders&tmpl=component' . $params . '&folder=' . urlencode($element->fullpath)); ?>"><?php echo $this->escape($element->name); ?></a> <?php echo DIRECTORY_SEPARATOR; ?>
		<?php } ?>
	</div>
	<br/>
	<table class="com-rsfirewall-striped table-striped">
		<tr>
			<th></th>
			<th><?php echo JText::_('COM_RSFIREWALL_FOLDERS_OR_FILES'); ?></th>
			<th><?php echo JText::_('COM_RSFIREWALL_PERMISSIONS'); ?></th>
			<th><?php echo JText::_('COM_RSFIREWALL_SIZE'); ?></th>
		</tr>
		<?php if ($this->previous) { ?>
			<tr>
				<td>
					<?php if ($this->allowFolders) { ?>
						<input type="checkbox" disabled="disabled"/>
					<?php } ?>
				</td>
				<td>
					<span class="com-rsfirewall-icon-16-folder"></span>
					<a href="<?php echo JRoute::_('index.php?option=com_distyman_rsfirewall&view=folders&tmpl=component' . $params . '&folder=' . urlencode($this->previous)); ?>">..</a>
				</td>
				<td>&nbsp;</td>
				<td>&nbsp;</td>
			</tr>
		<?php } ?>
		<?php foreach ($this->folders as $folder => $data) { ?>
			<?php $fullpath = $this->path . DIRECTORY_SEPARATOR . $folder; ?>
			<tr>
				<td>
					<?php if ($this->allowFolders) { ?>
						<input type="checkbox" name="cid[]" value="<?php echo $this->escape($fullpath); ?>"/>
					<?php } ?>
				</td>
				<td>
					<span class="com-rsfirewall-icon-16-folder"></span>
					<a href="<?php echo JRoute::_('index.php?option=com_distyman_rsfirewall&view=folders&tmpl=component' . $params . '&folder=' . urlencode($fullpath)); ?>"><?php echo $this->escape($folder); ?></a>
				</td>
				<td><?php echo $data['octal'] ?> (<?php echo $data['full'] ?>)</td>
				<td>&nbsp;</td>
			</tr>
		<?php } ?>

		<?php
		$i = 0;
		foreach ($this->files as $file => $data)
		{ ?>
			<?php $fullpath = $this->path . DIRECTORY_SEPARATOR . $file; ?>
			<tr>
				<td>
					<?php if ($this->allowFiles) { ?>
						<input type="checkbox" id="file<?php echo $i; ?>" name="cid[]"
						       value="<?php echo $this->escape($fullpath); ?>"/>
					<?php } ?>
				</td>
				<td>
					<span class="com-rsfirewall-icon-16-file"></span>
					<label for="file<?php echo $i; ?>"><?php echo $this->escape($file); ?></label>
				</td>
				<td><?php echo $data['octal'] ?> (<?php echo $data['full'] ?>)</td>
				<td><?php echo $data['filesize'] ?></td>
			</tr>
			<?php
			$i++;
		}
		?>
	</table>
	<p>
		<?php if ($canAdd) { ?>
			<button onclick="addFile();"
			        class="btn btn-primary"><?php echo JText::_('COM_RSFIREWALL_ADD_SELECTED_ITEMS'); ?></button>
		<?php } ?>
		<button onclick="window.close();"
		        class="btn btn-secondary"><?php echo JText::_('COM_RSFIREWALL_CLOSE_FILE_MANAGER'); ?></button>
	</p>
</div>
