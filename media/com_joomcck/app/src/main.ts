// Only a dynamic import: Joomla adds "?version" to this file's address, and a chunk importing it back
// by its bare name would run the whole app twice.
void import('./boot').then(({ start }) => start());

export {};
