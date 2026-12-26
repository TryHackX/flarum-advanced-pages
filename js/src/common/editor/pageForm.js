const text = (value) => (value || '').trim() || null;
const lines = (value) => (value || '').replace(/\r\n?/g, '\n');

const FIELDS = {
  title: ['', (form) => form.title.trim()],
  slug: ['', (form) => form.slug.trim()],
  icon: ['', (form) => text(form.icon)],
  content: ['', (form) => form.content],
  contentType: ['html', (form) => form.contentType],
  newlineMode: ['flarum', (form) => form.newlineMode],
  isPublished: [false, (form) => form.isPublished],
  isHidden: [false, (form) => form.isHidden],
  isRestricted: [false, (form) => form.isRestricted],
  allowScripts: [false, (form) => ['html', 'php'].includes(form.contentType) && form.allowScripts],
  metaDescription: ['', (form) => text(form.metaDescription)],
  visibleGroups: [null, (form) => (form.visibleGroups ? [...form.visibleGroups].sort((a, b) => a - b) : null)],
  parentId: [null, (form) => form.parentId || null],
  redirectImmediate: [true, (form) => form.redirectImmediate],
  showNavigation: [true, (form) => form.showNavigation],
  ogImage: ['', (form) => text(form.ogImage)],
  noIndex: [false, (form) => form.noIndex],
  isPinned: [false, (form) => form.isPinned, true],
  pinnedIcon: ['', (form) => (form.isPinned ? text(form.pinnedIcon) : null), true],
  pinnedLabel: ['', (form) => (form.isPinned ? text(form.pinnedLabel) : null), true],
  breadcrumbsCss: ['', (form) => (form.parentId ? null : text(form.breadcrumbsCss)), true],
};

export const NAMES = Object.keys(FIELDS);

/**
 * @param {Record<string, any>|null} attributes the saved page, null for a new one
 */
export function readForm(attributes, firstType = 'html') {
  const form = {};

  NAMES.forEach((name) => {
    const saved = attributes ? attributes[name] : undefined;

    form[name] = attributes ? (saved ?? (typeof FIELDS[name][0] === 'boolean' ? false : FIELDS[name][0])) : FIELDS[name][0];
  });

  if (!attributes) form.contentType = firstType;
  form.content = lines(form.content);

  return form;
}

export function writeForm(form, manages = true) {
  return Object.fromEntries(NAMES.filter((name) => manages || !FIELDS[name][2]).map((name) => [name, FIELDS[name][1](form)]));
}
