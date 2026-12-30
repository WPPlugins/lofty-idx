<?php

namespace LoftyIDX\includes\common;

defined('ABSPATH') || exit;

/**
 * 插件升级后保留旧版本的前端 chunk（设置页开关，默认关闭）。
 *
 * 背景（AM-634319）：chunk 文件名带内容哈希，WordPress 升级插件会整个替换插件目录，
 * 上一版的 chunk 随之消失。仍在引用旧版本的页面缓存、浏览器缓存、爬虫再去请求
 * 这些文件拿到的就是 404，房源搜索直接不可用。
 *
 * 做法：
 *  1. 升级开始、旧目录被删之前（upgrader_pre_install），把 assets 里带哈希的文件
 *     复制到插件目录之外（主站 uploads 下）；
 *  2. 新版本装好后（check_upgrade），把其中「新版本不存在」的文件复制回 assets；
 *  3. 还原完立刻删掉这份副本，平时不占空间；下次升级重新从插件目录复制。
 *     上次还原回去的旧文件届时还在 assets 里，会跟着一起被复制出来；
 *  4. 清单记录每个旧文件的退役时间，超过保留期的不再还原。清单是唯一跨升级
 *     保存的东西，没有旧文件在保留期内时连清单一起删掉。
 *
 * 已知限制：
 *  - 第 1 步靠 WordPress 的升级钩子，只对后台升级 / 自动更新 / WP-CLI 有效；
 *    FTP 覆盖、git 部署、rsync 不会触发，那次升级的旧文件保不住。
 *  - 第 1 步跑在「旧版本代码」的进程里，所以带上本功能的那个版本被装上之后，
 *    要到再下一次升级才第一次生效。
 *
 * 多站点下插件目录全网共享，副本和清单也只有一份，放在主站的 uploads 下。
 */
class LoftyIDXAssetBackup
{
    /** lofty_idx_settings 里的开关键名 */
    const SETTING_KEY = 'lofty_idx_keep_old_assets';

    /**
     * 多站点：开启了开关的子站 ID 列表（network option）。
     * 升级跑在网络后台，读到的是主站的设置，读不到各子站自己的开关，所以另存一份全网可见的。
     */
    const NETWORK_SITES_OPTION = 'lofty_idx_keep_old_assets_sites';

    /**
     * 旧文件退役后保留天数的兜底值。实际值取 .env 的 LOFTY_OLD_ASSETS_RETENTION_DAYS
     * （lofty-idx.php 里定义成同名常量，默认 30）。
     */
    const DEFAULT_RETENTION_DAYS = 30;

    /**
     * 只处理 assets 根目录下文件名带 8 位内容哈希的文件（js / css / 图片）。
     * 不带哈希的入口文件每个版本同名，新版本会直接覆盖，不需要保留。
     */
    const HASHED_FILE_PATTERN = '/\.[A-Za-z0-9_-]{8}\.[A-Za-z0-9]+$/';

    /**
     * 是否开启。多站点下任意子站开启即生效；
     * 托管方可用 lofty_idx_keep_old_assets 这个 filter 统一开启或关闭。
     */
    public static function isEnabled()
    {
        $settings = get_option('lofty_idx_settings', []);
        $enabled = is_array($settings) && ($settings[self::SETTING_KEY] ?? '0') === '1';
        if (!$enabled && is_multisite()) {
            $enabled = !empty(get_site_option(self::NETWORK_SITES_OPTION, []));
        }
        return (bool) apply_filters('lofty_idx_keep_old_assets', $enabled);
    }

    /**
     * 多站点：保存设置时把当前子站加入 / 移出全网名单。单站点不需要。
     *
     * @param bool $enabled 当前子站开关的新值
     */
    public static function rememberSite($enabled)
    {
        if (!is_multisite()) {
            return;
        }
        $sites = array_map('intval', (array) get_site_option(self::NETWORK_SITES_OPTION, []));
        $id = get_current_blog_id();
        $sites = array_values(array_diff($sites, [$id]));
        if ($enabled) {
            $sites[] = $id;
        }
        update_site_option(self::NETWORK_SITES_OPTION, $sites);
    }

