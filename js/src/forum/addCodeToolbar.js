import app from 'flarum/forum/app';
import copyText from './copyText';

const SHOWN = 1500;
const EDGE = 6;
const t = (key) => app.translator.trans('tryhackx-advanced-pages.forum.code.' + key, {}, true);

function button(label, action) {
  const element = document.createElement('button');

  element.type = 'button';
  element.className = 'AdvancedPages-codeBtn';
  element.textContent = label;
  element.addEventListener('click', () => action(element));

  return element;
}

function select(code) {
  const range = document.createRange();

  range.selectNodeContents(code);
  getSelection().removeAllRanges();
  getSelection().addRange(range);
}

function chosenText(code) {
  const selection = getSelection();
  const inside = !selection.isCollapsed && code.contains(selection.anchorNode) && code.contains(selection.focusNode);

  return (inside && selection.toString()) || code.textContent;
}

function copy(code, element, label) {
  copyText(chosenText(code)).then(
    () => {
      element.textContent = t('copied');
      element.classList.add('is-copied');
      setTimeout(() => {
        element.textContent = label;
        element.classList.remove('is-copied');
      }, SHOWN);
    },
    () => select(code)
  );
}

function place(wrap, bar, boxes) {
  const scrolling = boxes.find((box) => box.offsetWidth > box.clientWidth && box.scrollHeight > box.clientHeight + 1);

  if (!scrolling) {
    bar.style.right = '';

    return;
  }

  const scrollbar = scrolling.offsetWidth - scrolling.clientWidth;
  const right = scrolling.getBoundingClientRect().right - scrollbar;

  bar.style.right = Math.max(0, Math.round(wrap.getBoundingClientRect().right - right)) + EDGE + 'px';
}

export default function addCodeToolbar(container) {
  if (!container) return;

  container.querySelectorAll('pre').forEach((pre) => {
    const code = pre.querySelector('code');

    if (!code || pre.parentNode.classList.contains('AdvancedPages-codeWrap')) return;

    const wrap = document.createElement('div');
    const bar = document.createElement('div');

    wrap.className = 'AdvancedPages-codeWrap';
    pre.replaceWith(wrap);
    bar.className = 'AdvancedPages-codeToolbar';
    bar.append(
      button(t('select'), () => select(code)),
      button(t('copy'), (element) => copy(code, element, t('copy')))
    );
    wrap.append(pre, bar);

    const watcher = new ResizeObserver(() => place(wrap, bar, [pre, code]));
    watcher.observe(pre);
    watcher.observe(code);
  });
}
