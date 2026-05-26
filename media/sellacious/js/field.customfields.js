/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */

/** @var  Vue */

Vue.filter('t', str => Joomla.JText._(str, str));
Vue.use('draggable');

const initCustomFields = (el, options, categoryFields, categoryFieldIds) => new Vue({
    el,
    components: {
        'v-select': VueSelect.VueSelect
    },
    data() {
        return {
            selected_field: '',
            options: options,
            globalFields: options.global_fields,
            categoryFields: categoryFields,
            categoryFieldIds: categoryFieldIds,
            requiredOptions: [{label: Joomla.JText._('JYES'), code: '1'},{label: Joomla.JText._('JNO'), code: '0'}],
            filterableOptions: [{label: Joomla.JText._('JYES'), code: '1'},{label: Joomla.JText._('JNO'), code: '0'}],
            sortableOptions: [{label: Joomla.JText._('JYES'), code: '1'},{label: Joomla.JText._('JNO'), code: '0'}],
            scopeOptions: this.getScopeOptions(options.scopes),
            migration_in_progress: 0,
            hide_after_count: 6,
            showing_all: 0,
            show_global_fields: 0
        }
    },
    filters: {
        getFieldCount: function(value) {
            return value.replace('%d', options.global_fields.length);
        }
    },
    computed: {
        isMigrationDue() {
            return this.options.category_id && this.options.migration_due == 1;
        }
    },
    methods: {
        t(text) {
            const translate = Vue.filter('t');
            return (translate(text));
        },
        canHideRows() {
            return (categoryFields.length - this.hide_after_count) > 1;
        },
        getRowClass(field) {
            let $this = this;
            let rowClass = 'row category-field-row';

            // Add class for newly added row
            if (field.hasOwnProperty('is_new') && field.is_new === 1) {
                rowClass += ' newly-added';
            }

            // Add class for hiding rows after specific count
            let fieldId = parseInt(field.field_id);
            let orderedFieldIds = $this.categoryFields.map(function(f) { return parseInt(f.field_id); });
            let index = orderedFieldIds.indexOf(fieldId) + 1;

            if (index > $this.hide_after_count && $this.canHideRows() && !$this.showing_all) {
                rowClass += ' hidden';
            }

            return rowClass;
        },
        getScopeOptions(scopes) {
            let options = [];

            scopes.forEach(function (scope){
                options.push({
                    label: Joomla.JText._('COM_SELLACIOUS_FIELD_CUSTOMFIELDS_FIELD_SCOPE_OPTION_' + scope.toUpperCase()),
                    code: scope
                });
            });

            return options;
        },
        toggleRows(flag) {
            this.showing_all = flag;
        },
        addField(value) {
            if (value) {
                let $this = this;

                // Clone value object
                let val = JSON.parse(JSON.stringify(value));
                let fieldId = parseInt(val.id);
                val.is_new = 1;
                $this.categoryFields.push(val);
                $this.categoryFieldIds.push(fieldId);
                $this.selected_field = null;

                // Highlight newly added field row for a blink
                setTimeout(function (){
                    let index = $this.categoryFieldIds.indexOf(fieldId);
                    $this.categoryFields[index].is_new = 0;
                }, 1500);
            }
        },
        removeField(index) {
            let fieldId = parseInt(this.categoryFields[index].field_id);
            this.categoryFieldIds.splice(this.categoryFieldIds.indexOf(fieldId), 1);
            this.categoryFields.splice(index, 1);
        },
        selectableOption(item) {
            return !this.categoryFieldIds.includes(parseInt(item.id));
        },
        migrateOldData() {
            let paths = Joomla.getOptions('system.paths', {});
            let base = paths.base || paths.root || '';

            let data = new FormData();
            data.append('category_id', this.options.category_id);

            this.migration_in_progress = 1;

            fetch(base + '/index.php?option=com_sellacious&task=category.migrateFieldsAjax&format=json', {
                method: 'post',
                body: data,
                cache: 'no-cache',
                redirect: 'follow',
                referrer: 'no-referrer'
            })
                .then((response) => response.json())
                .then((response) => {
                    if (response.success) {
                        Joomla.renderMessages({success: [response.message]});
                        this.options.migration_due = response.data.is_due;
                        this.migration_in_progress = 0;

                        setTimeout(function (){
                            window.location.reload();
                        }, 2000);
                    } else {
                        Joomla.renderMessages({error: [response.message]});
                    }
                })
                .catch(error => {
                    Joomla.renderMessages({error: [error]});
                })
        },
        showGlobalField(action) {
            this.show_global_fields = !action;
        },
        isFilterable(item) {
            return item.type != 'editor' && item.type != 'textarea';
        },
        isSortable(item) {
            return item.type != 'editor' && item.type != 'textarea';
        }
    }
});

jQuery($ => {
    $(document).ready(() => {
        const elements = $('.field-customfields');
        elements.each((i, el) => {
            const categoryFields = $(el).data('category-fields');
            const categoryFieldIds = $(el).data('category-fields-ids');
            const options = $(el).data('options');
            initCustomFields(el, options, categoryFields, categoryFieldIds);
        });
    });
});
