/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */
var SellaciousFieldRelatedProductGroups = {
    Products: function () {
        return this;
    },
    Group: function () {
        this.options = {
            id: 'jform',
            name: 'jform'
        };
    }
};
(function ($) {
    SellaciousFieldRelatedProductGroups.Products.prototype = {
        init: function (selector) {
            let $that = this;
            $that.token = Joomla.getOptions('csrf.token');
            $that.element = $(selector);
            $that.baseDir = $that.element.data('base_dir');
            $that.productId = $that.element.data('product_id');
            $that.fieldId = $that.element.data('field_id');
            $that.fieldName = $that.element.data('field_name');

            $that.element.find('.group_product').each(function (){
                $that.initProductsField($(this));
            });

            $that.element.find('.group_select').each(function (){
                $that.initGroupsField($(this));
            });

            $that.element.on('click', '.btn-remove-group', function (e){
                e.preventDefault();

                let $row = $(this).closest('tr');
                let groupId = $row.attr('data-group-id');
                let $input = $row.find('input.group_product');

                $that.modifyGroupList(groupId, true);

                if ($input.val()) {
                    $input.prependTo($that.element).addClass('group_product_delete_' + groupId).val('');
                }

                $row.remove();
            });

            $that.element.on('click', '.btn-add-group', function (e){
                let $groupSelector = $that.element.find('input.group_select');
                let groupIds = $groupSelector.val();

                if (!groupIds) {
                    return false;
                }

                $.each(groupIds.split(','), function (i, groupId) {
                    $that.getGroup(groupId, function (data) {
                        $that.addRow(data);
                    });
                });

                $groupSelector.val('');
                $that.initGroupsField($groupSelector);
            });
        },
        initGroupsField: function ($field) {
            let $that = this;
            let o = new SellaciousFieldRelatedProductGroups.Group;
            o.setup({
                ajax_url : 'index.php?option=com_sellacious&task=relatedproductgroup.autocomplete&format=json',
                info_url : 'index.php?option=com_sellacious&task=relatedproductgroup.getInfoAjax&format=json',
                id : $field.attr('id'),
                name : $field.attr('name'),
                multiple : true,
                hint : '',
                exclude_ids : $field.attr('data-exclude'),
                access: true,
            });
        },
        initProductsField: function ($field) {
            let $that = this;
            let o = new JFormFieldProduct;
            o.setup({
                ajax_url : '../index.php?option=com_sellacious&task=product.autocomplete&format=json',
                info_url : '../index.php?option=com_sellacious&task=product.getInfoAjax&format=json',
                id : $field.attr('id'),
                name : $field.attr('name'),
                multiple : true,
                context : 'product',
                separate : 0,
                hint : '',
                exclude_ids : $that.productId,
            });
        },
        modifyGroupList: function (groupId, remove) {
            if (remove === undefined) {
                // Default action is addition
                remove = false;
            }

            let $that = this;
            let $groupSelector = $that.element.find('input.group_select');

            let exclude = $groupSelector.attr('data-exclude');
            exclude = exclude ? exclude.split(',') : [];

            if (remove) {
                exclude.splice(exclude.indexOf(groupId), 1);
            } else {
                exclude.push(groupId);
            }

            $groupSelector.attr('data-exclude', exclude.join(','));
            $that.initGroupsField($groupSelector);
        },
        // This method is retained as it's needed to the group row whenever a group is added/updated
        getGroup: function (id, callback) {
            let $that = this;
            let data = {};
            data['option'] = 'com_sellacious';
            data['task'] = 'relatedproductgroup.getItemAjax';
            data['format'] = 'json';
            data[$that.token] = 1;
            data['id'] = id;
            data['product_id'] = $that.productId;
            data['field_id'] = $that.fieldId;
            data['field_name'] = $that.fieldName;

            $.ajax({
                url: 'index.php',
                type: 'post',
                dataType: 'json',
                data: data
            }).done(function (response) {
                if (response.success) {
                    Joomla.removeMessages();
                    if (typeof callback === 'function')
                        callback(response.data);
                } else {
                    Joomla.renderMessages({error: [response.message]});
                }
            }).fail(function (response) {
                Joomla.renderMessages({warning: ['Failed to load the details for selected group due to some server error.']});
                console.log(response.responseText);
            });
        },
        addRow: function (data) {
            let $that = this;

            $that.element.find('.group_product_delete_' + data.id).remove();

            let $row = $that.element.find('#group-row-' + data.id);
            let $new_row = $(data.html);
            let oldValue = $row.find('input.group_product').val();

            if ($row.length) {
                $row.replaceWith($new_row);
                $new_row.find('input.group_product').val(oldValue);
            } else {
                if ($that.element.find('.pagination-load-more').length) {
                    let $totalItems = $that.element.find('.pagination-load-more .pagination-count .total');
                    let total = parseInt($totalItems.text());

                    $totalItems.text(total + 1);
                } else {
                    $that.element.find('table.tab-related-product-groups > tbody').append($new_row);
                }
            }

            $that.initProductsField($new_row.find('input.group_product'));
            $new_row.find('.hasTooltip').tooltip();
            $that.modifyGroupList(data.id);
            $(document).trigger('addRelatedProductGroup', $.extend({}, data, {html: null}));
        }
    };

    SellaciousFieldRelatedProductGroups.Group.prototype = {
        setup: function (options) {
            $.extend(this.options, options);
            this.select2();
            return this;
        },

        select2: function () {
            var $this = this;
            var $id = '#' + this.options.id;

            $($id).select2({
                allowClear: true,
                multiple: $this.options.multiple,
                minimumInputLength: 1,
                placeholder: $this.options.hint || ' ',
                ajax: {
                    url: $this.options.ajax_url,
                    dataType: 'json',
                    data: function (term, page) {
                        return {
                            query: term,
                            exclude_ids: $this.options.exclude_ids,
                            access: $this.options.access,
                            list_start: 10 * (page - 1),
                            list_limit: 10
                        };
                    },
                    results: function (response, page) {
                        // Parse the results into the format expected by Select2.
                        // If we are using custom formatting functions we do not need to alter remote JSON data
                        var results = [];
                        if (response.success) {
                            $.each(response.data, function (i, v) {
                                results.push({id: v.id, text: v.title});
                            });
                        }

                        return {results: results};
                    }
                },
                initSelection: function (element, callback) {
                    // The input tag has a value attribute preloaded that points to a preselected items id
                    // This function resolves that id attribute to an object that select2 can render
                    // using its formatResult renderer - that way the item title is shown preselected
                    var values = $(element).val();

                    if (values === '' || values === '0') return;

                    $.ajax({
                        url: $this.options.info_url,
                        dataType: 'json',
                        data: {
                            id: values.split(','),
                        },
                    }).done(function (response) {
                        var results = [];
                        var new_values = [];
                        if (response.success) {
                            $.each(response.data, function (i, v) {
                                new_values.push(v.id);
                                results.push({id: v.id, text: v.title});
                            });
                        }
                        $(element).val(new_values.join(','));
                        // {id, text} for single-select, [{id, text},{id, text}] for multi-select
                        callback($this.options.multiple ? results : results[0]);
                    }).fail(function (response) {
                        console.log(response.responseText);
                    });
                }
            });
        }
    }

    $(document).ready(function(){
        window.document.productRelatedGroups = [];

        $('.field-relatedproductgroups').each(function(){
            let grp = new SellaciousFieldRelatedProductGroups.Products;
            let $this = $(this);
            grp.init($this);
            window.document.productRelatedGroups.push(grp);
        });
    });
})(jQuery);
