import app from 'flarum/forum/app';
import Button from 'flarum/common/components/Button';
import Comment from 'flarum/forum/components/Comment';
import CommentPost from 'flarum/forum/components/CommentPost';
import GlobalSearch from 'flarum/forum/components/GlobalSearch';
import SessionDropdown from 'flarum/forum/components/SessionDropdown';
import { extend, override } from 'flarum/common/extend';
import PagesSearchSource from './PagesSearchSource';
import addCodeToolbar from './addCodeToolbar';
import openEditor from '../common/editor/openEditor';
import pageUrl from './pageUrl';
import pinnedNav from './pinnedNav';

export { default as extend } from './extend';

const buttonsInPosts = () => app.forum.attribute('tryhackx-advanced-pages.code_buttons_in_posts');

app.initializers.add('tryhackx-advanced-pages', () => {
  pinnedNav();

  extend(CommentPost.prototype, ['oncreate', 'onupdate'], function () {
    if (buttonsInPosts() && this.element) addCodeToolbar(this.element.querySelector('.Post-body'));
  });

  override(Comment.prototype, 'contentHtml', function (original) {
    const html = original() || '';

    return buttonsInPosts() && /^\s*<pre\b/i.test(html) ? '<!---->' + html : html;
  });

  extend(GlobalSearch.prototype, 'sourceItems', (items) => {
    if (app.forum.attribute('advancedPagesSearch')) items.add('advanced-pages', new PagesSearchSource(), -10);
  });

  extend(SessionDropdown.prototype, 'items', (items) => {
    const rights = app.forum.attribute('advancedPagesEditor');

    if (!rights || !rights.types.length) return;

    items.add(
      'newAdvancedPage',
      <Button icon="far fa-file-alt" onclick={() => openEditor(null, (data, stay) => data && !stay && m.route.set(pageUrl(data.attributes.slug)))}>
        {app.translator.trans('tryhackx-advanced-pages.forum.new_page')}
      </Button>,
      40
    );
  });
});
