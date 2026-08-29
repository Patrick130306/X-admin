# X-admin Code Wiki

> 版本：v0.1.6 · MIT License
> 基于 PHP + SQLite3 的轻量级「动静分离」内容管理系统

## 文档索引

| 文档 | 说明 |
|------|------|
| [01-项目架构概览](01-architecture-overview.md) | 整体设计理念、目录结构、运行流程、请求生命周期 |
| [02-核心类与函数](02-core-classes.md) | Database / Hook / Auth / StaticGenerator / Markdown / Helpers / pinyin 详解 |
| [03-数据库设计](03-database-schema.md) | 9 张表结构说明、字段含义、索引与关系 |
| [04-配置与常量](04-configuration.md) | config.php 常量详解、路径约定、可覆盖项 |
| [05-后台管理模块](05-admin-module.md) | admin/ 目录模块划分、每个页面的职责与数据流 |
| [06-主题模板系统](06-theme-system.md) | 主题目录结构、模板变量、XATplHelpers、渲染流程 |
| [07-插件系统](07-plugin-system.md) | 钩子机制、内置钩子列表、插件开发规范、示例分析 |
| [08-静态生成与部署](08-static-deployment.md) | StaticGenerator 工作流、build.php CLI、GitHub Actions |
| [09-安全机制](09-security.md) | 防注入 / CSRF / XSS / 防爆破 / 文件上传安全 / 目录保护 |

---

## 快速术语表

| 术语 | 含义 |
|------|------|
| 动静分离 | 后台 PHP 动态管理，前端纯静态 HTML，访问时不经过 PHP |
| 全量生成 `generateAll()` | 重建所有静态页：首页+分类+标签+文章+单页+Sitemap/RSS/Search/robots |
| 增量生成 `generateContent()` | 发布单篇时仅重建受影响的页面（详情页+所属分类+标签+首页+邻居+索引） |
| `CONTENT_PATH` | 静态 HTML 输出根目录（默认=站点根，CI 可覆盖到 `dist/`） |
| `WEB_ROOT` | 站点根目录（x-admin 的上一级） |
| `ROOT_PATH` | 代码根目录（即 x-admin/） |
| 钩子（Hook） | 插件系统的扩展点，分 Action（无返回值）和 Filter（有返回值）两类 |
| Slug | URL 友好别名，如 `x-admin-php-sqlite3` |
