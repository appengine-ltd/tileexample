import type { InjectionKey } from 'vue';
import type { ConsoleState } from '@/composables/useConsole';

export const consoleKey: InjectionKey<ConsoleState> = Symbol('console');
