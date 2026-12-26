/**
 * @returns {Promise<void>} rejected when the browser does not give access to the clipboard
 */
export default function copyText(text) {
  if (navigator.clipboard) return navigator.clipboard.writeText(text).catch(() => copyFromField(text));

  return copyFromField(text);
}

function copyFromField(text) {
  const field = document.createElement('textarea');

  field.value = text;
  field.className = 'sr-only';
  document.body.appendChild(field);
  field.select();

  const copied = document.execCommand('copy');

  field.remove();

  return copied ? Promise.resolve() : Promise.reject(new Error('copy'));
}
