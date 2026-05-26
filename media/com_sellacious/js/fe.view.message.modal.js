/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */
var messageThread = function () {
    this.options = {
        message_container: '',
    };
    this.base = '';
    this.token = '';
    this.thread_id = 0;
    this.ref_id = 0;
    this.context = 'message';
    this.first_message_id = 0;
    this.last_message_id = 0;
    this.shiftDown = false;
    this.sendingMessage = false;

    // Whether there are any 'previous' messages to load
    this.moreMessages = true;
};

jQuery(function ($) {
    messageThread.prototype = {
        setup: function (options) {
            $.extend(this.options, options);
            var that = this;

            var paths = Joomla.getOptions('system.paths', {});
            that.base = paths.base || '';

            that.token = Joomla.getOptions('csrf.token');

            let message_container = $(that.options.message_container);
            that.thread_id = message_container.data('thread-id');
            that.first_message_id = message_container.data('first-message-id');
            that.last_message_id = message_container.data('last-message-id');
            that.ref_id = message_container.data('ref-id');
            that.context = message_container.data('context');

            let thread_modal = message_container.closest('.ctech-modal');
            let messageBox = $('#message-to-send-' + that.ref_id);
            let messageForm = $('#messageForm' + that.ref_id);

            $(document).on('click', '.btn-send-' + that.ref_id, function(e) {
                e.preventDefault();
                if (messageBox.val() != '' || messageForm.find('.jff-uploader-row input[type="file"]').val()) that.sendMessage();
                else $('.btn-send-' + that.ref_id).attr('disabled', true);
            });

            $(document).on('change', messageForm.find('input[type="file"]'), function (e){
                $('.btn-send-' + that.ref_id).attr('disabled', false);
            });

            $(document).on('shown.ctech-bs.modal', thread_modal, function (e) {
                that.getMessages();
                that.scrollToMessage();
            });

            $(that.options.message_container).scroll(function (e) {
                var container = $(this);

                // No previous messages available, so need to check for them again.
                if (!that.moreMessages) {
                    container.find('.no-more-messages').show();
                    return;
                }

                var messageList = container.find('ul');
                var pos = container.scrollTop();

                if (pos == 0) {
                    // Reveal old messages when reached top of the thread
                    var $current_top_element = messageList.children().first();
                    var previous_height = 0;

                    that.getPreviousMessages(function(response){
                        $current_top_element.prevAll().each(function() {
                            previous_height += $(this).outerHeight();
                        });

                        container.scrollTop(previous_height);

                        // Shift the loader at the top again
                        container.find('.loading-messages, .no-more-messages').prependTo(message_container.find('ul'));
                    });
                }
            });

            // Keyboard events
            $(document).on('keypress', messageBox, function (e) {
                if(e.keyCode == 13) {
                    if(messageBox.is(":focus") && !that.shiftDown) {
                        e.preventDefault(); // prevent another \n from being entered
                        if (messageBox.val() != '') that.sendMessage()
                    }
                }
            });

            $(document).on('keydown', messageBox, function (e) {
                if(e.keyCode == 16) that.shiftDown = true;
            });

            $(document).on('keyup', messageBox, function (e) {
                if(e.keyCode == 16) that.shiftDown = false;
            });

            $(document).on('keyup', messageBox, function () {
                that.checkMessageBox();
            });

            that.checkMessageBox();
            that.scrollToMessage();
            that.getMessages();
        },
        scrollToMessage: function (message_container) {
            if (message_container == null) {
                message_container = $(this.options.message_container);
            }

            message_container.scrollTop(message_container[0].scrollHeight);
        },
        checkMessageBox: function () {
            var value = $(this.options.message_box).val();

            if (value == '') {
                $('.btn-send-' + this.ref_id).attr('disabled', true);
            } else {
                $('.btn-send-' + this.ref_id).attr('disabled', false);
            }
        },
        getMessages: function () {
            var that = this;
            var message_container = $(that.options.message_container);
            let thread_modal = message_container.closest('.ctech-modal');

            var data = {
                'option': 'com_sellacious',
                'task': 'messages.getMessagesAjax',
                'format': 'json',
                'thread_id': that.thread_id,
                'last_message_id': that.last_message_id,
                'context': that.context,
                'layout': 'com_sellacious.messages.thread_modal.thread',
            };

            data[that.token] = 1;

            $.ajax({
                url: that.base + '/index.php',
                type: 'POST',
                dataType: 'json',
                cache: false,
                data: data,
            }).done(function (response) {
                if (response.success == true) {
                    if (response.data.thread != '') {
                        message_container.find('ul').append(response.data.thread);

                        // Scroll to bottom only if there are new messages
                        that.scrollToMessage(message_container);

                        if (response.data.last_message.length) {
                            $(`#tab_${threadId}-tab`).find('.message-last .last-message-body').html(response.data.last_message.body);
                            $(`#tab_${threadId}-tab`).find('.message-last .last-message-time').html(response.data.last_message.created);
                        }

                        if (response.data.last_message_id > 0) {
                            that.last_message_id = response.data.last_message_id;
                            message_container.attr('data-last-message-id', response.data.last_message_id);
                        }
                    }

                    if (thread_modal.hasClass('ctech-show')) {
                        // If new message found in active modal, then mark it as read
                        let btn = $('a[data-ref-id="' + that.ref_id + '"]');

                        if (btn.length && !btn.find('.message-count').hasClass('ctech-d-none')) {
                            that.readThread();
                        }
                    }
                } else {
                    Joomla.renderMessages({warning: [response.message]});
                }
            }).fail(function (jqXHR) {
                Joomla.renderMessages({warning: ['Request failed due to unknown error.']});
                console.log(jqXHR.responseText);
            });
        },
        getPreviousMessages: function(callback) {
            var that = this;
            var message_container = $(that.options.message_container);

            var data = {
                'option': 'com_sellacious',
                'format': 'json',
                'task': 'messages.getMessagesAjax',
                'thread_id': that.thread_id,
                'first_message_id': that.first_message_id,
                'layout': 'com_sellacious.messages.thread_modal.thread',
            };

            data[that.token] = 1;

            $.ajax({
                url: that.base + '/index.php',
                type: 'POST',
                dataType: 'json',
                cache: false,
                data: data,
                beforeSend: function () {
                    message_container.find('.loading-messages').show();
                },
                complete: function () {
                    message_container.find('.loading-messages').hide();
                }
            }).done(function (response) {
                if (response.success == true) {
                    if (response.data.thread != '') {
                        message_container.find('ul').prepend(response.data.thread);

                        if (response.data.first_message_id > 0) {
                            that.first_message_id = response.data.first_message_id;
                            message_container.attr('data-first-message-id', response.data.first_message_id);
                        }

                        if (typeof callback === 'function') callback(response);
                    } else {
                        // No 'previous' messages available
                        message_container.find('.no-more-messages').show();
                        that.moreMessages = false;
                    }
                } else {
                    Joomla.renderMessages({warning: [response.message]});
                }
            }).fail(function (jqXHR) {
                Joomla.renderMessages({warning: ['Request failed due to unknown error.']});
                console.log(jqXHR.responseText);
            });
        },
        sendMessage: function () {
            if (this.sendingMessage) return;
            var that = this;
            var btn_send = '.btn-send-' + that.ref_id;
            var form = $(btn_send).closest('form');
            var formData = new FormData(form[0]);

            $.ajax({
                url: that.base + '/index.php',
                type: 'POST',
                dataType: 'json',
                cache: false,
                contentType: false,
                processData: false,
                data: formData,
                beforeSend: function () {
                    $(btn_send).attr('disabled', true);
                    that.sendingMessage = true;
                    $(btn_send).text(Joomla.JText._('COM_SELLACIOUS_MESSAGE_SENDING_REPLY'));
                },
                complete: function () {
                    $(btn_send).attr('disabled', false);
                    that.sendingMessage = false;
                    $(btn_send).text(Joomla.JText._('COM_SELLACIOUS_MESSAGE_REPLY_TITLE'));
                }
            }).done(function (response) {
                if (response.success == true) {
                    var parent_field = $('#messageForm' + that.ref_id).find('input[name="jform[parent_id]"]');

                    if (parent_field.val() == 0) {
                        parent_field.val(response.data.message.id);

                        that.thread_id = response.data.message.id;

                        $(that.options.message_container).attr('data-thread-id', that.thread_id).data('thread-id', that.thread_id);
                    }

                    that.last_message_id = response.data.message.id;

                    response.data.bubbles.forEach(function(item){
                        var bubble = '<li>' + item + '</li>';
                        $(that.options.message_container + ' ul').append(bubble);
                    });

                    that.scrollToMessage();

                    // Clear the form
                    $('#message-to-send-' + that.ref_id).val('');
                    if (form.find('.jff-uploader-row input[type="file"]').val()) {
                        form.find('#jform_attachment_wrapper .btn-remove').click();
                    }

                    that.getMessages();
                } else {
                    Joomla.renderMessages({warning: [response.message]});
                }
            }).fail(function (jqXHR) {
                Joomla.renderMessages({warning: ['Request failed due to unknown error.']});
                console.log(jqXHR.responseText);

            })
        },
        readThread: function () {
            var that = this;

            var data = {
                'option': 'com_sellacious',
                'format': 'json',
                'task': 'messages.readThreadAjax',
                'thread_id': that.thread_id,
            };

            data[that.token] = 1;

            $.ajax({
                url: that.base + '/index.php',
                type: 'POST',
                dataType: 'json',
                cache: false,
                data: data,
            }).done(function (response) {
                if (response.success == true) {
                    // Nothing to do
                } else {
                    Joomla.renderMessages({warning: [response.message]});
                }
            }).fail(function (jqXHR) {
                Joomla.renderMessages({warning: ['Request failed due to unknown error.']});
                console.log(jqXHR.responseText);
            });
        }
    };

    $(document).ready(function () {
        $('.message-history').each(function () {
            var refId = $(this).attr('data-ref-id');

            if (refId != '') {
                var o = new messageThread;
                o.setup({
                    message_container: '.message-history-' + refId
                });
            }
        });
    });
});
