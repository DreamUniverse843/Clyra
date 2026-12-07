# Clyra

Clyra 是一个基于 Laravel 13 的盲审原型。提供中文 Blade 网页和 JSON API。

## 本地运行

需要 PHP 8.5、Composer 以及 SQLite 或 PostgreSQL 的 PDO 扩展。默认使用 SQLite。Windows 上可以在 PowerShell 执行：

```powershell
composer install
Copy-Item .env.example .env
New-Item -ItemType File database/database.sqlite
php artisan key:generate
php artisan migrate
php artisan clyra:account admin@example.test --role=admin
php artisan clyra:account reviewer1@example.test
php artisan clyra:account reviewer2@example.test
php artisan serve
```

账号命令会输出一次性显示的 API 令牌。调用时使用请求头 `Authorization: Bearer <token>`。重复运行账号命令会轮换令牌。管理员管理所有比赛，评审员只能读取和提交自己的当前任务。

## 网页操作

创建账号后，为需要访问网页的账号设置密码。密码通过终端提示输入，原 API 令牌继续有效。

```powershell
php artisan clyra:web-password admin@example.test
php artisan clyra:web-password reviewer1@example.test
php artisan clyra:web-password reviewer2@example.test
```

打开 http://127.0.0.1:8000 登录。管理员进入竞赛管理，评审员进入「我的评审」。管理端支持登记作品、上传文件版本、预览和生成子任务、分配与改派、查看评分进度。评审端可下载已分配的匿名文件并提交分项评分。静态样式和评分维度编辑脚本直接由 Laravel 的 public 目录提供。

## 评审流程

以下路径以 `/api` 开头。除作品文件上传外，请求体使用 JSON。

| 请求 | 说明 |
|---|---|
| POST /competitions | 提交 `name`、`required_tasks` 和评分维度 `rubric`，如 `[{"key":"content","label":"内容","max":60},{"key":"form","label":"形式","max":40}]`。 |
| PATCH /competitions/{id}/task-count | 用 `required_tasks` 更新应评分数。减少数量会影响已有子任务时，接口返回 409。 |
| POST /competitions/{id}/entries | 提交作品 `code` 和内部登记 `title`，获取永久作品 ID。 |
| POST /entries/{id}/materials | 用 multipart 字段 `material` 上传已检查和匿名化的评审文件。每次上传创建独立版本。 |
| POST /competitions/{id}/tasks | 提交 `{"preview":true}` 查看待生成数量，提交空对象生成。只为有可用文件的作品补齐子任务。 |
| GET /entries/{id}/review-status | 查看子任务 ID、完成数量、分数均值和历史分配。 |
| POST /tasks/{id}/assignments | 提交 `reviewer_id`、`material_id`、`batch` 发放任务。改派时另外提交 `replaces_assignment_id` 和 `replacement_reason`。 |
| GET /assignments | 评审员查看自己的任务和评分规则。 |
| GET /assignments/{id}/material | 下载任务绑定的文件版本，下载名统一为 `material` 加扩展名。 |
| PUT /assignments/{id}/score | 提交 `{"dimensions":{"content":48,"form":32}}`。分项齐全后计入一个子任务，重发同一评分时返回已有记录。 |
| PATCH /entries/{id}/code | 用 `code` 更改业务编号，之前用过的编号仍占用。 |

同一作品的当前子任务由不同评审员承担。改派复用子任务，历史分配及旧评分仍可查。系统在有效评分数达到应评分数时返回均值。盲审文件由管理员上传前核对，文件内容和内嵌属性的匿名化、视频解码检测、历史成绩导入与导出属于后续工作。

## 验证

```powershell
php artisan test
```

Windows、macOS 和 Linux 的一键启动和测试命令见 [util-scripts](util-scripts/README.md)。
