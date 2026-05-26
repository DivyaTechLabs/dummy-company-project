/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty (https://www.codeacious.tech) <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

/** @var  Vue */

Vue.filter('t', str => Joomla.JText._(str, str));
Vue.use('draggable');

const initSortableCustomList = (el, options, columns, values, params) => new Vue({
    el,
    components: {
        'v-select': VueSelect.VueSelect
    },
    data() {
        return {
            selected_option: '',
            options: options,
            columns: columns,
            params: params,
            values: values,
            hide_after_count: 6,
            showing_all: 0,
        }
    },
    computed: {
        preview() {
            let separator = this.params.preview_separator ? this.params.preview_separator : ' ';

            return this.values.map(a => a.example).join(separator);
        },
        findFilteredIndex() {
            // Find index after filtering out empty fields
            return field => this.values.filter(item => item.value !== '').map(e => e.value).indexOf(field.value);
        },
        getFilteredIndex() {
            return field => this.findFilteredIndex(field) !== -1 ? this.findFilteredIndex(field) : '';
        }
    },
    methods: {
        t(text) {
            const translate = Vue.filter('t');
            return (translate(text));
        },
        updateItem: function(obj, prop, event) {
            let value = event.target.value;

            Vue.set(obj, prop, value);
            Vue.set(obj, 'value', value);
            Vue.set(obj, 'example', value);
        },
        canHideRows() {
            return (this.values.length - this.hide_after_count) > 1;
        },
        getRowClass(index) {
            let $this = this;
            let rowClass = 'row scl-field-row';

            // Add class for hiding rows after specific count
            let id = parseInt(index);
            let orderedIds = $this.values.map(function(f, key) { return parseInt(key); });
            let i = orderedIds.indexOf(id) + 1;

            if (i > $this.hide_after_count && $this.canHideRows() && !$this.showing_all) {
                rowClass += ' hidden';
            }

            return rowClass;
        },
        toggleRows(flag) {
            this.showing_all = flag;
        },
        addField(field) {
            let $this = this;

            if (field && field.value) {
                // Clone value object
                let fieldVal = JSON.parse(JSON.stringify(field));

                $this.values.push(fieldVal);
                $this.selected_option = null;
            } else {
                // Add empty field
                let fieldVal = {label: '', value: '', title: '', is_default: 0, example: ''};

                $this.values.push(fieldVal);
            }
        },
        removeField(index) {
            this.values.splice(index, 1);
        },
        selectableOption(item) {
            return this.values.map(e => e.value).indexOf(item.value) === -1;
        }
    }
});

jQuery($ => {
    $(document).ready(() => {
        const elements = $('.field-sortablecustomlist');
        elements.each((i, el) => {
            const options = $(el).data('options');
            const columns = $(el).data('columns');
            const params = $(el).data('params');
            const values = $(el).data('values');

            initSortableCustomList(el, options, columns, values, params);
        });
    });
});
