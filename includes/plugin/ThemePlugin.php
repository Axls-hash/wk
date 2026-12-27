<?php

if (!defined('IN_APP')) {
    http_response_code(403);
    exit;
}

/**
 * 模板插件：安装后挂到 /template 或 /user/template，供模板配置页扫描
 */
class TemplatePlugin
{

    public static function isTemplate($manifest)
    {
        if (!is_array($manifest)) {
            return false;
        }
        $cat = strtolower((string) ((isset($manifest['category']) ? $manifest['category'] : '')));
        if ($cat === 'template') {
            return true;
        }
        return !empty($manifest['template']) && is_array($manifest['template']);
    }

    public static function themeDir($pluginId)
    {
        $dir = PluginManager::pluginDir($pluginId) . '/theme';
        return is_dir($dir) ? $dir : '';
    }

    public static function tplMeta($manifest)
    {
        return (isset($manifest['template']) && is_array($manifest['template'])) ? $manifest['template'] : [];
    }

    public static function tplKey($manifest)
    {
        $meta = self::tplMeta($manifest);
        $key = '';
        if (isset($meta['key'])) {
            $key = (string)$meta['key'];
        } elseif (isset($manifest['id'])) {
            $key = (string)$manifest['id'];
        }
        if (!preg_match('/^[A-Za-z0-9_\-]{1,64}$/', $key)) {
            return '';
        }
        if (in_array(strtolower($key), array('default', 'cloud'), true)) {
            return '';
        }
        return $key;
    }

    /**
     * @return string[] home|user
     */
    public static function areas($manifest)
    {
        $meta = self::tplMeta($manifest);
        $area = strtolower((string) ((isset($meta['area']) ? $meta['area'] : 'home')));
        if ($area === 'both' || $area === 'all') {
            return ['home', 'user'];
        }
        if ($area === 'user') {
            return ['user'];
        }
        return ['home'];
    }

    /**
     * both | pc | mobile
     */
    public static function devices($manifest)
    {
        $meta = self::tplMeta($manifest);
        $d = strtolower((string) ((isset($meta['device']) ? $meta['device'] : 'both')));
        if ($d === '1' || $d === 'pc' || $d === 'desktop') {
            return 'pc';
        }
        if ($d === '2' || $d === 'mobile' || $d === 'phone') {
            return 'mobile';
        }
        return 'both';
    }

    public static function deploy($pluginId)
    {
        $manifest = PluginManager::readManifest($pluginId);
        if (!self::isTemplate($manifest)) {
            return ['code' => 1, 'msg' => 'ok'];
        }
        $theme = self::themeDir($pluginId);
        if ($theme === '') {
            return ['code' => -1, 'msg' => '模板插件缺少 theme 目录'];
        }
        $key = self::tplKey($manifest);
        if ($key === '') {
            return ['code' => -1, 'msg' => '模板标识非法或与内置模板冲突'];
        }
        $hasEntry = false;
        if (function_exists('resolveTemplateHomeEntry')) {
            $entry = resolveTemplateHomeEntry($theme);
            $hasEntry = is_file($entry);
        } else {
            $hasEntry = is_file($theme . '/index.php') || is_file($theme . '/index.html') || is_file($theme . '/dist/index.html');
        }
        if (!$hasEntry) {
            return ['code' => -1, 'msg' => 'theme 缺少入口：index.php / index.html / dist/index.html'];
        }
        self::syncConfJson($pluginId, $manifest, $theme, $key);
        file_put_contents($theme . '/.plugin-template', $pluginId);

        foreach (self::areas($manifest) as $kind) {
            $base = function_exists('templateBasePath') ? templateBasePath($kind) : self::fallbackBase($kind);
            if (!is_dir($base)) {
                @mkdir($base, 0755, true);
            }
            $dest = $base . '/' . $key;
            if (file_exists($dest) || is_link($dest)) {
                if (!self::ownedBy($dest, $pluginId, $theme)) {
                    return ['code' => -1, 'msg' => '模板目录已被占用：' . $key];
                }
                continue;
            }
            if (!self::linkOrCopy($theme, $dest, $pluginId)) {
                return ['code' => -1, 'msg' => '无法挂载模板到 ' . ($kind === 'user' ? '/user/template/' : '/template/') . $key];
            }
        }
        return ['code' => 1, 'msg' => 'ok'];
    }

