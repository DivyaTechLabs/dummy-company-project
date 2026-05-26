/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Sounak Biswas <hello@codeacious.tech> - https://www.codeacious.tech
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
FbpRequestForm = function (element) {
    this.btnElement = element;
    this.baseUrl = '';

    return this;
};

jQuery(function ($) {
    FbpRequestForm.prototype = {
        elements: {
            fbpSubmit: '.fbp-submit',
            modal: null
        },
        initFbp: function () {
            let $this = this;
            let paths = Joomla.getOptions('system.paths', {});
            $this.baseUrl = paths.base || paths.root || '';

            // FBP button click event
            $this.btnElement.on('click', function (e) {
                e.preventDefault();

                let data = new FormData();

                if ($(window).width() <= 767) {
                    data.append('animate', 'fbp-animate-slide-up');
                }

                $this.requestFbp(data);
            });

            // Adjust close btn position on resize
            $(window).on('resize', function (){
                let $closeBtn = $('.ctech-modal.ctech-show').find('.request-ctechmodal-close');

                if ($closeBtn.length) {
                    $closeBtn.css('right', $('.ctech-modal.ctech-show').width() + 'px');
                }
            });
        },
        initModal: function () {
            let $this = this;

            if ($this.elements.modal.length) {
                // FBP form submission
                $this.elements.modal.on('click', $this.elements.fbpSubmit, function (e) {
                    e.preventDefault();
                    $this.saveRequest($(this), '/index.php?option=com_sellacious&task=accountrequest.saveFormAjax&format=json');
                });

                $this.elements.modal.on('scroll', function (){
                    let scrollTop = $(this).scrollTop();

                    $(this).find('.req-header').css('top', scrollTop + 'px');
                    $(this).find('#uta-tnc-lightbox .cpd-content').css('top', scrollTop + 'px');
                });

                $this.elements.modal.on('shown.ctech-bs.modal', function (){
                    // Show error if there are no fields on the form
                    if (!$(this).find('.field-block').length) {
                        $this.renderMessages({error: [Joomla.JText._('COM_SELLACIOUS_FBP_ACCOUNT_REQUEST_ERROR_NO_VISIBLE_FIELDS')]});
                    }
                });

                $this.elements.modal.find('.request-ctechmodal-close').css('right', ($this.elements.modal.width() - 1) + 'px');
                $this.elements.modal.ctechmodal('show');

                // Initiate terms popup
                $this.elements.modal.find('[data-ctech-lightbox="true"]').each(function (){
                    let lightBox = new CtechLightBox($(this));
                    lightBox.init();
                });
            }
        },
        loader: function ($modal, hide) {
            let $loader = $modal.find('.fbp-ajax-loader');

            if (!$loader.length) {
                $loader = $('<div>', {'class': 'fbp-ajax-loader'});
                $modal.find('.ctech-modal-content').append($loader);
            }

            $modal.find('.ctech-modal-content').toggleClass('ajax-running', !hide);
        },
        saveRequest: function ($btn, url) {
            let $this = this;
            let $modal = $btn.closest('.ctech-modal');
            let $form = $btn.closest('form');
            let $data = new FormData();
            let $formData = $form.serializeArray();

            if (!$this.validate($form)) {
                return false;
            }

            $.each($formData, function (index, input) {
                $data.append(input.name, input.value);
            });

            $this.runAjax($data, url, function (response){
                $modal.find('.ctech-modal-body').html(response.data);
                $modal.addClass('thank-you');
            }, null,function (){
                $modal.find('.request-message-container').remove();
                $this.loader($modal);
            }, function (){
                $this.loader($modal, true);

                $modal.find('.request-ctechmodal-close').css('right', ($modal.width() - 1) + 'px');
            });
        },
        requestFbp: function (data, beforeSend, onComplete) {
            let $this = this;
            let url = '/index.php?option=com_sellacious&task=accountrequest.showModalAjax&format=json';

            $this.runAjax(data, url, function (response){
                if ($('#modal-fbp-accountrequest').length) {
                    $('#modal-fbp-accountrequest').remove();
                }

                $('body').append(response.data);
                $this.elements.modal = $('#modal-fbp-accountrequest');

                $this.initModal();
            }, null, beforeSend, onComplete);
        },
        runAjax: function (data, url, successCallback, errorCallback, beforeSend, onComplete) {
            let $this = this;

            $.ajax({
                url: $this.baseUrl + url,
                type: 'POST',
                data: data,
                cache: false,
                dataType: 'json',
                processData: false, // Don't process the files
                contentType: false,  // Set content type to false as jQuery will tell the server its a query string request
                beforeSend: function () {
                    if (typeof beforeSend === 'function') beforeSend();
                },
                complete: function () {
                    if (typeof onComplete === 'function') onComplete();
                }
            }).done(function (response) {
                if (response.success) {
                    if (typeof successCallback === 'function') successCallback(response);
                } else {
                    $this.renderMessages({error: [response.message]});

                    if (typeof errorCallback === 'function') errorCallback(response);
                }
            }).fail(function (jqXHR) {
                $this.renderMessages({error: ['There was an error while processing your request. Please try later.']});
                console.log(jqXHR.responseText);
            });
        },
        validate: function ($form) {
            // Validate each field and show error below each field, if applicable
            if (document.formvalidator === undefined) {
                return true;
            }

            let fields, valid = true, message, label, invalid = [], i, l;

            // Validate form fields
            fields = $form.find('input, textarea, select, fieldset');

            for (i = 0, l = fields.length; i < l; i++) {
                // Remove any messages displaying previously
                $(fields[i]).closest('.field-input').removeInlineMessages();

                // Ignore Rule/Filters/Assigned field for speed up validation
                // And other fields that has class="novalidate"
                if ($(fields[i]).hasClass('novalidate')) {
                    continue;
                }

                if (document.formvalidator.validate(fields[i]) === false) {
                    valid = false;
                    invalid.push(fields[i]);
                }
            }

            if (!valid && invalid.length > 0) {
                message = Joomla.JText._('JLIB_FORM_FIELD_INVALID');

                for (i = invalid.length - 1; i >= 0; i--) {
                    label = $(invalid[i]).data("label");

                    if (label) {
                        $(invalid[i]).closest('.field-input').renderInlineMessages({error: [message + label.text().replace("*", "")]});
                    }
                }
            }

            return valid;
        },
        renderMessages(messages) {
            let type, $msgBox, i, $container;

            let $content = $('.ctech-modal.ctech-show .ctech-modal-body .req-form-body');

            if ($content) {
                $container = $content.find('.request-message-container');

                if (!$container.length) {
                    $container = $('<div>', {'class': 'request-message-container'}).prependTo($content);
                    // Move fieldset legend back to first
                    $content.find('> legend,.legend').eq(0).prependTo($content);
                }
            } else {
                $container = $('#system-message-container');
            }

            if ($container === undefined) {
                return;
            }

            $container.empty().show();

            let classNames = {
                notice: 'alert alert-info',
                message: 'alert alert-success'
            };
            let ucFirst = function (t) {
                return t.replace(/^(\w)/, function (m) {
                    return m.toUpperCase();
                });
            };

            for (type in messages) {
                if (!messages.hasOwnProperty(type)) continue;

                $msgBox = $('<div/>', {'class': classNames[type] || 'alert alert-' + type});

                $('<button/>', {type: 'button', 'data-dismiss': 'alert', 'class': 'close'}).text('×').appendTo($msgBox);
                $('<h4/>', {'class': 'alert-heading'}).html(Joomla.JText._('COM_SELLACIOUS_ALERT_HEADING_TYPE_' + type.toUpperCase(), ucFirst(type))).appendTo($msgBox);

                for (i = messages[type].length - 1; i >= 0; i--) {
                    $('<div/>').html(messages[type][i]).appendTo($msgBox);
                }

                $msgBox.appendTo($container);
            }

            // Scroll to the message shown
            if ($(".request-message-container").length) {
                $('.ctech-modal.ctech-show').animate({
                    scrollTop: $(".request-message-container").offset().top - 30
                }, 500);
            }
        }
    };

    $(window).load(function () {
        if (window.self === window.top && fbpModalLinks !== undefined) {
            $("a").each(function () {
                const href = $(this).attr("href");

                if ($.inArray(href, fbpModalLinks) !== -1) {
                    let fbp = new FbpRequestForm($(this));
                    fbp.initFbp();
                }
            });
        }
    });
});
