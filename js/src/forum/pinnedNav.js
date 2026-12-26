import app from 'flarum/forum/app';
import { extend } from 'flarum/common/extend';
import IndexSidebar from 'flarum/forum/components/IndexSidebar';
import LinkButton from 'flarum/common/components/LinkButton';
import pageUrl from './pageUrl';

const BELOW_ALL_DISCUSSIONS = 90;

export default function pinnedNav() {
  extend(IndexSidebar.prototype, 'navItems', function (items) {
    (app.forum.attribute('advancedPagesPinned') || []).forEach((page, index) => {
      items.add(
        'advancedPage-' + page.slug,
        <LinkButton href={pageUrl(page.slug)} icon={page.icon || 'far fa-file-alt'} external={true}>
          {page.title}
        </LinkButton>,
        BELOW_ALL_DISCUSSIONS - index
      );
    });
  });
}
