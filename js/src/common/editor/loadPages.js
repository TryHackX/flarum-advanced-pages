import app from 'flarum/common/app';

const BATCH = 50;

/**
 * @param {string} fields names of attributes, with commas
 * @returns {Promise<Array<Record<string, any>>>}
 */
export default async function loadPages(fields) {
  const pages = new Map();

  for (let offset = 0, more = true; more; offset += BATCH) {
    const { data } = await app.request({
      method: 'GET',
      url: app.forum.attribute('apiUrl') + '/advanced-pages',
      params: { 'fields[advanced-pages]': fields, sort: 'title,createdAt', 'page[offset]': offset, 'page[limit]': BATCH },
    });

    data.forEach(({ id, attributes }) => pages.set(id, { ...attributes, id: Number(id) }));
    more = data.length === BATCH;
  }

  return [...pages.values()];
}
