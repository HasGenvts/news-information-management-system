# 新闻信息管理系统（Laravel 重构版）

原项目是 2021 年前后的过程式 PHP + MySQL 练习项目（`news-information-management-system`）。
这一版按现代框架重写，业务范围保持一致：栏目 → 文章 → 标签 → 评论 → 后台账号。

## 技术栈

- Laravel 13 + Eloquent，全部查询走参数绑定
- SQLite（零依赖，方便本地跑；换 MySQL 只需改 `.env`）
- Blade + 手写 CSS（无 npm 构建步骤）
- Quill 2.0.3 富文本编辑器（已放进 `public/vendor/quill`，不走 CDN）
- ImageMagick（`convert`）做图片重编码与缩略图
- PHPUnit 12

## 运行

```bash
cp .env.example .env        # 已有 .env 可跳过
php artisan key:generate
touch database/database.sqlite
php artisan migrate
php artisan db:seed
php artisan storage:link      # 图片走 storage/app/public，必须建软链
php artisan serve --host=127.0.0.1 --port=8903
```

访问 http://127.0.0.1:8903

## 编辑与上传

后台「文章管理 → 发布新文章」里：

| 功能 | 说明 |
| --- | --- |
| 富文本正文 | Quill 工具栏：标题、加粗、斜体、下划线、删除线、有序/无序列表、引用、代码块、链接、插图 |
| 正文插图 | 点工具栏图片按钮上传；粘贴或拖入的 base64 图会自动转存成文件，不留在 HTML 里 |
| 封面上传 | 点击或拖拽上传，自动生成 1600px 大图 + 480px 缩略图（列表页只加载缩略图） |
| 置顶 | 发布设置里勾「置顶到首页」，或在列表页点「置顶」一键切换；前台头条与列表都优先展示 |

图片落地规则（`app/Support/ImageStore.php`）：

1. 文件只进 `storage/app/public/articles/年/月/`，不进 `public/`，靠 `storage:link` 对外暴露；
2. 文件名由服务端生成（ULID），不采信客户端原始文件名；
3. 用 ImageMagick 重新编码成 webp：`-auto-orient` 摆正、`-strip` 去掉 EXIF（含 GPS）、`-resize` 生成两档尺寸——这一步同时清掉寄生在图片注释里的脚本，防 polyglot 攻击；
4. 数据库只存相对路径（`articles/2026/12/xxx.webp`），换 OSS/S3 时业务代码不用改。

正文安全（`app/Support/HtmlSanitizer.php`）：富文本以 HTML 入库，入库前和输出前各过一遍白名单清洗——`script/style/iframe/svg/form` 等整段丢弃，`on*` 事件属性与 `style` 属性删除，`javascript:`/`data:` 协议链接删除，外链自动补 `rel="noopener noreferrer nofollow"`。

## 演示账号

| 角色 | 邮箱 | 密码 | 权限 |
| --- | --- | --- | --- |
| 超级管理员 | admin@news.test | admin123 | 全部，含删除文章、账号、角色 |
| 栏目编辑 | editor@news.test | editor123 | 发稿、改稿、审评论；不能删文章、不能进账号/栏目管理 |

## 相对旧版的改动

| 项 | 旧版 | 新版 |
| --- | --- | --- |
| 数据访问 | `mysqli_*` 拼接 SQL | Eloquent + 预处理绑定，`LikeSearch` 统一转义 `%` `_` |
| 密码 | `md5(明文 + 固定盐)` | bcrypt（`hashed` cast），不可逆 |
| XSS | 模板直接 echo | Blade 自动转义 + 富文本白名单清洗 |
| CSRF | 无 | 全部表单 `@csrf` |
| 权限 | 靠页面隐藏按钮 | `EnsureRole` 中间件 + 控制器动作双重校验 |
| 评论 | 直接公开 | 先审后发 + 频率限制 `throttle:8,1` |
| 输入校验 | 手工判断 | FormRequest 统一规则与中文错误文案 |
| 正文 | 纯文本 | 富文本编辑器 + 图文混排 |
| 图片 | 手填路径 | 真实上传、重编码、自动缩略图 |
| 置顶 | 无 | `is_pinned` + `pinned_at`，首页头条优先 |
| 测试 | 无 | 80 个用例 / 239 条断言 |

## 测试

```bash
php artisan test
```

覆盖：登录与会话、停用账号、角色越权、文章与栏目增删改、评论审核流程、SQL 注入与 XSS 防护、LIKE 通配符逃逸、批量赋值防护、图片上传（含 polyglot 脚本剥离）、富文本清洗白名单、置顶排序与一键切换。

## 更新记录

按时间倒序，每次合并进 master 的改动都记在这里。

### 2026-12-18 · 三期功能路线图：内容工作台 / 读者互动 / 运营配置（分支 `feature/roadmap-v2`）