    /**
     * upgrader_pre_install：WordPress 删除旧插件目录之前。只处理本插件的升级。
     * 任何情况下都原样返回 $response，备份失败不能拦住升级。
     *
     * @param bool|\WP_Error $response
     * @param array $hook_extra
     * @return bool|\WP_Error
     */
    public static function onPreInstall($response, $hook_extra)
    {
        try {
            if (!is_wp_error($response)
                && is_array($hook_extra)
                && ($hook_extra['plugin'] ?? '') === plugin_basename(LOFTY_IDX_FILE)) {
                self::backup();
            }
        } catch (\Throwable $e) {
            error_log('[lofty-idx] asset backup failed: ' . $e->getMessage());
        }
        return $response;
    }

    /**
     * 把 assets 里带哈希的文件复制到副本目录（先清空上一次没用掉的副本）。
     *
     * @return bool 是否完成备份
     */
    public static function backup()
    {
        if (LOFTY_IS_DEV || !self::isEnabled()) {
            return false;
        }
        $assets = self::assetsDir();
        $files = self::filesDir();
        if (!is_dir($assets) || !wp_mkdir_p($files)) {
            error_log('[lofty-idx] asset backup skipped: cannot create ' . $files);
            return false;
        }
        // 上次升级失败 / 被回滚时会留下没用掉的副本，以这一次的为准
        self::emptyDir($files);

        foreach (self::listHashedFiles($assets) as $name) {
            if (!@copy($assets . '/' . $name, $files . '/' . $name)) {
                error_log('[lofty-idx] asset backup: cannot copy ' . $name . ' into ' . $files);
                self::emptyDir($files);
                @rmdir($files);
                return false;
            }
        }
        return true;
    }

    /**
     * 新版本装好后：把副本里新版本没有的文件复制回 assets，然后删掉副本。
     *
     * 不看当前站点的开关 —— 有没有待还原的副本，在升级那一刻已经决定了。
     * 多站点下升级后各子站会并发进来，用文件锁保证只有一个请求干活。
     *
     * @return bool 是否执行了还原
     */
    public static function restore()
    {
        $files = self::filesDir();
        if (!is_dir($files)) {
            return false;
        }
        $lock = @fopen(self::backupDir() . '/.lock', 'c');
        if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) {
            if ($lock) {
                fclose($lock);
            }
            return false;
        }

