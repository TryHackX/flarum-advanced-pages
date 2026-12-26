import app from 'flarum/forum/app';
import { slugify } from '../common/slug';

const t = (key, params) => app.translator.trans('tryhackx-advanced-pages.forum.page.' + key, params, true);

const takenByForum = (id) => {
  const element = document.getElementById(id);

  return !!element && !element.closest('.AdvancedPages-content');
};

/**
 * @returns {{html: string, headings: Array<{id: string, text: string, depth: number}>}}
 */
export default function withHeadings(html) {
  const { body } = new DOMParser().parseFromString(html, 'text/html');
  const elements = [...body.querySelectorAll('h1, h2, h3')].filter(
    (heading) => heading.textContent.trim() && !heading.closest('blockquote, details')
  );
  const used = new Set([...body.querySelectorAll('[id]')].map(({ id }) => id));
  const top = Math.min(...elements.map(({ tagName }) => Number(tagName[1])));

  const headings = elements.map((heading, index) => {
    const text = heading.textContent.trim();

    if (!heading.id) {
      const base = slugify(text);
      let id = base || String(index + 1);

      for (let number = 2; used.has(id) || takenByForum(id); number++) id = (base ? base + '-' : 'h-') + number;

      used.add(id);
      heading.id = id;
    }

    const link = body.ownerDocument.createElement('a');

    link.className = 'AdvancedPages-anchor';
    link.href = '#' + heading.id;
    link.title = t('copy_heading');
    link.setAttribute('aria-label', t('copy_heading_label', { heading: text }));
    link.innerHTML = '<i class="fas fa-link" aria-hidden="true"></i>';
    heading.append(link);

    return { id: heading.id, text, depth: Number(heading.tagName[1]) - top };
  });

  return { html: body.innerHTML, headings };
}
