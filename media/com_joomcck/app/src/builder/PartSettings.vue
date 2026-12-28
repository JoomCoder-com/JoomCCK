<script setup lang="ts">
// What can be set about the part that is open. Every change counts at once: the preview shows it, and Undo takes it back.
import { computed, onMounted, ref, shallowRef, toRaw, useTemplateRef, watch } from 'vue';
import SettingsBlocks from '../components/SettingsBlocks.vue';
import { createForm, type FormState } from '../forms/state';
import type { Condition } from '../forms/types';
import { formTexts, t } from '../lib/api';
import AnswerRules from './AnswerRules.vue';
import { all, type AnswerRule, type Part } from './arrangement';
import ConditionEditor from './ConditionEditor.vue';
import { useBuilder } from './context';

const { part } = defineProps<{ part: Part }>();
const builder = useBuilder();
const question = part.path ? builder.questions[part.path] : undefined;
const change = part.path ? builder.form.value.inputs[part.path] : undefined;
const schema = question?.form ?? builder.kinds[part.is]?.form;
const id = `jcck-set-${part.key.replaceAll('.', '-')}`;

const element = useTemplateRef<HTMLFormElement>('element');
const state = shallowRef<FormState>();
const when = shallowRef<Condition | null>(structuredClone(toRaw(change?.when ?? part.when ?? null)));
const requiredWhen = shallowRef<Condition | null>(structuredClone(toRaw(change?.required_when ?? null)));
const isRequiredWhen = ref(change?.required === 'when');
const lockWhen = shallowRef<Condition | null>(structuredClone(toRaw(change?.lock_when ?? null)));
const isLockedWhen = ref(change?.lock === 'when');
const fill = shallowRef<AnswerRule[]>(structuredClone(toRaw(change?.fill ?? [])));
const only = shallowRef<AnswerRule[]>(structuredClone(toRaw(change?.only ?? [])));

/** A part can't wait for a question that is itself in it. */
const others = computed(() => {
  const inside = new Set([...all([part])].map(({ key }) => key));
  const placed = new Set([...all(builder.form.value.blocks)].map(({ key }) => key));
  return Object.values(builder.questions).filter(({ path }) => !inside.has(path)).map((one) => (placed.has(one.path) ? one : { ...one, label: t('NOT_HERE', one.label) }));
});
const mistakes = (name: string): string[] => builder.errors.value[`${part.key}.${name}`] ?? [];

onMounted(() => {
  if (!schema || !element.value) return;

  const { required_when: _required, lock_when: _lock, when: _when, fill: _fill, only: _only, ...answers } = change ?? {};
  const values = { ...structuredClone(toRaw(schema.values)), ...structuredClone(toRaw(question ? answers : part.props ?? {})) };
  const form = createForm({ form: { ...schema, values }, prefix: id, heading: 4, parts: {}, scripts: {}, texts: formTexts() }, element.value);
  state.value = form;
  watch(form.values, () => {
    isRequiredWhen.value = form.values.required === 'when';
    isLockedWhen.value = form.values.lock === 'when';
    save();
  }, { deep: true });
  watch(builder.errors, (errors) => {
    for (const path of Object.keys(form.errors)) delete form.errors[path];
    for (const [path, texts] of Object.entries(errors)) {
      const own = path.startsWith(`${part.key}.`) ? path.slice(part.key.length + 1) : '';
      if (own in form.inputs) form.errors[own] = texts;
    }
  }, { immediate: true });
});

function save(): void {
  const values = state.value ? structuredClone(toRaw(state.value.settings.form.values)) : {};

  builder.change(part.key, question
    ? { ...values, required_when: isRequiredWhen.value ? requiredWhen.value : null, lock_when: isLockedWhen.value ? lockWhen.value : null, fill: fill.value, only: only.value, when: when.value }
    : { props: values, when: when.value });
}

function setWhen(condition: Condition | null): void {
  when.value = condition;
  save();
}

function setLockWhen(condition: Condition | null): void {
  lockWhen.value = condition;
  save();
}

function setRules(kind: 'fill' | 'only', rules: AnswerRule[]): void {
  (kind === 'fill' ? fill : only).value = rules;
  save();
}

function setRequiredWhen(condition: Condition | null): void {
  requiredWhen.value = condition;
  save();
}
</script>

<template>
  <form ref="element" class="jcck-form jcck-part-settings" novalidate :aria-label="builder.nameOf(part)" @submit.prevent>
    <SettingsBlocks v-if="state" :form="state" />
    <ConditionEditor v-if="isRequiredWhen" :id="`${id}-required-when`" :label="t('REQUIRED_WHEN')" :condition="requiredWhen" :questions="others" :errors="mistakes('required_when')" is-needed @change="setRequiredWhen" />
    <ConditionEditor v-if="isLockedWhen" :id="`${id}-lock-when`" :label="t('LOCKED_WHEN')" :condition="lockWhen" :questions="others" :errors="mistakes('lock_when')" is-needed @change="setLockWhen" />
    <AnswerRules v-if="question?.fillsWith && question.canFill" :id="`${id}-fill`" kind="fill" :question="question" :rules="fill" :questions="others" :errors="mistakes" @change="setRules('fill', $event)" />
    <AnswerRules v-if="question?.fillsWith === 'choice'" :id="`${id}-only`" kind="only" :question="question" :rules="only" :questions="others" :errors="mistakes" @change="setRules('only', $event)" />
    <ConditionEditor v-if="!question?.isAlways" :id="`${id}-when`" :label="t('SHOWN')" :condition="when" :questions="others" :errors="mistakes('when')" @change="setWhen" />
    <p v-for="mistake in mistakes('is')" :key="mistake" class="jcck-error">{{ mistake }}</p>
    <div v-if="!question?.isAlways" class="jcck-part-out">
      <button type="button" class="jcck-btn jcck-btn-small" :aria-describedby="part.blocks?.length ? `${id}-out` : undefined" @click="builder.remove(part.key)">{{ t(question ? 'TAKE_OUT' : 'REMOVE_PART') }}</button>
      <span v-if="part.blocks?.length" :id="`${id}-out`" class="jcck-help jcck:mt-0!">{{ t('REMOVE_PART_HELP') }}</span>
    </div>
  </form>
</template>
