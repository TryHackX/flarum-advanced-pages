import app from 'flarum/common/app';

export const TYPES = ['html', 'bbcode', 'markdown', 'text', 'php', 'redirect'];

export default function editorRights() {
  if (app.data.settings) return { manages: true, types: TYPES, ...app.data.advancedPages };

  const rights = app.forum.attribute('advancedPagesEditor');

  return rights && { ...rights, types: TYPES.filter((type) => rights.types.includes(type)) };
}
