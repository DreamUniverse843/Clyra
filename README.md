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
php artisan clyra:setup-token
php artisan serve
```

打开 http://127.0.0.1:8000 并完成初始化。网页工作台支持单位、赛事、用户管理管理，评审员在“我的任务”中下载匿名材料和提交分项成绩。

需要 JSON API 时，在服务器运行 `php artisan clyra:account 用户邮箱` 为指定账号生成或轮换令牌，使用请求头 `Authorization: Bearer <token>`。单独添加单位角色可指定 `--role=SCORE --scope=赛事参与关系ID`。运行 `php artisan clyra:web-password 用户邮箱` 可单独设置网页密码。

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

## 初始化与角色委托

正式部署时先配置 Laravel 环境、应用密钥与数据库，执行 `php artisan migrate --force`，再运行 `php artisan clyra:setup-token`。首次访问站点按向导输入凭据、系统名称、时区和首位管理员。初始化完成后向导关闭。已有旧版管理员的库在迁移时自动进入已安装状态。

系统管理员在工作台创建单位和赛事，将单位以参赛方或评审方身份加入赛事，再授予对应角色。系统角色 `ALL` 全局有效，`SCORE_ADMIN`、`SCORE` 和 `SCHOOL_ADMIN` 的新网页授权按单位和赛事生效。评审单位管理员可以向本单位评审员委托评分；撤销管理员授权时，一并撤销经该授权派生的评分授权。已有独立授权继续有效。

参赛单位从单位工作区登记作品、上传材料。系统管理员生成任务后从“评审调度”指定承办单位，由评审单位分派给本单位评审员。旧库中的作品、任务与评审员可在系统管理页逐项确认归属。旧任务上的有效分派在归属确认前继续使用。成绩更正需填写原因，可在作品详情查看更正前后的分项和操作者。

单位工作区的 JSON API 使用同一套授权。通过 `GET /api/units/{scope}` 获取当前工作区，scope 为赛事参与关系 ID。登记作品、上传材料、分派任务与授权操作见 `routes/workspaces.php`。请求使用 Bearer token 和 `Accept: application/json`。

## 生成登录密码

首次初始化时可使用随机生成的管理员密码。单个开户时将初始密码留空即可生成 16 位密码，创建成功页显示一次。系统管理员可以在“用户管理”下载 UTF-8 CSV 模板，填写 `email,name`，选择本批次的角色、赛事单位和密码长度，再下载结果。只填写邮箱时可使用单列 `email`。随机密码含大小写字母与数字，批量生成支持 12 至 32 位。

重复开户会保留已有密码。需要更换旧密码时，使用单独的“重置已有账户的密码”表单。名单中出现重复邮箱、格式错误或重置对象不存在时整批回滚。下载结果含明文密码，请按账户分别交付；服务端仅保存密码散列。

后台界面使用本地提供的 AdminLTE 3.2 和 Bootstrap 4 组件。用户管理支持按 UID、姓名或邮箱定位账户，并可切换表格或卡片。停用账户会阻止网页登录和 API 访问，原有授权记录保留。批量密码结果 CSV 的末列为 UID。
