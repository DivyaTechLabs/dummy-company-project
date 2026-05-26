<div class="address-field-editor">
  <div v-if="field.lines == 1">
    <label>Text only: </label>
    <input type="checkbox" v-model="field.textOnly" :value="field.textOnly" />
  </div>
  <div>
    <label>{{ 'COM_SELLACIOUS_ADDRESS_FIELDS_NUMBER_OF_LINES' | t }}</label>
    <input type="number" max="3" min="1" v-model="field.lines" />
    <label>{{ 'COM_SELLACIOUS_ADDRESS_FIELDS_SEPARATOR' | t }}</label>
    <input type="text" v-model="field.separator" />
  </div>
  <div class="margin-top-5" v-if="field.lines > 1 && field.show == 2">
    <label>{{ 'COM_SELLACIOUS_ADDRESS_FIELDS_ADDRESS_LINE_2_REQUIRED' | t }}</label>
    <div class="btn-group">
        <label :for="id + '_' + field.name + '_address_line2_required_1'" class="btn btn-default" @click.prevent="field.line2 = 1" :class="field.line2 === 1 ? 'active' : ''">
          <span>{{ 'JYES' | t }}</span>
          <input type="radio" :id="id + '_' + field.name + '_address_line2_required_1'" :value="1" :checked="field.line2 === 1" />
        </label>
        <label :for="id + '_' + field.name + '_address_line2_required_0'" class="btn btn-default" @click.prevent="field.line2 = 0" :class="field.line2 === 0 ? 'active' : ''">
          <span>{{ 'JNO' | t }}</span>
          <input type="radio" :id="id + '_' + field.name + '_address_line2_required_0'" :value="0" :checked="field.line2 === 0" />
        </label>
    </div>
  </div>
  <div class="margin-top-5" v-if="field.lines == 3 && field.show == 2">
    <label>{{ 'COM_SELLACIOUS_ADDRESS_FIELDS_ADDRESS_LINE_3_REQUIRED' | t }}</label>
    <div class="btn-group">
        <label :for="id + '_' + field.name + '_address_line3_required_1'" class="btn btn-default" @click.prevent="field.line3 = 1" :class="field.line3 === 1 ? 'active' : ''">
          <span>{{ 'JYES' | t }}</span>
          <input type="radio" :id="id + '_' + field.name + '_address_line3_required_1'" :value="1" :checked="field.line3 === 1" />
        </label>
        <label :for="id + '_' + field.name + '_address_line3_required_0'" class="btn btn-default" @click.prevent="field.line3 = 0" :class="field.line3 === 0 ? 'active' : ''">
          <span>{{ 'JNO' | t }}</span>
          <input type="radio" :id="id + '_' + field.name + '_address_line3_required_0'" :value="0" :checked="field.line3 === 0" />
        </label>
    </div>
  </div>
</div>
