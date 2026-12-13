# 新闻信息管理系统（Laravel 重构版）

原项目是 2021 年前后的过程式 PHP + MySQL 练习项目（`news-information-management-system`）。
这一版按现代框架重写，业务范围保持一致：栏目 → 文章 → 标签 → 评论 → 后台账号。

## 技术栈

- Laravel 13 + Eloquent，全部查询走参数绑定
- SQLite（零依赖，方便本地跑；换 MySQL 只需改 `.env`）
- Blade + 手写 CSS（无 npm 构建步骤）
- PHPUnit 12

## 运行

```bash
cp .env.example .env        # 已有 .env 可跳过
php artisan key:generate
touch database/database.sqlite
php artisan migrate:fresh --seed
php artisan serve --host=127.0.0.1 --port=8903
```

访问 http://127.0.0.1:8903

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
| XSS | 模板直接 echo | Blade 自动转义，正文只保留换行 |
| CSRF | 无 | 全部表单 `@csrf` |
| 权限 | 靠页面隐藏按钮 | `EnsureRole` 中间件 + 控制器动作双重校验 |
| 评论 | 直接公开 | 先审后发 + 频率限制 `throttle:8,1` |
| 输入校验 | 手工判断 | FormRequest 统一规则与中文错误文案 |
| 测试 | 无 | 62 个用例 / 177 条断言 |

## 测试

```bash
php artisan test
```

覆盖：登录与会话、停用账号、角色越权、文章与栏目增删改、评论审核流程、SQL 注入与 XSS 防护、LIKE 通配符逃逸、批量赋值防护。