    public static function undeploy($pluginId)
    {
        $manifest = PluginManager::readManifest($pluginId);
        $key = $manifest ? self::tplKey($manifest) : '';
        $theme = self::themeDir($pluginId);
        $keys = [];
        if ($key !== '') {
            $keys[$key] = true;
        }
        $pid = preg_replace('/[^A-Za-z0-9_\-]/', '', (string) $pluginId);
        if ($pid !== '') {
            $keys[$pid] = true;
        }
        foreach (['home', 'user'] as $kind) {
            $base = function_exists('templateBasePath') ? templateBasePath($kind) : self::fallbackBase($kind);
            if (!is_dir($base)) {
                continue;
            }
            $items = @scandir($base);
            if (!is_array($items)) {
                continue;
            }
            foreach ($items as $item) {
                if ($item === '.' || $item === '..') {
                    continue;
                }
                $dest = $base . '/' . $item;
                if (!is_dir($dest) && !is_link($dest)) {
                    continue;
                }
                if (!self::ownedBy($dest, $pluginId, $theme) && empty($keys[$item])) {
                    continue;
                }
                if (!self::ownedBy($dest, $pluginId, $theme)) {
                    continue;
                }
                $keys[$item] = true;
                if (is_link($dest)) {
                    @unlink($dest);
                } else {
                    self::removeCopiedDir($dest);
                }
            }
        }
        foreach (array_keys($keys) as $k) {
            if ($k !== '') {
                self::revertIfInUse($k);
            }
        }
        return ['code' => 1, 'msg' => 'ok'];
    }

    public static function resolveFolder($name, $kind = 'home')
    {
        $name = function_exists('sanitizeTemplateName') ? sanitizeTemplateName($name) : $name;
        foreach (PluginManager::scanLocal() as $m) {
            if (!self::isTemplate($m)) {
                continue;
            }
            if (self::tplKey($m) !== $name) {
                continue;
            }
            if (!in_array($kind, self::areas($m), true)) {
                continue;
            }
            $row = PluginManager::getInstalled($m['id']);
            if (!$row) {
                continue;
            }
            $theme = self::themeDir($m['id']);
            if ($theme !== '') {
                return $theme;
            }
        }
        return '';
    }

    /**
     * @param string $kind home|user
     * @return array
     */
    public static function listForAdmin($kind, $viewType)
    {
        $base = function_exists('templateBasePath') ? templateBasePath($kind) : self::fallbackBase($kind);
        $out = [];
        $seen = [];
        if (is_dir($base)) {
            $items = @scandir($base);
            if (is_array($items)) {
                foreach ($items as $item) {
                    if ($item === '.' || $item === '..') {
                        continue;
                    }
                    $path = $base . '/' . $item;
                    if (!is_dir($path)) {
                        continue;
                    }
                    $row = self::itemFromDir($path, $item, $kind, $viewType);
                    if ($row === null) {
                        continue;
                    }
                    $out[] = $row;
                    $seen[$row['key']] = true;
                }
            }
        }
        foreach (self::installedTemplateManifests() as $pack) {
            $m = $pack['manifest'];
            if (!in_array($kind, self::areas($m), true)) {
                continue;
            }
            $key = self::tplKey($m);
            if ($key === '' || !empty($seen[$key])) {
                continue;
            }
            $theme = self::themeDir($m['id']);
            if ($theme === '') {
                continue;
            }
            $row = self::itemFromDir($theme, $key, $kind, $viewType);
            if ($row === null) {
                continue;
            }
            $row['plugin_id'] = $m['id'];
            $row['source'] = 'plugin';
            $row['devices'] = self::devices($m);
            $out[] = $row;
            $seen[$key] = true;
        }
        if (function_exists('apply_filters')) {
            $filtered = apply_filters('template.list.filter', $out, ['kind' => $kind]);
            if (is_array($filtered)) {
                $out = $filtered;
            }
        }
        return $out;
    }