一期 · 后台内容工作台
- 媒体库：`media` 表记录每张上传图的尺寸与体积，网格视图支持按文件名搜索、复制路径、删除（删文件不删文章）
- 标签管理：标签补 `slug`（`2026_12_19_000004` 迁移回填历史数据并加唯一索引），支持改名、删除、把 A 标签整体合并进 B
- 批量操作：文章列表多选后批量发布 / 转草稿 / 置顶 / 取消置顶 / 改栏目 / 移入回收站
- 定时发布：`published_at` 在未来时前台不可见，列表与详情页显示「定时发布」徽章，发稿页提供「立即 / 1 小时后 / 明早 9 点 / 7 天后」快捷按钮
- 草稿预览：`preview_token` 生成一次性预览链接，未登录也能看草稿，可随时重置
- 回收站：文章与评论软删除，可恢复或彻底删除；彻底删除才清理封面文件，文章进回收站时评论一并软删

二期 · 读者侧
- 楼中楼评论：`parent_id` 自关联，展示固定两层，回复的回复自动挂回顶层；后台可按条回复并以管理员身份直接发布
- 邮件通知：`app/Support/CommentNotifier.php` 回复后发信，发送失败只记日志不影响评论落库
- 标签页 / 作者页 / 专题页：`/tag/{slug}`、`/author/{id}`、`/collection/{slug}` 三个独立聚合页
- 正文体验：自动生成目录（≥1100px 显示为右侧粘性栏）、图片点击灯箱、顶部阅读进度条
- 暗色模式：`localStorage` 记忆，首屏内联脚本提前置位避免闪白，整套 CSS 变量做深色覆盖
- 搜索联想：`/api/suggest` 按标题模糊匹配、按阅读量取前 6 条，输入框下方下拉直达文章

三期 · 运营与配置
- 数据看板：近 14 天阅读趋势 SVG 折线图（`article_daily_views` 按天聚合），订阅数、待审评论、回收站数量
- UV 去重：同一访客 24 小时内重复打开同一篇只计一次（cookie + session 双重判断）
- 邮件订阅：页脚订阅框 → `subscribers` 表，带退订 token，关闭开关后接口直接 404
- 专题合集：`collections` + `article_collection`，可排序、可上下架，前台首页出专题条
- 首页模块配置：`settings` 表驱动站点名、全站公告、每页篇数、头条/热门/最新评论/标签云/订阅框开关
- 敏感词审核：`banned_words` 命中即标记 `is_flagged` 并强制进人工队列（不受「免审核」开关影响），后台按命中次数排序、可停用
- 测试 80 → 101 个用例、239 → 313 条断言；新增 `RoadmapFeaturesTest` 21 个用例覆盖上述功能

### 2026-12-18 · 后台现代化改造（P0 排版 → P1 结构 → P2 功能）

P0 排版硬伤
- 账号编辑从表格单元格挪进右侧抽屉（`<dialog class="drawer">`），新建账号走分组弹层，表格里只剩一个「编辑」按钮
- 角色页合并成「左侧列表 + 右侧能力矩阵」，一次只编辑一个角色，保存按钮变主色；表格去掉行内表单
- 表头 sticky、ID 列移除、暗色下写死的 `#fafbfc` 全部换成 CSS 变量

P1 信息结构与交互
- 账号列表：最后登录时间 + IP、启用/停用开关（一次点击即提交）、角色/状态 chips 筛选、按昵称/邮箱/最后登录排序
- 权限说明改为可勾选的能力矩阵，按「内容 / 结构 / 运营」分组，支持整组全选/清空
- 统一 `.form-grid` / `.field` 表单间距、`<x-empty>` 空态组件、表格窄屏横向滚动降级、批量操作条固定在视口底部

P2 功能补齐
- 账号邀请：管理员生成一次性设密链接（签名 24 小时），对方新开页面自助设密，设完强制旧会话下线
- 强制下线与停用：`force_logout_at` + `EnsureSessionFresh` 中间件，被踢的会话下次请求直接回登录页
- 细粒度权限：`permissions` / `permission_role` 两张表 + 17 个权限点，`perm:` 中间件替代粗粒度角色判断；内置角色新建时自动带默认权限，超管恒全量
- 操作审计：`audit_logs` 记录账号、角色、文章、设置等关键动作，后台可按动作筛选与关键词搜索
- ⌘K 全局搜索：`/admin/search` 一次返回文章 / 账号 / 标签三组结果，回车直达
- 提示统一为右下角 toast，长页面滚动后也能看到操作结果

- 测试 101 → 113 个用例、313 → 360 条断言；新增 `AdminRbacTest` 12 个用例覆盖越权拦截、停用踢线、强制下线、一次性设密、权限保存、审计与搜索

### 2026-12-18 · 富文本编辑器 / 图片上传 / 文章置顶（PR !2，合并提交 `82e1844`）

