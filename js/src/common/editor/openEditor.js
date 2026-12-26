import app from 'flarum/common/app';

let texts = null;

function loadTexts() {
  if (app.data.settings) return null;

  texts ??= app
    .request({ method: 'GET', url: app.forum.attribute('apiUrl') + '/advanced-pages-texts' })
    .then((translations) => app.translator.addTranslations(translations))
    .catch((error) => {
      texts = null;
      throw error;
    });

  return texts;
}

/**
 * @param {number|null} pageId null for a new page
 * @param {(data: object|null, stay: boolean) => void} onchange after saving, or with null after deleting
 */
export default function openEditor(pageId, onchange) {
  return app.modal.show(() => Promise.all([import('./EditPageModal'), loadTexts()]).then(([module]) => module), { pageId, onchange });
}
