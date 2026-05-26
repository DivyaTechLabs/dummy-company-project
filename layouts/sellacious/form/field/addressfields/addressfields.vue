<div :class="'address-fields' + (disable_drag == 1 ? ' drag-disabled' : '')">
  <div :class="'address-fields-section' + (show_lang_keys == 1 ? ' inc-lang' : '')">
    <h3>{{ 'COM_SELLACIOUS_ADDRESS_FIELDS_SECTION_FIELDS' | t }}</h3>
    <draggable v-model="fields" class="address-drag-drop" :disabled="(disable_drag == 1 ? true : false)">
      <div v-for="(field, i) in fields" :key="i" class="address-field" :class="field.class">
        <b class="field-label">{{ field.label | t }}</b>
        <input type="text" class="noborder" v-model="field.labelValue" v-if="disable_rename == 0"/>
        <div class="btn-group" >
          <label :for="id + '_' + field.name + '_0'" class="btn btn-default field-status" @click.prevent="field.show = 0" :class="field.show === 0 ? 'active' : ''">
            <span>{{ 'JHIDE' | t }}</span>
            <input type="radio" :id="id + '_' + field.name + '_0'" :name="name" :value="0" :checked="field.show === 0" />
          </label>
          <label :for="id + '_' + field.name + '_1'" class="btn btn-default field-status" @click.prevent="field.show = 1" :class="field.show === 1 ? 'active' : ''">
            <span>{{ 'JSHOW' | t }}</span>
            <input type="radio" :id="id + '_' + field.name + '_1'" :name="name" :value="1" :checked="field.show === 1" />
          </label>
          <label :for="id + '_' + field.name + '_2'" class="btn btn-default field-status" @click.prevent="field.show = 2" :class="field.show === 2 ? 'active' : ''">
            <span>{{ 'JREQUIRED' | t }}</span>
            <input type="radio" :id="id + '_' + field.name + '_2'" :name="name" :value="2" :checked="field.show === 2" />
          </label>
        </div>
        <component :is="`field-${field.type}`" :id="`${id}_${field.name}`" :field="field"></component>
      </div>
    </draggable>
  </div>
  <div class="address-lang-keys" v-if="show_lang_keys == 1">
    <h3>{{ 'COM_SELLACIOUS_ADDRESS_FIELDS_SECTION_LANGUAGE_KEYS' | t }}</h3>
    <div v-for="(field, i) in fields" :key="i" class="address-lang-key" :data-field-class="field.class">
      <span class="lang-key" v-if="field.labelValue === field.labelTxt">
        <a :href="field.langUrl" target="_blank">{{ field.label }}</a>
      </span>
    </div>
  </div>
	<input type="hidden" :id="id" :name="name" :value="output" />
</div>