- 正文编辑器从纯 `textarea` 换成 Quill 2.0.3，静态文件放 `public/vendor/quill`，不依赖 CDN，断网可用
- 新增 `app/Support/ImageStore.php`：`getimagesize` 验真实类型 → ImageMagick 重编码 webp（摆正、去 EXIF）→ 生成 1600px 大图 + 480px 缩略图
- 新增 `app/Support/HtmlSanitizer.php`：富文本白名单清洗，入库前与输出前各过一遍
- 新增 `POST /admin/media` 上传接口，封面与正文插图共用，文件落 `storage/app/public/articles/年/月/`
- 新增 `is_pinned` / `pinned_at` 迁移与 `pinnedFirst()` 排序，首页头条与列表置顶优先，后台列表支持一键置顶/取消
- 正文输出改为 `rendered_content`：富文本走清洗，纯文本保留换行
- 中文标题 slug 兜底由固定 `article` 改为 `news-日期-随机串`
- 测试 62 → 80 个用例、177 → 239 条断言；新增图片上传、清洗器、置顶共 18 个用例

### 2026-12-13 · 过程式 PHP 迁移到 Laravel 13（PR !1，合并提交 `4f64062`）

- 原 `index.php` / `art.php` / `admin.php` / `login.php` 等扁平脚本整体重写为 Laravel 13 + Eloquent，路由 35 条
- 数据层：8 个迁移、6 个模型（Role/User/Category/Article/Tag/Comment）、Seeder 灌 2 账号 / 5 栏目 / 12 文章 / 25 标签 / 6 评论
- 安全：全部查询参数绑定、bcrypt 密码、CSRF、Blade 转义、`EnsureRole` 中间件、评论先审后发 + `throttle:8,1`
- 页面：前台首页/栏目/搜索/详情/关于，后台概览/文章/评论/栏目/账号/角色六个模块，手写 CSS 无构建步骤
- 测试：从 0 到 62 个用例 / 177 条断言

## 分支约定

主分支只有 `master`，功能分支合并在合并后即删除，不长期保留。

## 2026-12-18 · 前台体验升级（P0/P1/P2 全量）

审查前台后按优先级一次改完，测试从 113 条增到 119 条（380 断言）。

- P0 布局与信息正确性：文章没有小标题时不再留一列空目录（服务端判断 + `no-toc`）；暗色补齐页脚、主按钮、导航激活项与搜索框；无图文章不再显示灰底「NO IMAGE」，改为按栏目分色的插画位；关于页移除明文演示账号密码、更新技术栈与数据说明；404/403 恢复站点导航与页脚。
- P1 列表与搜索：分类页与搜索页不再复用首页「专题合集」条；分类页标题只出现一次，列表小标题改为「全部文章」；搜索页命中关键词高亮（先转义再包 `<mark>`，防 XSS）；无结果给空态卡片 + 热门标签 + 回首页；相关阅读补到 3 条并统一日期格式；侧栏抽成 `public/partials/sidebar.blade.php`，各页统一为「相关阅读 / 热门文章 / 最新评论 / 标签云或栏目导航」。
- P2 体验与 SEO：手机端导航改汉堡菜单（后台入口收起进菜单）；头条大图窄屏压到 16:10 且限制高度；文章加 A−/A+/分享工具条（字号记在 localStorage）；订阅成功提示就近显示在表单下方；列表图片淡入、分页 `prefetch`；补 canonical、og:*、twitter:card 与 NewsArticle JSON-LD。
- 测试：新增分类页无专题条、分类标题不重复、无小标题隐藏目录、SEO 标签、错误页导航、搜索高亮、关于页不泄露账号等用例。

## 2026-12-18 · Vite 构建管线（refactor/vite-pipeline）

把前端从「手写静态文件 + `?v=filemtime` 破缓存」换成 Laravel Vite 8 + Tailwind 4。

- 样式：`public/css/news.css`（1555 行）拆进 `resources/css/`，按 tokens / layout / admin / responsive / extras 五层，`app.css` 里的导入顺序就是原来的文件顺序，级联不变；Tailwind 只启用 theme 与 utilities 层，不开 preflight，避免 reset 打乱既有排版
- 脚本：前台 230 行内联脚本抽成 `resources/js/public.js`，后台 `public/js/admin.js` 迁到 `resources/js/admin.js`，`searchUrl`/`flash` 改由 `window.__ADMIN__` 注入；页面 HTML 少了 10KB 内联代码，脚本可被浏览器单独缓存
- 视图：前台、后台、登录、密码设置、错误页统一改用 `@vite([...])`，去掉手写版本号；主题初始化仍保留了一小段内联脚本，避免首屏闪白
- 修复：后台布局里重复出现的一份 ⌘K 弹层与 toast 容器（重复 id 导致命令面板定位到空节点）
- 构建：`npm ci && npm run build` → `public/build`（带内容 hash）；本地开发 `npm run dev`（5173，HMR），与 `php artisan serve` 并行
- 结果：CSS 50.1 KB / gzip 11.0 KB（原 52.1 KB / 11.8 KB），测试 119 passed / 380 assertions
