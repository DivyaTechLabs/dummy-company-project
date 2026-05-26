/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Sounak Biswas <hello@codeacious.tech> - https://www.codeacious.tech
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

(function ($) {
    $(document).ready(function () {
        $('#search-box input').keyup(function (e) {
            $('#search-box button[type="submit"]').prop('disabled', $(this).val().trim() === '');
        })
    })
})(jQuery);
