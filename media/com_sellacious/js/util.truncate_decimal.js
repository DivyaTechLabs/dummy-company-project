/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */

// example 1: 10.0000.truncateDecimal(4, 2);
// returns 1: '10.00'
// example 2: 10.1000.truncateDecimal(4, 2);
// returns 2: '10.10'
// example 3: 10.1234.truncateDecimal(4, 2);
// returns 3: '10.1234'
// example 4: 10.1230.truncateDecimal(4, 2);
// returns 4: '10.123'
// example 5: 10.0000.truncateDecimal(2, 4);
// returns 5: '10.00'

String.prototype.truncateDecimal = function (preserve) {
    return preserve > 0 ? this.replace(new RegExp(`(\\.\\d{${preserve}}[1-9]*)0*$`), "$1") : this.replace(/(\.\d*?)0*$/, "$1").replace(/\.$/, '');
}

Number.prototype.truncateDecimal = function (precision, preserve) {
    return this.toFixed(precision).truncateDecimal(preserve);
}
