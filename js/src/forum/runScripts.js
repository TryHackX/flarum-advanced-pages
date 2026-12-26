const CLASSIC = ['', 'text/javascript', 'application/javascript'];

const loadsFile = (script) => script.src && !script.noModule && [...CLASSIC, 'module'].includes(script.type.trim().toLowerCase());

function preload(script) {
  const link = document.createElement('link');

  link.rel = 'preload';
  link.as = 'script';
  link.href = script.src;
  if (script.hasAttribute('crossorigin')) link.crossOrigin = script.getAttribute('crossorigin');
  document.head.appendChild(link);
}

/**
 * @param {() => boolean} left whether the reader has already left the page
 */
export default async function runScripts(container, left) {
  const scripts = [...container.querySelectorAll('script')];

  scripts.filter((script) => loadsFile(script) && script.type !== 'module').forEach(preload);

  for (const old of scripts) {
    if (left() || !old.isConnected) return;

    const script = document.createElement('script');

    [...old.attributes].forEach(({ name, value }) => script.setAttribute(name, value));
    script.textContent = old.textContent;
    script.async = old.hasAttribute('async');

    const finished = loadsFile(old) && !script.async && new Promise((resolve) => (script.onload = script.onerror = resolve));

    old.replaceWith(script);
    await finished;
  }
}
