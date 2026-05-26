<?php
/**
 * @version     2.6.2
 * @package     Sellacious Payment - PayPal Standard
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */

$root         = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]";
$currFilePath = 'plugins/sellaciouspayment/paypalstandard/layout/callback.php';
$siteRootUrl  = $root . str_replace($currFilePath, '', $_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head lang="en">
	<meta charset="utf-8">
	<title>Paypal - Confirming Payment</title>
	<link href="<?php echo $siteRootUrl; ?>media/sellacious/css/ctech-bootstrap.css" rel="stylesheet" />
	<link href="<?php echo $siteRootUrl; ?>media/sellacious/css/ctech-colors.css" rel="stylesheet" />
	<style>
        .callback-response {
            text-align: center;
            width: 60%;
            margin-top: 3%;
            margin-left: 20%;
        }
        .callback-response.invalid-msg {
            text-align : center;
            width       : 50%;
            margin-left : 25%;
            margin-top : 5%;
        }
	</style>
	<script type="text/javascript">
		<?php if (!isset($_GET['status']) || !isset($_GET['PayerID'])): ?>
			setTimeout(function (){
                window.location.href = "<?php echo $siteRootUrl . 'index.php'; ?>";
            }, 2000);
		<?php else: ?>
        window.onload = function () {
            document.getElementById('paypalForm').submit();
        };
		<?php endif; ?>
	</script>
</head>
<body>
<div class="ctech-wrapper">
	<?php if (!isset($_GET['status']) || !isset($_GET['PayerID'])): ?>
		<div class="callback-response invalid-msg">
			<h4 class="ctech-text-danger">Invalid response for Paypal, redirecting to merchant website...</h4>
			<img src="<?php echo $siteRootUrl . 'plugins/sellaciouspayment/paypalstandard/images/loader.gif' ?>">
		</div>
	<?php else:
		$urlVars = array('option' => 'com_sellacious', 'task' => 'payment.callback');

		foreach ($_GET as $key => $val)
		{
			$urlVars[$key] = $val;
		}

		$url = $siteRootUrl . 'index.php?' . http_build_query($urlVars);
		?>
		<div class="callback-response">
			<img alt="Paypal Logo" style="width: 25%;" src="<?php echo $siteRootUrl . 'plugins/sellaciouspayment/paypalstandard/images/paypal-logo.png'; ?>"/>
			<h4>Please DO NOT refresh this page, we are confirming your payment...</h4>
			<form id="paypalForm" method="post" action="<?php echo $url; ?>">
				<?php foreach ($_POST as $pkey => $pValue): ?>
					<input type="hidden" name="<?php echo $pkey; ?>" value="<?php echo $pValue; ?>">
				<?php endforeach; ?>
			</form>
			<img src="<?php echo $siteRootUrl . 'plugins/sellaciouspayment/paypalstandard/images/loader.gif' ?>">
		</div>
	<?php endif; ?>
</div>
</body>
</html>

