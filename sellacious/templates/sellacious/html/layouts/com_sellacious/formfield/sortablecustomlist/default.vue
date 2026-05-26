<div class="sortable-custom-list-container sortable-custom-list" :id="params.field_id">
    <div class="sortable-custom-list-dropdown">
        <v-select
            class="scl-suggest-field pull-left"
            :options="options"
            label="label"
            code="value"
            v-model="selected_option"
            @input="addField"
            :selectable="selectableOption"
            :placeholder="'COM_SELLACIOUS_FIELD_SORTABLECUSTOMLIST_SELECT'|t">
        </v-select>

        <div class="btn-wrapper btn-group">
            <button type="button" class="btn btn-primary btn-small hasTooltip" @click="addField">
                <i class="icon-plus-circle"></i>
                <span class="hidden-xs">{{'COM_SELLACIOUS_FIELD_SORTABLECUSTOMLIST_ADD'|t}}</span>
            </button>
        </div>
        <div class="clearfix"></div>
    </div>
    <div class="scl-fields-wrapper" v-if="values.length">
        <div class="scl-field-header">
            <div class="row field-header-row">
                <div v-for="(column, index) in columns" :key="index" class="field-row-col">
                    {{column.label}}
                </div>
            </div>
        </div>
        <draggable v-model="values" class="sortable-custom-list-draggable">
            <div :class="getRowClass(index)" v-for="(item, index) in values" :key="index">
                <div
                    v-for="(column, j) in columns" :key="j"
                    class="field-row-col scl-field-name scl-field-row"
                >
                    <i v-if="j < 1" class="fa fa-arrows drag-icon"></i>
                    <input
                        v-if="column.type == 'text'"
                        type="text"
                        class="w100p inputbox field-name-input field-text"
                        :name="item[column.name] ? params.field_name + '[' + getFilteredIndex(item) + '][' + column.name + ']' : ''"
                        @input="updateItem(item, column.name, $event)"
                        :value="item[column.name]"
                        :readonly="item.is_default == 1"
                    />

                    <template v-else-if="column.type == 'list'">
                        <v-select
                            class="field-list-select"
                            :options="column.options"
                            :reduce="(option) => option.value"
                            label="label"
                            code="value"
                            v-model="item[column.name]">
                        </v-select>
                        <input
                            v-if="item[column.name] != ''"
                            type="hidden"
                            :name="item[column.name] ? params.field_name + '[' + getFilteredIndex(item) + '][' + column.name + ']' : ''"
                            :value="item[column.name]">
                    </template>

                    <a v-if="j+1 === columns.length"
                        href="#"
                        @click.prevent="removeField(index)"
                        class="scl-field-remove text-danger">
                        <i class="fa fa-trash"></i>
                    </a>

                    <input
                        type="hidden"
                        :name="item[column.name] ? params.field_name + '[' + getFilteredIndex(item) + '][value]' : ''"
                        :value="item.value != '' ? item.value : item.title"
                    />
                    <input
                        type="hidden"
                        :name="item[column.name] ? params.field_name + '[' + getFilteredIndex(item) + '][is_default]' : ''"
                        :value="item[column.name] ? item.is_default : ''"
                    />
                    <input
                        type="hidden"
                        :name="item[column.name] ? params.field_name + '[' + getFilteredIndex(item) + '][example]' : ''"
                        :value="item.example != '' ? item.example : item.title"
                    />
                </div>
            </div>
            <div class="clearfix"></div>
            <div v-if="values.length > hide_after_count && canHideRows()">
                <a class="btn btn-success" v-if="showing_all" href="#" @click.prevent="toggleRows(0)">
                    <i class="fa fa-arrow-circle-up"></i>
                    {{ 'COM_SELLACIOUS_SHOW_LESS'|t }}
                </a>
                <a class="btn btn-success" v-else href="#" @click.prevent="toggleRows(1)">
                    <i class="fa fa-arrow-circle-down"></i>
                    {{ 'COM_SELLACIOUS_SHOW_MORE'|t }}
                    ({{ values.length - hide_after_count }})
                </a>
            </div>
        </draggable>
        <div v-if="preview" class="scl-preview">
            <h3 class="scl-preview-header"><b>Preview</b></h3>
            {{preview}}
        </div>
    </div>
</div>
