import Model from 'flarum/common/Model';

const PLAIN = [
  'title',
  'slug',
  'icon',
  'content',
  'contentType',
  'contentHtml',
  'newlineMode',
  'isPublished',
  'isHidden',
  'isRestricted',
  'allowScripts',
  'metaDescription',
  'visibleGroups',
  'parentId',
  'position',
  'breadcrumbsCss',
  'isPinned',
  'pinnedIcon',
  'pinnedLabel',
  'viewCount',
  'recentViews',
  'redirectUrl',
  'redirectImmediate',
  'treeBreadcrumbsCss',
  'showNavigation',
  'navigation',
  'ogImage',
  'noIndex',
  'oldSlugs',
  'canEdit',
];

export default class Page extends Model {
  ancestors() {
    return this.attribute('ancestors') || [];
  }
}

PLAIN.forEach((name) => (Page.prototype[name] = Model.attribute(name)));

Object.assign(Page.prototype, {
  createdAt: Model.attribute('createdAt', Model.transformDate),
  updatedAt: Model.attribute('updatedAt', Model.transformDate),
  user: Model.hasOne('user'),
  editUser: Model.hasOne('editUser'),
});
