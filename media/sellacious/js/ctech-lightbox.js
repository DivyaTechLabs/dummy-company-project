/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
CtechLightBox = function (element) {
    this.lightBoxElement = element;

    return this;
};

jQuery(function ($) {
    CtechLightBox.prototype = {
        elements: {
            btnElement: '',
            lightBoxId: '',
            lightBoxCloseBtn: ''
        },
        init: function () {
            let $this = this;
            $this.elements.lightBoxId = $this.lightBoxElement.attr('id');
            $this.elements.btnElement = '[data-target="#' + $this.elements.lightBoxId +'"]';
            $this.elements.lightBoxCloseBtn = '[data-dismiss="ctech-lightbox"]';

            $(document).on('click', $this.elements.btnElement, function (e){
                e.preventDefault();
                $this.lightBoxElement.fadeIn('fast', function (){
                    $this.lightBoxElement.addClass('lightbox-show');
                    $(this).css('display', '');
                });
            });

            $(document).on('click', $this.elements.lightBoxCloseBtn, function (e){
                e.preventDefault();

                $this.lightBoxElement.fadeOut('slow', function (){
                    $(this).removeClass('lightbox-show');
                    $(this).css('display', '');
                });
            });
        }
    }

    $(document).ready(function () {
        $('[data-ctech-lightbox="true"]').each(function (){
            let lightBox = new CtechLightBox($(this));
            lightBox.init();
        });
    });
});
