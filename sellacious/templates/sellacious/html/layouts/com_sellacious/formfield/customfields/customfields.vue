<div class="sff-custom-fields-container sff-custom-fields" :id="options.input_field_id">
    <div class="sff-custom-fields-dropdown">
        <v-select
            class="sff-suggest-field pull-left"
            :options="options.fields"
            label="option_title"
            code="id"
            v-model="selected_field"
            @input="addField"
            :selectable="selectableOption"
            :placeholder="'COM_SELLACIOUS_FIELD_CUSTOMFIELDS_SELECT'|t">
        </v-select>

        <button type="button" class="btn btn-inherited-fields" @click.prevent="showGlobalField(show_global_fields)" v-if="options.global_fields.length"><i :class="show_global_fields == 1 ? 'fa fa-eye-slash' : 'fa fa-eye'"></i> {{ show_global_fields == 1 ? 'COM_SELLACIOUS_CUSTOM_FIELDS_HIDE_INHERITED_FIELDS' : 'COM_SELLACIOUS_CUSTOM_FIELDS_SHOW_INHERITED_FIELDS' | t | getFieldCount }}</button>

        <div v-if="this.isMigrationDue" class="btn-wrapper btn-group">
            <button type="button" class="button-shuffle btn btn-default btn-small hasTooltip" @click="migrateOldData" :disabled="migration_in_progress == 1">
                <i class="icon-shuffle"></i>
                <span v-if="!migration_in_progress" class="hidden-xs">{{'COM_SELLACIOUS_CUSTOM_FIELDS_MIGRATE_BUTTON_LABEL'|t}}</span>
                <span v-else class="hidden-xs">{{'COM_SELLACIOUS_CUSTOM_FIELDS_MIGRATE_BUTTON_IN_PROGRESS'|t}}</span>
            </button>
        </div>
        <div class="clearfix"></div>
    </div>
    <div class="category-fields-wrapper" v-if="categoryFields.length || (options.global_fields.length && show_global_fields)">
        <div class="category-field-header">
            <div class="row field-header-row">
                <div class="field-row-col">{{'COM_SELLACIOUS_FIELD_CUSTOMFIELDS_FIELD_TITLE'|t}}</div>
                <div class="field-row-col">{{'COM_SELLACIOUS_FIELD_CUSTOMFIELDS_FIELD_REQUIRED'|t}}</div>
                <div class="field-row-col">{{'COM_SELLACIOUS_FIELD_CUSTOMFIELDS_FIELD_FILTERABLE'|t}}</div>
                <div class="field-row-col">{{'COM_SELLACIOUS_FIELD_CUSTOMFIELDS_FIELD_SORTABLE'|t}}</div>
                <div v-for="(item, index) in options.params" :key="index" class="field-row-col">{{item.label|t}}<span class="red" v-if="typeof item.required != 'undefined' && item.required">*</span></div>
                <div class="field-row-col">{{'COM_SELLACIOUS_FIELD_CUSTOMFIELDS_FIELD_SCOPE'|t}}<span class="red">*</span></div>
            </div>
        </div>
        <div class="global-fields" v-if="show_global_fields">
            <div :class="getRowClass(item)" v-for="(item, index) in globalFields" :key="index">
                <div class="field-row-col category-field-name global-field category-field-row" style="display: flex; align-items: center;">
                    <i class="fa fa-lock drag-icon"></i>
                    <input type="text" class="w100p inputbox field-name-input" :placeholder="item.title" disabled>
                </div>
                <div class="field-row-col">
                  <v-select :placeholder="(item.is_required ? 'JYES' : 'JNO')|t" disabled></v-select>
                </div>
                <div class="field-row-col">
                  <v-select v-if="isFilterable(item)" :placeholder="(item.is_filterable == 1 ? 'JYES' : 'JNO')|t" disabled></v-select>
                  <div v-else class="category-field-filterable-na text-center">{{'COM_SELLACIOUS_FIELD_CUSTOMFIELDS_FIELD_NOT_APPLICABLE'|t}}</div>
                </div>
                <div class="field-row-col">
                  <v-select v-if="isSortable(item)" :placeholder="(item.is_sortable == 1 ? 'JYES' : 'JNO')|t" disabled></v-select>
                  <div v-else class="category-field-sortable-na text-center">{{'COM_SELLACIOUS_FIELD_CUSTOMFIELDS_FIELD_NOT_APPLICABLE'|t}}</div>
                </div>
                <div v-for="(column, colKey) in options.params" :key="colKey"  class="field-row-col">
                    <v-select :placeholder="typeof item.params[colKey] == 'undefined' || typeof column.options[item.params[colKey]] == 'undefined' ? column.placeholder : column.options[item.params[colKey]]['label']" :class="column.class ? column.class : ''" v-if="typeof column.hideon == 'undefined' || !column.hideon.includes(item.type)" disabled></v-select>
                    <div v-else class="category-field-filterable-na text-center">{{'COM_SELLACIOUS_FIELD_CUSTOMFIELDS_FIELD_NOT_APPLICABLE'|t}}</div>
                </div>
                <div class="field-row-col">
                  <v-select :class="'field-scope-select'" :placeholder="('COM_SELLACIOUS_FIELD_CUSTOMFIELDS_FIELD_SCOPE_OPTION_GLOBAL')|t" disabled></v-select>
                </div>
            </div>
        </div>
        <draggable v-model="categoryFields" class="category-fields-draggable">
            <div :class="getRowClass(item)" v-for="(item, index) in categoryFields" :key="index">
                <div class="field-row-col category-field-name category-field-row" style="display: flex; align-items: center;">
                    <i class="fa fa-arrows drag-icon"></i>
                    <input type="text" class="w100p inputbox field-name-input" :placeholder="item.title" :name="item.title_in_category ? options.input_field_name + '[' + index + '][title_in_category]' : ''" v-model="item.title_in_category">
                </div>
                <div class="field-row-col">
                  <v-select :options="requiredOptions" :placeholder="(item.is_required ? 'JYES' : 'JNO')|t" :reduce="(option) => option.code" v-model="item.required_in_category"></v-select>
                  <input v-if="item.required_in_category" type="hidden" :name="options.input_field_name + '[' + index + '][required_in_category]'" :value="item.required_in_category == '1' ? 'true' : 'false'">
                </div>
                <div class="field-row-col">
                  <v-select v-if="isFilterable(item)" :options="filterableOptions" :placeholder="(item.is_filterable == 1 && isFilterable(item) ? 'JYES' : 'JNO')|t" :reduce="(option) => option.code" v-model="item.filterable_in_category"></v-select>
                  <div v-else class="category-field-filterable-na text-center">{{'COM_SELLACIOUS_FIELD_CUSTOMFIELDS_FIELD_NOT_APPLICABLE'|t}}</div>
                  <input v-if="item.filterable_in_category != null && isFilterable(item)" type="hidden" :name="options.input_field_name + '[' + index + '][filterable_in_category]'" :value="item.filterable_in_category">
                </div>
                <div class="field-row-col">
                  <v-select v-if="isSortable(item)" :options="sortableOptions" :placeholder="(item.is_sortable == 1 && isSortable(item) ? 'JYES' : 'JNO')|t" :reduce="(option) => option.code" v-model="item.sortable_in_category"></v-select>
                  <div v-else class="category-field-sortable-na text-center">{{'COM_SELLACIOUS_FIELD_CUSTOMFIELDS_FIELD_NOT_APPLICABLE'|t}}</div>
                  <input v-if="item.sortable_in_category != null && isSortable(item)" type="hidden" :name="options.input_field_name + '[' + index + '][sortable_in_category]'" :value="item.sortable_in_category">
                </div>
                <div v-for="(column, colKey) in options.params" :key="colKey"  class="field-row-col">
                    <v-select :class="typeof column.class ? column.class : ''" v-if="typeof column.hideon == 'undefined' || !column.hideon.includes(item.type)" :options="Object.values(column.options)" label="label" :reduce="option => option.code" :placeholder="typeof item.params[colKey] == 'undefined' || typeof column.options[item.params[colKey]] == 'undefined' ? column.placeholder : column.options[item.params[colKey]]['label']" v-model="item.params_in_category[column.value]"></v-select>
                    <div v-else class="category-field-filterable-na text-center">{{'COM_SELLACIOUS_FIELD_CUSTOMFIELDS_FIELD_NOT_APPLICABLE'|t}}</div>
                    <input v-if="item.params_in_category[column.value] != null && (typeof column.hideon == 'undefined' || !column.hideon.includes(item.type))" type="hidden" :name="options.input_field_name + '[' + index + '][params_in_category][' + column.value + ']'" :value="item.params_in_category[column.value]">
                </div>
                <div class="field-row-col">
                    <v-select :class="'field-scope-select' + (!item.scope ? ' invalid' : '')" :options="scopeOptions" :reduce="(option) => option.code" v-model="item.scope">
                        <template #search="{attributes, events}">
                            <label :for="options.input_field_id + '_' + item.field_id + '_scope'" style="display: none;">{{'COM_SELLACIOUS_FIELD_CUSTOMFIELDS_FIELD_SCOPE'|t}}</label>
                            <input
                                :id="options.input_field_id + '_' + item.field_id + '_scope'"
                                :class="'vs__search' + (!item.scope ? ' invalid' : '')"
                                :required="!item.scope"
                                v-bind="attributes"
                                v-on="events"
                            />
                        </template>
                    </v-select>
                    <a href="#" @click.prevent="removeField(index)" class="category-field-remove text-danger"><i class="fa fa-trash"></i></a>

                    <input type="hidden" :name="options.input_field_name + '[' + index + '][field_id]'" :value="item.field_id">
                    <input type="hidden" :name="options.input_field_name + '[' + index + '][scope]'" :value="item.scope">
                    <input type="hidden" :name="options.input_field_name + '[' + index + '][ordering]'" :value="(index+1)">
                </div>
            </div>
            <div class="clearfix"></div>
            <div v-if="categoryFields.length > hide_after_count && canHideRows()">
                <a class="btn btn-success" v-if="showing_all" href="#" @click.prevent="toggleRows(0)">
                    <i class="fa fa-arrow-circle-up"></i>
                    {{ 'COM_SELLACIOUS_CUSTOM_FIELDS_SHOW_LESS'|t }}
                </a>
                <a class="btn btn-success" v-else href="#" @click.prevent="toggleRows(1)">
                    <i class="fa fa-arrow-circle-down"></i>
                    {{ 'COM_SELLACIOUS_CUSTOM_FIELDS_SHOW_MORE'|t }}
                    ({{ categoryFields.length - hide_after_count }})
                </a>
            </div>
        </draggable>
    </div>
</div>
