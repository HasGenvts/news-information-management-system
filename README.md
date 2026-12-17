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
