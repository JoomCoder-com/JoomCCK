// Only loaded for an own component with a "template" text: then nobody needs a build tool to write one.
import { compile } from '@vue/compiler-dom';
import * as Vue from 'vue';

type Render = (...parts: unknown[]) => Vue.VNodeChild;

/** Vue marks what was compiled in the browser like this, and reads the names in it another way. */
const run = (code: string): Render => Object.assign((new Function('Vue', code) as (vue: typeof Vue) => Render)(Vue), { _rc: true });
const codeOf = (template: string): string => compile(template, { mode: 'function', hoistStatic: true }).code;

// For the components inside an own component.
Vue.registerRuntimeCompiler((template: string) => run(codeOf(template)));

export async function withRender(component: Vue.Component): Promise<Vue.Component> {
  const code = codeOf((component as { template: string }).template);

  try {
    return { ...component, render: run(code) } as Vue.Component;
  } catch (reason) {
    throw new Error('The security policy of this website does not allow templates in scripts. Use a render function, or build the component.', { cause: reason });
  }
}
