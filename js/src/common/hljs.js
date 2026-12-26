import hljs from 'highlight.js/lib/core';
import bash from 'highlight.js/lib/languages/bash';
import css from 'highlight.js/lib/languages/css';
import javascript from 'highlight.js/lib/languages/javascript';
import json from 'highlight.js/lib/languages/json';
import markdown from 'highlight.js/lib/languages/markdown';
import php from 'highlight.js/lib/languages/php';
import python from 'highlight.js/lib/languages/python';
import sql from 'highlight.js/lib/languages/sql';
import xml from 'highlight.js/lib/languages/xml';

Object.entries({ bash, css, javascript, json, markdown, php, python, sql, xml }).forEach(([name, language]) => hljs.registerLanguage(name, language));
hljs.registerAliases('shell', { languageName: 'bash' });

export default hljs;