    private static function itemFromDir($path, $dirName, $kind, $viewType)
    {
        $confFile = $path . '/conf.json';
        $Res = [];
        if (is_file($confFile)) {
            $decoded = json_decode((string) @file_get_contents($confFile), true);
            if (is_array($decoded)) {
                $Res = $decoded;
            }
        }
        $pluginId = self::readOwner($path);
        if ($pluginId !== '' && class_exists('PluginManager')) {
            $m = PluginManager::readManifest($pluginId);
            if (is_array($m)) {
                $Res = self::mergeMeta($Res, $m, self::tplKey($m) ?: $dirName, $kind);
                $Res['plugin_id'] = $pluginId;
                $Res['source'] = 'plugin';
                $Res['devices'] = self::devices($m);
            }
        }
        if (empty($Res['name']) && empty($Res['key'])) {
            return null;
        }
        $tplKey = (string) ((isset($Res['key']) ? $Res['key'] : $dirName));
        if (!preg_match('/^[A-Za-z0-9_\-]{1,64}$/', $tplKey)) {
            return null;
        }
        $Res['key'] = $tplKey;
        if (empty($Res['docs'])) {
            if (isset($Res['content'])) {
                $Res['docs'] = (string)$Res['content'];
            } elseif (isset($Res['description'])) {
                $Res['docs'] = (string)$Res['description'];
            } else {
                $Res['docs'] = '';
            }
        }
        $Res['image'] = self::normalizeImage((isset($Res['image']) ? $Res['image'] : ''), $tplKey, $kind, $pluginId);
        $hasSet = is_file($path . '/set.php');
        $Res['has_config'] = $hasSet ? 1 : 0;
        $Res['path'] = $hasSet
            ? ('/admin/api.php?act=app&key=' . rawurlencode($tplKey) . '&viewType=' . rawurlencode($viewType))
            : '';
        return $Res;
    }

    private static function installedTemplateManifests()
    {
        $list = [];
        $installed = PluginManager::getInstalled();
        if (!is_array($installed)) {
            return $list;
        }
        foreach ($installed as $row) {
            $id = (string) ((isset($row['plugin_id']) ? $row['plugin_id'] : ''));
            if ($id === '') {
                continue;
            }
            $m = PluginManager::readManifest($id);
            if (!self::isTemplate($m)) {
                continue;
            }
            $list[] = ['row' => $row, 'manifest' => $m];
        }
        return $list;
    }

    private static function mergeMeta($conf, $manifest, $key, $kind)
    {
        $meta = self::tplMeta($manifest);
        if (empty($conf['name'])) {
            $conf['name'] = (string) ((isset($manifest['name']) ? $manifest['name'] : $key));
        }
        if (empty($conf['version'])) {
            $conf['version'] = (string) ((isset($manifest['version']) ? $manifest['version'] : ''));
        }
        if (empty($conf['author'])) {
            $conf['author'] = (string) ((isset($manifest['author']) ? $manifest['author'] : ''));
        }
        if (empty($conf['docs'])) {
            if (isset($meta['docs'])) {
                $conf['docs'] = (string)$meta['docs'];
            } elseif (isset($manifest['description'])) {
                $conf['docs'] = (string)$manifest['description'];
            } else {
                $conf['docs'] = '';
            }
        }
        if (empty($conf['key'])) {
            $conf['key'] = $key;
        }
        if (!isset($conf['type'])) {
            $dev = self::devices($manifest);
            $conf['type'] = $dev === 'pc' ? 1 : ($dev === 'mobile' ? 2 : 3);
        }
        if (empty($conf['image'])) {
            $img = (string) ((isset($meta['image']) ? $meta['image'] : 'index.png'));
            $conf['image'] = self::normalizeImage($img, $key, $kind, (isset($manifest['id']) ? $manifest['id'] : ''));
        }
        return $conf;
    }

    private static function syncConfJson($pluginId, $manifest, $theme, $key)
    {
        $file = $theme . '/conf.json';
        $cur = [];
        if (is_file($file)) {
            $decoded = json_decode((string) @file_get_contents($file), true);
            if (is_array($decoded)) {
                $cur = $decoded;
            }
        }
        $merged = self::mergeMeta($cur, $manifest, $key, self::areas($manifest)[0]);
        $merged['key'] = $key;
        file_put_contents($file, json_encode($merged, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT));
    }

