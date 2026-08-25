-- X-admin v0.1 数据库结构 (SQLite3)

CREATE TABLE IF NOT EXISTS users (
  id          INTEGER PRIMARY KEY AUTOINCREMENT,
  username    TEXT NOT NULL UNIQUE,
  password    TEXT NOT NULL,
  nickname    TEXT DEFAULT '',
  email       TEXT DEFAULT '',
  role        TEXT DEFAULT 'admin',          -- admin / editor
  status      INTEGER DEFAULT 1,             -- 1启用 0禁用
  created_at  TEXT DEFAULT (datetime('now','localtime'))
);

CREATE TABLE IF NOT EXISTS categories (
  id          INTEGER PRIMARY KEY AUTOINCREMENT,
  name        TEXT NOT NULL,
  slug        TEXT NOT NULL UNIQUE,
  description TEXT DEFAULT '',
  parent_id   INTEGER DEFAULT 0,
  sort        INTEGER DEFAULT 0,
  created_at  TEXT DEFAULT (datetime('now','localtime'))
);
CREATE INDEX IF NOT EXISTS idx_cat_slug ON categories(slug);
CREATE INDEX IF NOT EXISTS idx_cat_parent ON categories(parent_id);

CREATE TABLE IF NOT EXISTS tags (
  id          INTEGER PRIMARY KEY AUTOINCREMENT,
  name        TEXT NOT NULL,
  slug        TEXT NOT NULL UNIQUE,
  created_at  TEXT DEFAULT (datetime('now','localtime'))
);
CREATE INDEX IF NOT EXISTS idx_tag_slug ON tags(slug);

CREATE TABLE IF NOT EXISTS contents (
  id           INTEGER PRIMARY KEY AUTOINCREMENT,
  type         TEXT DEFAULT 'article',       -- article / page
  title        TEXT NOT NULL,
  slug         TEXT NOT NULL UNIQUE,
  excerpt      TEXT DEFAULT '',
  content_md   TEXT DEFAULT '',
  content_html TEXT DEFAULT '',
  category_id  INTEGER DEFAULT 0,
  status       TEXT DEFAULT 'draft',          -- published / draft
  cover        TEXT DEFAULT '',
  author_id    INTEGER DEFAULT 1,
  views        INTEGER DEFAULT 0,
  sort         INTEGER DEFAULT 0,
  template     TEXT DEFAULT '',               -- 指定模板（可选）
  seo_title    TEXT DEFAULT '',
  seo_keywords TEXT DEFAULT '',
  seo_description TEXT DEFAULT '',
  created_at   TEXT DEFAULT (datetime('now','localtime')),
  updated_at   TEXT DEFAULT (datetime('now','localtime')),
  published_at TEXT DEFAULT ''
);
CREATE INDEX IF NOT EXISTS idx_content_type ON contents(type);
CREATE INDEX IF NOT EXISTS idx_content_slug ON contents(slug);
CREATE INDEX IF NOT EXISTS idx_content_cat ON contents(category_id);
CREATE INDEX IF NOT EXISTS idx_content_status ON contents(status);

CREATE TABLE IF NOT EXISTS content_tags (
  content_id  INTEGER NOT NULL,
  tag_id      INTEGER NOT NULL,
  PRIMARY KEY (content_id, tag_id)
);
CREATE INDEX IF NOT EXISTS idx_ct_tag ON content_tags(tag_id);

CREATE TABLE IF NOT EXISTS links (
  id          INTEGER PRIMARY KEY AUTOINCREMENT,
  name        TEXT NOT NULL,
  url         TEXT NOT NULL,
  description TEXT DEFAULT '',
  sort        INTEGER DEFAULT 0,
  status      INTEGER DEFAULT 1,
  logo        TEXT DEFAULT '',
  created_at  TEXT DEFAULT (datetime('now','localtime'))
);

CREATE TABLE IF NOT EXISTS menus (
  id          INTEGER PRIMARY KEY AUTOINCREMENT,
  name        TEXT NOT NULL,
  url         TEXT NOT NULL DEFAULT '',   -- 内部路径如 'category/default.html'；外部链接如 'https://example.com'；空串或 '/' 表示首页
  target      TEXT DEFAULT '_self',      -- _self / _blank
  parent_id   INTEGER DEFAULT 0,         -- 父菜单 ID（0=顶级）
  sort        INTEGER DEFAULT 0,
  status      INTEGER DEFAULT 1,          -- 1显示 0隐藏
  created_at  TEXT DEFAULT (datetime('now','localtime'))
);
CREATE INDEX IF NOT EXISTS idx_menu_parent ON menus(parent_id);
CREATE INDEX IF NOT EXISTS idx_menu_status ON menus(status);

CREATE TABLE IF NOT EXISTS settings (
  k  TEXT PRIMARY KEY,
  v  TEXT DEFAULT ''
);

CREATE TABLE IF NOT EXISTS uploads (
  id          INTEGER PRIMARY KEY AUTOINCREMENT,
  name        TEXT NOT NULL,
  path        TEXT NOT NULL,
  size        INTEGER DEFAULT 0,
  mime        TEXT DEFAULT '',
  created_at  TEXT DEFAULT (datetime('now','localtime'))
);
