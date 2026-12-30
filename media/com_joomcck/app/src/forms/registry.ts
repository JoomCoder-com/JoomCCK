import { defineAsyncComponent, type Component } from 'vue';
import BoxPart from './parts/BoxPart.vue';
import ButtonsPart from './parts/ButtonsPart.vue';
import ColumnPart from './parts/ColumnPart.vue';
import DraftPart from './parts/DraftPart.vue';
import FieldPart from './parts/FieldPart.vue';
import FoldPart from './parts/FoldPart.vue';
import LinePart from './parts/LinePart.vue';
import PicturePart from './parts/PicturePart.vue';
import RowPart from './parts/RowPart.vue';
import StepsPart from './parts/StepsPart.vue';
import SummaryPart from './parts/SummaryPart.vue';
import TabsPart from './parts/TabsPart.vue';
import TextPart from './parts/TextPart.vue';
import ChoiceInput from './inputs/ChoiceInput.vue';
import DateInput from './inputs/DateInput.vue';
import NumberInput from './inputs/NumberInput.vue';
import TextInput from './inputs/TextInput.vue';
import TextareaInput from './inputs/TextareaInput.vue';

export const parts: Record<string, Component> = {
  field: FieldPart, box: BoxPart, row: RowPart, column: ColumnPart, tabs: TabsPart, steps: StepsPart, fold: FoldPart,
  text: TextPart, picture: PicturePart, line: LinePart, buttons: ButtonsPart, summary: SummaryPart, draft: DraftPart,
};

export const inputs: Record<string, Component> = {
  text: TextInput,
  email: TextInput,
  link: TextInput,
  textarea: TextareaInput,
  number: NumberInput,
  date: DateInput,
  choice: ChoiceInput,
  words: defineAsyncComponent(() => import('./inputs/WordsInput.vue')),
  rows: defineAsyncComponent(() => import('./inputs/RowsInput.vue')),
  files: defineAsyncComponent(() => import('./inputs/FilesInput.vue')),
  editor: defineAsyncComponent(() => import('./inputs/EditorInput.vue')),
  media: defineAsyncComponent(() => import('./inputs/MediaInput.vue')),
  captcha: defineAsyncComponent(() => import('./inputs/CaptchaInput.vue')),
};

const loaded = new Map<string, Component>();

/** The component of an own script. When it can't be used, the page goes on with ours and the console says why. */
function own(address: string, core: Component | undefined): Component {
  const known = loaded.get(address);
  if (known) return known;

  const component = defineAsyncComponent(async () => {
    try {
      // It is an address of the website, also while our own scripts come from the dev server.
      const found = (await import(/* @vite-ignore */ new URL(address, location.href).href) as { default?: Component }).default;
      if (!found) throw new Error('it has no "export default"');
      return typeof found === 'object' && 'template' in found && !('render' in found) ? await (await import('./compile')).withRender(found) : found;
    } catch (reason) {
      console.error(`JoomCCK can't use ${address}:`, reason);
      return core ?? TextInput;
    }
  });

  loaded.set(address, component);
  return component;
}

export const inputFor = (name: string, address?: string): Component => (address ? own(address, inputs[name]) : (inputs[name] ?? TextInput));
export const partFor = (name: string, address?: string): Component => (address ? own(address, parts[name]) : (parts[name] ?? parts.text));
