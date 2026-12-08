# webframe

[English](README.md) | **简体中文**

一个零依赖的微型 PHP 框架，适合构建小型、会话驱动的 Web 应用——文字游戏、MUD、内部工具、教学项目，或任何符合"单入口、多页面"模型的东西。

不用 Composer，没有构建步骤，放到任何 PHP 主机上就能跑。

## 特性

- **单入口**——所有请求经过 `index.php`，模块不自建 `<html>` 外壳，全站页面骨架只有一份。
- **命令混淆路由**——页面命令以编码后的 `cmd` 参数在 URL 中传递（`?cmd=...`），查询串不可直读。这是混淆而非加密——URL 里永远不要放机密。
- **声明式路由表**——`routes.php` 一行注册一个页面，带 `auth` / `guest` 标记，加页面永远不用改内核。
- **会话守卫**——服务端会话 + 空闲超时 + session 绑定 sid（别人拿到你的链接也串不了号）+ flash 一次性消息。
- **自带账号系统**——注册 / 登录 / 退出 / 修改密码，密码用 `password_hash()` 存储。
- **MySQL 或 SQLite**——改一个配置键即可切换。SQLite 开箱即用零配置；MySQL 模式下 PHP 与数据库时区双向钉死，`DATETIME` 永不漂移。
- **可选 Redis 缓存**——手写 RESP2 客户端（fsockopen 实现），不需要 phpredis 扩展。失败静默降级：Redis 挂了应用照跑数据库路径。
- **GD 图片工具**——把任意上传图片压进字节预算内的 JPEG，带解码炸弹防护。
- **前置钩子**——注册在鉴权之后、渲染之前运行的回调（维护模式、限流、审计日志……）。

## 环境要求

- PHP >= 8.1，启用 `pdo_sqlite`（默认）或 `pdo_mysql`
- 可选：MySQL 5.7+/8.x、Redis、GD 扩展

## 快速上手

```bash
git clone https://github.com/8ttg7ywghs-lgtm/webframe.git
cd webframe
php install.php          # 建表（默认 SQLite）
php -S 127.0.0.1:8000    # 或把 Apache/Nginx 站点根指向本目录
```

打开 `http://127.0.0.1:8000/`，注册账号并登录。记事本（Notes）示例演示了完整的增删查流程。

### 切换到 MySQL

编辑 `config.php`：

```php
'db' => [
    'driver'   => 'mysql',
    'host'     => '127.0.0.1',
    'dbname'   => 'webframe',
    'username' => 'root',
    'password' => '你的密码',
    'charset'  => 'utf8mb4',
],
```

先建库，再执行一次 `php install.php`。

> 上线前必做：修改 `config.php` 中的 `encode_key`，删除或保护 `install.php`。

## 两步加一个页面

1. 创建 `modules/hello.php`：

```php
<?php
page_title('你好');
?>
<h1>你好，<?= e($user['username']) ?></h1>
<p><a href="<?= url('home') ?>">返回首页</a></p>
```

2. 在 `routes.php` 注册：

```php
'hello' => ['module' => 'hello.php'],                    // 默认需登录
'terms' => ['module' => 'terms.php', 'auth' => false],   // 公开页
```

完成。任何模块内可用的变量与助手函数：

| 变量 / 助手 | 说明 |
|---|---|
| `$dblj` | PDO 连接（请一律使用预处理语句） |
| `$user` | 当前会话行：`uid`、`username`、`last_active` |
| `$sid` | 当前会话标识 |
| `$params` | 解码后的命令参数 |
| `url($cmd, $params)` | 生成编码链接，自动附带 `sid` |
| `redirect($url)` | 跳转并终止请求 |
| `flash($msg)` / `flash()` | 写入 / 读取一次性消息 |
| `e($str)` | HTML 转义简写 |
| `page_title($t)` | 设置本页 `<title>` |

## 架构

```
index.php            单入口：解码 cmd -> 会话守卫 -> 查路由 -> 统一页面壳
bootstrap.php        加载配置、数据库、助手、路由表
routes.php           声明式 cmd => 模块映射（auth / guest 标记）
config.php           应用、数据库（sqlite|mysql）、redis、会话、混淆密钥
lib/
  encode.php         URL 命令混淆（带密钥）
  db.php             PDO 工厂：MySQL 时区钉死 / SQLite WAL
  auth.php           账号 + 服务端会话
  helpers.php        url / redirect / flash / e / page_title
  redis_client.php   可选 RESP2 客户端，失败静默降级
  imgutil.php        GD JPEG 压缩（字节预算内）
modules/             你的页面：login、register、home、profile、notes、about……
schema/              schema.sqlite.sql / schema.mysql.sql
install.php          幂等建表脚本（CLI 或网页均可）
css/base.css         极简移动端友好样式
footer.php           公共页脚（时钟）
```

请求生命周期：

1. `index.php` 从查询串解码 `cmd`。
2. session 绑定的 `sid` 优先于 URL 中的 `sid`（防串号）；空闲超时的会话被清除。
3. `routes.php` 决定目标模块及是否要求登录。
4. 前置钩子依次运行，钩子可接管请求（跳转/终止）。
5. 模块渲染进缓冲区，再由唯一的 HTML 外壳包裹输出——因此模块里设置的 `page_title()` 仍能进入 `<title>`。

## 安全须知

- 密码使用 `password_hash()` 存储、`password_verify()` 校验。
- 框架内全部 SQL 走预处理语句，你的模块也请保持。
- `cmd` 编码是**混淆**不是加密。身份鉴权由服务端会话守卫强制执行——永远不要信任 URL 参数做身份判断。
- 所有输出用 `e()` 转义，自带模块均已如此。
- 生产环境前修改 `encode_key` 并移除 `install.php`。

## 许可证

[MIT](LICENSE)
