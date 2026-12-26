import app from 'flarum/forum/app';

export default function pageUrl(slug) {
  return (app.forum.attribute('basePath') || '') + '/p/' + slug;
}
