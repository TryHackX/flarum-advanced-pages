let highlighter = null;

export default function highlightCode(container) {
  const blocks = [...container.querySelectorAll('pre code, code[class*="language-"]')].filter((block) => !block.dataset.highlighted);

  if (!blocks.length) return;

  highlighter ??= import('../common/hljs').then((module) => module.default).catch(() => null);
  highlighter.then((hljs) => {
    if (hljs) blocks.filter((block) => block.isConnected).forEach((block) => hljs.highlightElement(block));
  });
}
