# 本地测试脚本

Windows PowerShell、macOS 和 Linux 使用同一套命令。需要 PHP 8.5 和 `pdo_sqlite` 扩展。首次运行会安装项目依赖。如果系统中没有 Composer，脚本会联网下载并校验官方安装器，再把 Composer 安装到本项目的 `util-scripts/.composer-cache`，无需修改系统 PATH。

## 平台入口

在项目根目录运行。Windows 也可以在资源管理器中双击 `start-server.cmd` 或 `run-tests.cmd`。

| 平台 | 启动服务器 | 运行测试 |
| --- | --- | --- |
| Windows | `util-scripts\start-server.cmd` | `util-scripts\run-tests.cmd` |
| macOS / Linux | `sh util-scripts/start-server.sh` | `sh util-scripts/run-tests.sh` |

启动脚本可接收端口号，例如 `sh util-scripts/start-server.sh 8080`。测试脚本可接收 Artisan 测试参数，例如 `util-scripts\run-tests.cmd --filter=ReviewWebWorkflowTest`。

## 一键启动测试服务器

在项目目录运行：

```sh
php util-scripts/dev.php
```

浏览器打开 http://127.0.0.1:8000，按 Ctrl+C 停止。指定端口的示例：

```sh
php util-scripts/dev.php serve 8080
```

脚本使用独立的 `.env.util-test` 和 `database/util-test.sqlite`。首次运行自动建库并执行迁移，后续运行保留该数据库。每次启动时，终端会列出管理员和评审员的登录邮箱与密码。用对应邮箱登录即可测试该角色。使用同一测试环境重启时，密码保持有效。

如需另外创建账号，可在网页“用户与授权”中填写邮箱和初始密码。为已有账户生成 API 令牌或更改网页密码，可在另一个终端使用同一环境：

```sh
php artisan clyra:account admin@example.test --env=util-test
php artisan clyra:web-password admin@example.test --env=util-test
php artisan clyra:account reviewer@example.test --env=util-test
php artisan clyra:web-password reviewer@example.test --env=util-test
```

## 运行自动化测试

```sh
php util-scripts/dev.php test
php util-scripts/dev.php test --filter=ReviewWebWorkflowTest
```

自动化测试使用 SQLite 内存数据库。

### 体验首次初始化

运行 `sh util-scripts/start-server.sh --wizard`，Windows 使用 `util-scripts\start-server.cmd --wizard`。终端会在尚未初始化时显示一次性凭据。向导使用独立的 `database/util-wizard.sqlite` 数据库和会话 Cookie，重启保留安装状态。两种测试数据库及其 SQLite 日志、测试环境文件、会话、上传材料和缓存均由 Git 忽略。