    private static function normalizeImage($image, $key, $kind, $pluginId)
    {
        $image = trim((string) $image);
        if ($image === '') {
            if ($pluginId !== '' && is_file(PluginManager::pluginDir($pluginId) . '/theme/index.png')) {
                return '/plugins/' . rawurlencode($pluginId) . '/theme/index.png';
            }
            $prefix = $kind === 'user' ? '/user/template/' : '/template/';
            return $prefix . $key . '/index.png';
        }
        if (preg_match('#^(https?:)?//#i', $image) || $image[0] === '/') {
            return $image;
        }
        if ($pluginId !== '') {
            return '/plugins/' . rawurlencode($pluginId) . '/theme/' . ltrim($image, '/');
        }
        $prefix = $kind === 'user' ? '/user/template/' : '/template/';
        return $prefix . $key . '/' . ltrim($image, '/');
    }

    private static function ownedBy($dest, $pluginId, $theme)
    {
        if (is_link($dest)) {
            $real = realpath($dest);
            $themeReal = $theme !== '' ? realpath($theme) : false;
            return $real !== false && $themeReal !== false && $real === $themeReal;
        }
        $owner = self::readOwner($dest);
        return $owner !== '' && $owner === $pluginId;
    }

    private static function readOwner($dir)
    {
        $f = rtrim($dir, '/\\') . '/.plugin-template';
        if (!is_file($f)) {
            return '';
        }
        return trim((string) @file_get_contents($f));
    }

    private static function linkOrCopy($src, $dest, $pluginId)
    {
        if (@symlink($src, $dest)) {
            return true;
        }
        if (!self::copyDir($src, $dest)) {
            return false;
        }
        file_put_contents($dest . '/.plugin-template', $pluginId);
        return true;
    }

    private static function copyDir($src, $dest)
    {
        if (!is_dir($src)) {
            return false;
        }
        if (!is_dir($dest) && !@mkdir($dest, 0755, true)) {
            return false;
        }
        $items = @scandir($src);
        if (!is_array($items)) {
            return false;
        }
        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $from = $src . '/' . $item;
            $to = $dest . '/' . $item;
            if (is_dir($from)) {
                if (!self::copyDir($from, $to)) {
                    return false;
                }
            } else {
                if (!@copy($from, $to)) {
                    return false;
                }
            }
        }
        return true;
    }

    private static function removeCopiedDir($dir)
    {
        if (!is_dir($dir)) {
            return;
        }
        $items = @scandir($dir);
        if (!is_array($items)) {
            return;
        }
        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $path = $dir . '/' . $item;
            if (is_dir($path) && !is_link($path)) {
                self::removeCopiedDir($path);
            } else {
                @unlink($path);
            }
        }
        @rmdir($dir);
    }

    private static function revertIfInUse($key)
    {
        global $DB, $conf, $dbconfig;
        if (!$DB) {
            return;
        }
        $fields = ['view', 'pc_view', 'us_view', 'us_pc_view', 'fz_view', 'fz_pc_view', 'fz_us_view', 'fz_us_pc_view'];
        $changed = false;
        foreach ($fields as $k) {
            $cur = '';
            if (is_array($conf) && isset($conf[$k])) {
                $cur = (string) $conf[$k];
            }
            if ($cur !== $key) {
                continue;
            }
            try {
                $DB->update('config', ['V' => 'default'], ['K' => $k]);
            } catch (\Throwable $e) {
                continue;
            }
            if (is_array($conf)) {
                $conf[$k] = 'default';
            }
            if (function_exists('setConf')) {
                setConf($k, 'default');
            }
            $changed = true;
        }
        if ($changed && isset($dbconfig['redis_code']) && (int) $dbconfig['redis_code'] === 1 && function_exists('Redis') && function_exists('xuliehua')) {
            try {
                $all = [];
                $Res = $DB->select('config', '*');
                foreach ($Res as $row) {
                    $all[$row['K']] = $row['V'];
                }
                Redis()->set(md5($dbconfig['zhuzhan']), xuliehua($all));
            } catch (\Throwable $e) {
            }
        }
    }

    private static function fallbackBase($kind)
    {
        $root = rtrim((string) ((isset($_SERVER['DOCUMENT_ROOT']) ? $_SERVER['DOCUMENT_ROOT'] : '')), '/\\');
        return $root . ($kind === 'user' ? '/user/template' : '/template');
    }
}
