<script setup lang="ts">
import { computed, defineAsyncComponent } from 'vue';
import { lookOf, type InputProps } from '../field';
import { useForm } from '../state';

const SearchBox = defineAsyncComponent(() => import('./SearchBox.vue'));
const props = defineProps<InputProps>();
const emit = defineEmits<{ 'update:modelValue': [value: string | string[]]; blur: [] }>();
const form = useForm();

const look = computed(() => lookOf(props.input));
const options = computed(() => props.input.options ?? []);
const hasBlank = computed(() => options.value.some((option) => option.value === ''));
const isTree = computed(() => options.value.some((option) => option.level));
const chosen = computed<string[]>(() => [props.modelValue ?? []].flat().map(String).filter((value) => value !== ''));
const native = computed(() => {
  // The group around them has the description; each box only says whether it is wrong.
  const { id: _id, required: _required, 'aria-describedby': _describedBy, ...rest } = props.attrs;
  return props.input.multiple ? rest : { ...rest, required: props.attrs.required };
});

function choose(values: string[]): void {
  emit('update:modelValue', props.input.multiple ? values : (values.at(-1) ?? ''));
}

function toggle(value: string, isOn: boolean): void {
  choose(props.input.multiple ? options.value.map((option) => option.value).filter((item) => (item === value ? isOn : chosen.value.includes(item))) : [value]);
}
</script>

<template>
  <select v-if="look === 'select'" v-bind="attrs" class="jcck-control" :value="chosen[0] ?? ''" @change="choose([($event.target as HTMLSelectElement).value])" @blur="emit('blur')">
    <option v-if="!hasBlank && (!attrs.required || !chosen.length)" value="">{{ form.text('choose') }}</option>
    <option v-for="option in options" :key="option.value" :value="option.value" :disabled="option.closed">{{ '\u00a0\u00a0\u00a0'.repeat(option.level ?? 0) + option.text }}</option>
  </select>
  <!-- Off is an answer too, so nobody has to switch it on. -->
  <input
    v-else-if="look === 'switch'" v-bind="{ ...attrs, required: undefined }" class="jcck-switch" type="checkbox" role="switch"
    :checked="chosen[0] === '1'" @change="choose([($event.target as HTMLInputElement).checked ? '1' : '0'])"
  >
  <p v-else-if="!options.length && !input.props?.url" class="jcck-help">{{ form.text('empty') }}</p>
  <SearchBox v-else-if="look === 'search'" :input="input" :attrs="attrs" :options="options" :chosen="chosen" @choose="choose" @blur="emit('blur')" />
  <template v-else>
    <div class="jcck-choices" :class="[`jcck-choices-${look}`, { 'jcck-choices-tree': isTree }]">
      <label v-for="(option, i) in options" :key="option.value" class="jcck-choice" :style="option.level ? { marginInlineStart: `${option.level * 1.5}rem` } : undefined">
        <input
          v-bind="native" :id="`${attrs.id}-${i}`" :type="input.multiple ? 'checkbox' : 'radio'" :value="option.value" :disabled="option.closed"
          :checked="chosen.includes(option.value)" @change="toggle(option.value, ($event.target as HTMLInputElement).checked)"
        >
        <span>{{ option.text }}</span>
      </label>
    </div>
    <button v-if="!input.multiple && !attrs.required && chosen.length" class="jcck-link" type="button" @click="choose([])">{{ form.text('clear') }}</button>
  </template>
</template>
