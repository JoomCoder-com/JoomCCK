// Only loaded for an own component with a "template" text: then nobody needs a build tool to write one.
import { compile } from '@vue/compiler-dom';
import * as Vue from 'vue';

export async function withRender(component: Vue.Component): Promise<Vue.Component> {
  const { code } = compile((component as { template: string }).template, { mode: 'function', hoistStatic: true });

  try {
    return { ...component, render: new Function('Vue', code)(Vue) } as Vue.Component;
  } catch (reason) {
    throw new Error('The security policy of this website does not allow templates in scripts. Use a render function, or build the component.', { cause: reason });
  }
}