        try {
            if (!is_dir($files)) {
                return false;   // 等锁期间已被别的请求处理完
            }
            $assets = self::assetsDir();
            $retired = self::readManifest();
            $current = array_flip(self::listHashedFiles($assets));
            $now = time();
            $ttl = self::retentionSeconds();
            $next = [];

            foreach (self::listHashedFiles($files) as $name) {
                if (isset($current[$name])) {
                    continue;   // 新版本里还有，不算旧文件
                }
                // 退役时间从文件「第一次被新版本替换掉」算起，不是文件创建时间：
                // 一个文件可能连续多个版本没变，今天才被替换，就该从今天起再保留一个保留期。
                $retiredAt = isset($retired[$name]) ? (int) $retired[$name] : $now;
                if ($now - $retiredAt >= $ttl) {
                    continue;
                }
                if (@copy($files . '/' . $name, $assets . '/' . $name)) {
                    $next[$name] = $retiredAt;
                } else {
                    error_log('[lofty-idx] asset backup: cannot restore ' . $name . ' into ' . $assets);
                }
            }

            self::emptyDir($files);
            @rmdir($files);
            self::writeManifest($next);
            return true;
        } catch (\Throwable $e) {
            error_log('[lofty-idx] asset restore failed: ' . $e->getMessage());
            return false;
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
            self::removeEmptyDirs();
        }
    }

    /**
     * 开关打开时，当前环境是否有条件工作。给设置页用。
     *
     * @return string|null 问题描述；没有问题返回 null
     */
    public static function problem()
    {
        $dir = self::backupDir();
        $existed = is_dir($dir);
        $writable = wp_mkdir_p($dir) && wp_is_writable($dir);
        if (!$existed) {
            self::removeEmptyDirs();   // 只是探测，不留下空目录
        }
        if (!$writable) {
            return 'The backup folder is not writable: ' . $dir;
        }
        if (!wp_is_writable(self::assetsDir())) {
            return 'The plugin assets folder is not writable, so previous files cannot be restored after an update: ' . self::assetsDir();
        }
        return null;
    }

    /** 删除副本、清单和全网名单。插件被删除时调用（uninstall.php）。 */
    public static function purge()
    {
        $files = self::filesDir();
        if (is_dir($files)) {
            self::emptyDir($files);
            @rmdir($files);
        }
        @unlink(self::manifestPath());
        self::removeEmptyDirs();
        if (is_multisite()) {
            delete_site_option(self::NETWORK_SITES_OPTION);
        }
    }

    public static function retentionSeconds()
    {
        $days = defined('LOFTY_OLD_ASSETS_RETENTION_DAYS') ? (int) LOFTY_OLD_ASSETS_RETENTION_DAYS : self::DEFAULT_RETENTION_DAYS;
        // .env 在插件目录里，升级时会被新版本的覆盖，站点自己改的值留不住；
        // 需要长期自定义的站点用这个 filter。
        $days = (int) apply_filters('lofty_idx_old_assets_retention_days', $days);
        return max(1, $days) * DAY_IN_SECONDS;
    }

    /**
     * 副本根目录：<主站 uploads>/lofty-idx/asset-backup。
     * 不放插件目录（升级时整个被删），也不放 wp-content/cache（经常被整体清空）。
     */
    public static function backupDir()
    {
        if (is_multisite()) {
            // 子站的 uploads 是 uploads/sites/<id>，这里固定取主站的，全网共用一份
            switch_to_blog(get_main_site_id());
            $upload = wp_upload_dir(null, false);
            restore_current_blog();
        } else {
            $upload = wp_upload_dir(null, false);
        }
        return wp_normalize_path(untrailingslashit($upload['basedir']) . '/lofty-idx/asset-backup');
    }

    private static function filesDir()
    {
        return self::backupDir() . '/files';
    }

    private static function manifestPath()
    {
        return self::backupDir() . '/manifest.json';
    }

    private static function assetsDir()
    {
        return wp_normalize_path(untrailingslashit(LOFTY_IDX_PATH) . '/assets');
    }

    /**
     * @return string[] 目录根下文件名带哈希的文件
     */
    private static function listHashedFiles($dir)
    {
        $names = [];
        foreach ((array) @scandir($dir) as $name) {
            if (is_string($name) && preg_match(self::HASHED_FILE_PATTERN, $name) && is_file($dir . '/' . $name)) {
                $names[] = $name;
            }
        }
        return $names;
    }

    /** 删除目录根下的所有文件（不递归，副本目录里没有子目录） */
    private static function emptyDir($dir)
    {
        foreach ((array) @scandir($dir) as $name) {
            if (is_string($name) && $name !== '.' && $name !== '..' && is_file($dir . '/' . $name)) {
                @unlink($dir . '/' . $name);
            }
        }
    }

    /** 没有清单也没有副本时，把锁文件和空目录收掉，不在站点上留东西 */
    private static function removeEmptyDirs()
    {
        $dir = self::backupDir();
        if (is_file(self::manifestPath()) || is_dir(self::filesDir())) {
            return;
        }
        @unlink($dir . '/.lock');
        @rmdir($dir);
        @rmdir(dirname($dir));   // uploads/lofty-idx，只有为空时才会被删掉
    }

    /**
     * 清单：文件名 => 退役时间戳。
     * 丢失或损坏时返回空：现有旧文件会被当作刚退役重新计时，只会多留，不会误删。
     *
     * @return array<string,int>
     */
    private static function readManifest()
    {
        $raw = @file_get_contents(self::manifestPath());
        $data = is_string($raw) ? json_decode($raw, true) : null;
        return (is_array($data) && isset($data['retired']) && is_array($data['retired'])) ? $data['retired'] : [];
    }

    /**
     * @param array<string,int> $retired
     */
    private static function writeManifest($retired)
    {
        if (empty($retired)) {
            @unlink(self::manifestPath());
            return;
        }
        // 先写临时文件再 rename，避免写到一半被别的请求读到
        $tmp = self::manifestPath() . '.tmp';
        if (@file_put_contents($tmp, wp_json_encode(['retired' => $retired])) === false || !@rename($tmp, self::manifestPath())) {
            error_log('[lofty-idx] asset backup: cannot write ' . self::manifestPath());
        }
    }
}
