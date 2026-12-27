# 精简网课系统 6.5.7（wk）

PHP 7.4 + MySQL 的网课销售系统，已改成单容器（Nginx + PHP-FPM + MariaDB），可直接部署到 orkestr。

## 部署

orkestr 建项目时仓库选这个仓库，端口填 `80`，环境变量（可选，不填用默认值）：

| 变量 | 默认 | 说明 |
| --- | --- | --- |
| `DB_NAME` | `sky` | 数据库名 |
| `DB_USER` | `sky` | 数据库用户 |
| `DB_PASSWORD` | `sky123456` | 数据库密码 |

首次部署后打开 `https://<你的slug>.orkestr.run/install/`：

- 数据库主机：`127.0.0.1`
- 库名 / 用户 / 密码：上面的环境变量
- 端口：`3306`
- 授权密钥：购买该系统时的原授权密钥 + 云节点

## 注意

- orkestr 容器文件系统在每次部署后重置，SQLite/容器内 MariaDB 的数据会在重新部署时丢失；
  此配置只适合当演示/试用，正式运营请改用带数据卷的服务器。
- 后台「监控/发货」是长连接，orkestr 免费套餐空闲会休眠。
- `global.php`、`app/bootstrap.php`、`install/api.php` 为加密核心，不要修改。
